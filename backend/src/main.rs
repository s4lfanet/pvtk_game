//! Server PVTK: game dan panel admin dalam satu program.
mod closed;
mod data;
mod db;
mod friends;
mod game;
mod gear;
mod help;
mod items;
mod mail;
mod monsters;
mod net;
mod online;
mod packet;
mod panel;
mod pets;
mod quests;
mod skills;
mod social;
mod sprites;
mod stats;
mod world;

use anyhow::{Context, Result, bail};
use parking_lot::Mutex;
use std::{env, path::{Path, PathBuf}, sync::{Arc, atomic::AtomicUsize}};
use tokio::net::TcpListener;
use tokio_rustls::{TlsAcceptor, rustls::{ServerConfig, crypto::ring, pki_types::{CertificateDer, PrivateKeyDer, pem::PemObject}}};

/// Database dan data permainan; aturan tiap bagian ada di `impl Core` modulnya masing-masing.
#[derive(Clone, Copy)]
pub struct Core<'a> { pub db: &'a rusqlite::Connection, pub data: &'a data::Data }

#[derive(Clone)]
pub struct Config {
    pub public_ip: String, // IP server yang bisa dijangkau HP
    pub port: u16,
    pub bind: String, // alamat yang didengarkan; 127.0.0.1 untuk server di dalam HP
    pub panel_port: u16, // pintu kedua untuk panel, 0 = tidak dibuka
    pub panel_local: u16, // HTTP polos di 127.0.0.1 untuk uji dan pengembangan panel, 0 = mati
    pub name: String,
    pub dir: PathBuf, // folder database
    pub notice: String, // pengumuman saat login
    pub open_register: bool,
}
pub struct App { pub game: Mutex<game::Game>, pub config: Config, pub sessions: Mutex<panel::Sessions>, pub open: AtomicUsize }

fn setting(key: &str, default: &str) -> String {
    env::var(key).ok().filter(|v| !v.is_empty()).unwrap_or(default.to_owned())
}

fn main() -> Result<()> {
    let path = setting("PVTK_DB", "pvtk.sqlite");
    let args: Vec<String> = env::args().skip(1).collect();
    match args.iter().map(String::as_str).collect::<Vec<_>>()[..] {
        [] => run(&path),
        ["akun", user] => {
            if !game::username_ok(user) {
                bail!("Username harus 4-20 huruf atau angka");
            }
            println!("Akun: {user}\nPassword: {}", panel::new_password(&db::open(&path)?, user)?);
            Ok(())
        }
        ["password-panel", ref rest @ ..] => {
            let db = db::open(&path)?;
            if rest != ["--baru"] && db::number(&db, "SELECT COUNT(*) FROM settings WHERE k='admin_hash'", [])? > 0 {
                println!("Password panel admin tetap yang lama. Ganti dengan: sudo pvtk-admin-password");
                return Ok(());
            }
            let password = game::random_hex(8);
            db::set(&db, "admin_hash", &game::hash(&password)?)?;
            db::run(&db, "DELETE FROM admin_sessions", [])?;
            db::set(&db, "admin_fails", "0,0")?;
            println!("Password panel admin: {password}\nSimpan sekarang, tidak ditampilkan lagi.");
            Ok(())
        }
        ["versi"] => {
            println!("{}", env!("CARGO_PKG_VERSION"));
            Ok(())
        }
        _ => bail!("Pakai: pvtk-server | pvtk-server akun <username> | pvtk-server password-panel [--baru] | pvtk-server versi"),
    }
}

#[tokio::main]
async fn run(path: &str) -> Result<()> {
    let number = |key: &str, default: &str| setting(key, default).parse::<u16>().with_context(|| format!("{key} bukan nomor port"));
    let config = Config {
        public_ip: setting("PVTK_IP", "192.168.1.10"), port: number("PVTK_PORT", "30000")?, panel_port: number("PVTK_PANEL_PORT", "0")?, panel_local: number("PVTK_PANEL_LOCAL", "0")?,
        bind: setting("PVTK_BIND", "0.0.0.0"),
        name: setting("PVTK_NAME", "Salfanet"), dir: Path::new(path).parent().map(Path::to_owned).unwrap_or_default(), notice: setting("PVTK_NOTICE", ""),
        open_register: setting("PVTK_OPEN_REGISTER", "") == "1",
    };
    let game = game::Game::new(db::open(path).with_context(|| format!("database {path}"))?, config.clone())?;
    let app = Arc::new(App { game: Mutex::new(game), config: config.clone(), sessions: Mutex::default(), open: AtomicUsize::new(0) });
    let tls = match certificate(&config.dir.join("panel.pem"), &config.public_ip) {
        Ok(tls) => Some(tls),
        Err(e) => {
            println!("Panel admin mati: {e:#}");
            None
        }
    };
    let door = TcpListener::bind((config.bind.as_str(), config.port)).await.with_context(|| format!("port {} tidak bisa dibuka", config.port))?;
    println!("PVTK server {} di port {}", env!("CARGO_PKG_VERSION"), config.port);
    if config.panel_port != 0 {
        match TcpListener::bind((config.bind.as_str(), config.panel_port)).await {
            Ok(second) => {
                println!("Panel admin di port {}, dan juga lewat port {}", config.panel_port, config.port);
                tokio::spawn(net::serve(app.clone(), second, false, tls.clone()));
            }
            Err(e) => println!("Port panel {} tidak bisa dibuka: {e}", config.panel_port),
        }
    }
    if config.panel_local != 0 {
        let local = TcpListener::bind(("127.0.0.1", config.panel_local)).await?;
        let app = app.clone();
        tokio::spawn(async move {
            while let Ok((stream, _)) = local.accept().await {
                tokio::spawn(panel::serve(app.clone(), stream, false));
            }
        });
    }
    let mut end = tokio::signal::unix::signal(tokio::signal::unix::SignalKind::terminate())?;
    tokio::select! {
        _ = net::serve(app, door, true, tls) => {}
        _ = end.recv() => {}
        _ = tokio::signal::ctrl_c() => {}
    }
    Ok(())
}

/// Sertifikat buatan sendiri; dibuat bila belum ada atau rusak.
fn certificate(file: &Path, host: &str) -> Result<TlsAcceptor> {
    #[allow(deprecated)] // ring dipilih karena mudah dikompilasi statis
    let load = |pem: &[u8]| -> Result<TlsAcceptor> {
        let chain = CertificateDer::pem_slice_iter(pem).collect::<Result<Vec<_>, _>>()?;
        let config = ServerConfig::builder_with_provider(Arc::new(ring::default_provider())).with_safe_default_protocol_versions()?.with_no_client_auth().with_single_cert(chain, PrivateKeyDer::from_pem_slice(pem)?)?;
        Ok(TlsAcceptor::from(Arc::new(config)))
    };
    if let Some(tls) = std::fs::read(file).ok().and_then(|pem| load(&pem).ok()) {
        return Ok(tls);
    }
    let made = rcgen::generate_simple_self_signed([host.to_owned()])?;
    let pem = made.key_pair.serialize_pem() + &made.cert.pem();
    use std::{io::Write, os::unix::fs::OpenOptionsExt};
    let _ = std::fs::remove_file(file);
    std::fs::OpenOptions::new().write(true).create_new(true).mode(0o600).open(file).and_then(|mut f| f.write_all(pem.as_bytes())).with_context(|| format!("menulis {}", file.display()))?;
    load(pem.as_bytes())
}
