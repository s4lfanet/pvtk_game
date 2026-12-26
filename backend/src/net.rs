//! Pintu masuk: satu port untuk game dan panel. Koneksi dikenali dari byte pertamanya:
//! TLS = panel admin, HTTP biasa dialihkan ke HTTPS, selain itu paket game.
use crate::{App, game::{Conn, Game}, packet::{In, Out}, panel};
use anyhow::{Result, bail};
use std::{net::{IpAddr, Ipv4Addr}, path::Path, sync::{Arc, atomic::{AtomicU64, AtomicUsize, Ordering}}, time::Duration};
use tokio::{io::{AsyncReadExt, AsyncWriteExt}, net::{TcpListener, TcpStream}, sync::{Notify, mpsc}, time::timeout};
use tokio_rustls::TlsAcceptor;

const IDLE: Duration = Duration::from_secs(300); // putuskan koneksi menganggur
const MAX_QUEUE: usize = 262_144; // klien tidak membaca
const MAX_CONNECTIONS: usize = 200;
static NEXT: AtomicU64 = AtomicU64::new(1);

/// Jalur kirim ke satu klien game.
#[derive(Clone)]
pub struct Link { pub id: u64, tx: mpsc::UnboundedSender<Vec<u8>>, waiting: Arc<AtomicUsize>, stop: Arc<Notify> }
impl Link {
    pub fn send(&self, out: &Out) {
        let sent = out.encode().map(|data| {
            if self.waiting.fetch_add(data.len(), Ordering::Relaxed) > MAX_QUEUE {
                self.stop.notify_one();
            } else {
                let _ = self.tx.send(data); // gagal = klien sudah pergi
            }
        });
        if let Err(e) = sent {
            println!("  error: {e}");
            self.stop.notify_one();
        }
    }
}
/// Keluarkan pemain dari dunia saat koneksinya berakhir dengan cara apa pun.
struct Leave(Arc<App>, u64);
impl Drop for Leave {
    fn drop(&mut self) {
        self.0.game.lock().social.leave(self.1);
    }
}

pub async fn serve(app: Arc<App>, listener: TcpListener, game_door: bool, tls: Option<TlsAcceptor>) {
    loop {
        let (stream, from) = match listener.accept().await {
            Ok(x) => x,
            Err(e) => {
                println!("Gagal menerima koneksi: {e}");
                tokio::time::sleep(Duration::from_millis(200)).await;
                continue;
            }
        };
        let (app, tls) = (app.clone(), tls.clone());
        if app.open.fetch_add(1, Ordering::Relaxed) >= MAX_CONNECTIONS {
            app.open.fetch_sub(1, Ordering::Relaxed);
            continue;
        }
        tokio::spawn(async move {
            struct Count(Arc<App>);
            impl Drop for Count {
                fn drop(&mut self) {
                    self.0.open.fetch_sub(1, Ordering::Relaxed);
                }
            }
            let _count = Count(app.clone());
            let _ = stream.set_nodelay(true);
            if let Err(e) = connection(app, stream, from.ip(), game_door, tls).await {
                println!("  error: {e}");
            }
        });
    }
}

async fn connection(app: Arc<App>, mut stream: TcpStream, ip: IpAddr, game_door: bool, tls: Option<TlsAcceptor>) -> Result<()> {
    let mut head = [0u8; 5];
    let seen = timeout(IDLE, async {
        loop {
            let n = stream.peek(&mut head).await?;
            if n == 0 || n >= 4 || (n >= 2 && head[0] != 0x16 && !head[0].is_ascii_uppercase()) {
                return Ok::<_, std::io::Error>(n);
            }
            tokio::time::sleep(Duration::from_millis(20)).await;
        }
    }).await??;
    let head = &head[..seen];
    if head.starts_with(&[0x16, 0x03]) { // TLS ClientHello; paket game pertama selalu jauh lebih pendek dari 0x1603
        let Some(tls) = tls.filter(|_| allowed(ip, &app.config.dir.join("panel-ip"))) else { return Ok(()) };
        if let Ok(Ok(stream)) = timeout(Duration::from_secs(15), tls.accept(stream)).await {
            panel::serve(app, stream, true).await;
        }
        return Ok(());
    }
    if [&b"GET "[..], b"HEAD", b"POST"].contains(&&head[..seen.min(4)]) {
        let mut request = vec![0; 4096];
        let n = timeout(Duration::from_secs(10), stream.read(&mut request)).await??;
        let port = if game_door { app.config.port } else { app.config.panel_port };
        stream.write_all(redirect(&String::from_utf8_lossy(&request[..n]), &app.config.public_ip, port).as_bytes()).await?;
        return Ok(stream.shutdown().await?);
    }
    if !game_door || seen == 0 { // port panel hanya untuk panel
        return Ok(());
    }
    play(app, stream, ip).await
}

async fn play(app: Arc<App>, stream: TcpStream, ip: IpAddr) -> Result<()> {
    let (tx, mut rx) = mpsc::unbounded_channel::<Vec<u8>>();
    let link = Link { id: NEXT.fetch_add(1, Ordering::Relaxed), tx, waiting: Arc::default(), stop: Arc::default() };
    let (mut read, mut write) = stream.into_split();
    let (waiting, stop) = (link.waiting.clone(), link.stop.clone());
    let writer = tokio::spawn(async move {
        while let Some(data) = rx.recv().await {
            if !matches!(timeout(IDLE, write.write_all(&data)).await, Ok(Ok(()))) {
                break;
            }
            waiting.fetch_sub(data.len(), Ordering::Relaxed);
        }
    });
    let _leave = Leave(app.clone(), link.id);
    let mut conn = Conn::new(link, ip.to_string());
    let work = async {
        let (mut head, mut body) = ([0u8; 4], Vec::new());
        loop {
            match timeout(IDLE, read.read_exact(&mut head)).await {
                Ok(Ok(_)) => {}
                _ => return Ok(()), // ditutup klien atau menganggur
            }
            let (len, kind) = (u16::from_be_bytes([head[0], head[1]]) as usize, u16::from_be_bytes([head[2], head[3]]));
            if len < 4 {
                bail!("panjang paket {len}");
            }
            body.resize(len - 4, 0);
            if !matches!(timeout(IDLE, read.read_exact(&mut body)).await, Ok(Ok(_))) {
                return Ok(());
            }
            println!("<- {kind} ({} byte)", len - 4); // payload tidak dicatat: berisi password
            tokio::task::block_in_place(|| step(&mut app.game.lock(), kind, &body, &mut conn))?;
        }
    };
    let result = tokio::select! {
        r = work => r,
        _ = stop.notified() => Ok(()),
    };
    writer.abort();
    result
}
fn step(game: &mut Game, kind: u16, body: &[u8], conn: &mut Conn) -> Result<()> {
    if let Some(reply) = game.handle(&mut In::new(kind, body), conn)? {
        println!("-> {}", reply.kind);
        conn.link.send(&reply);
    }
    Ok(())
}

fn redirect(request: &str, fallback: &str, port: u16) -> String {
    let host = request.lines().find_map(|l| l.split_once(':').filter(|(k, _)| k.eq_ignore_ascii_case("host")).map(|(_, v)| v.trim()))
        .filter(|h| !h.is_empty() && h.chars().all(|c| c.is_ascii_alphanumeric() || ".-:".contains(c))).unwrap_or(fallback);
    let host = if host.contains(':') { host.to_owned() } else { format!("{host}:{port}") };
    format!("HTTP/1.1 302 Found\r\nLocation: https://{host}/\r\nContent-Length: 0\r\nConnection: close\r\n\r\n")
}
/// Berkas berisi IP yang boleh membuka panel (dibuat buka-port-panel.sh); tanpa berkas = semua boleh.
fn allowed(ip: IpAddr, file: &Path) -> bool {
    let text = match std::fs::read_to_string(file) {
        Ok(text) => text,
        Err(e) => return e.kind() == std::io::ErrorKind::NotFound,
    };
    let (net, bits) = text.trim().split_once('/').unwrap_or((text.trim(), "32"));
    let (IpAddr::V4(ip), Ok(net), Ok(bits @ 0..=32)) = (ip, net.parse::<Ipv4Addr>(), bits.parse::<u32>()) else { return false };
    let mask = u32::MAX.checked_shl(32 - bits).unwrap_or(0);
    u32::from(ip) & mask == u32::from(net) & mask
}

#[cfg(test)]
mod tests {
    use super::*;
    #[test]
    fn ip_restriction() {
        let file = std::env::temp_dir().join(format!("panel-ip-{}", std::process::id()));
        let ip = "10.1.2.3".parse().unwrap();
        assert!(allowed(ip, &file));
        for (text, yes) in [("10.1.2.3\n", true), ("10.1.2.4", false), ("10.1.2.0/24", true), ("10.9.0.0/16", false), ("0.0.0.0/0", true), ("rusak", false), ("10.1.2.3/99", false)] {
            std::fs::write(&file, text).unwrap();
            assert_eq!(allowed(ip, &file), yes, "{text}");
        }
        std::fs::remove_file(&file).unwrap();
    }
    #[test]
    fn redirects() {
        assert!(redirect("GET / HTTP/1.1\r\nHost: a.b\r\n\r\n", "x", 30000).contains("https://a.b:30000/"));
        assert!(redirect("GET / HTTP/1.1\r\nHost: a.b:8443\r\n\r\n", "x", 1).contains("https://a.b:8443/"));
        assert!(redirect("GET / HTTP/1.1\r\nHost: a/b\r\n\r\n", "x", 1).contains("https://x:1/"));
    }
}
