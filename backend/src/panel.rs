//! Panel admin: API JSON di /api/... dan berkas tampilannya (React, sumber di ../panel).
use crate::{App, data::{self, Data}, db, game, mail, packet, pets, stats, world};
use anyhow::{Result, anyhow};
use axum::{Router, body::{Body, Bytes, to_bytes}, extract::{Request, State}, http::{HeaderMap, HeaderName, Method, StatusCode, header}, response::Response};
use hyper_util::{rt::{TokioIo, TokioTimer}, service::TowerToHyperService};
use include_dir::{Dir, include_dir};
use rusqlite::Connection;
use serde_json::{Map, Value, json};
use std::{collections::HashMap, sync::{Arc, LazyLock}, time::Duration};
use tokio::io::{AsyncRead, AsyncWrite};

static WEB: Dir = include_dir!("$CARGO_MANIFEST_DIR/../server/admin/web");
static FORMS: LazyLock<Value> = LazyLock::new(|| serde_json::from_str(include_str!("../data/formulir.json")).expect("formulir.json rusak"));
/// Lama login admin; diperpanjang otomatis selama panel masih dipakai.
const LOGIN_TIME: i64 = 30 * 86_400;
const GUEST_TIME: i64 = 3_600;
const MAX_PICTURES: usize = 12_000_000;

/// Sesi sebelum login, hanya untuk token CSRF. Sesi admin disimpan di database, jadi tahan restart.
pub struct Session { csrf: String, made: i64 }
pub type Sessions = HashMap<String, Session>;

/// Jawaban yang sudah jadi, atau penolakan dengan kalimat untuk admin.
struct Refusal(StatusCode, String);
type Answer = Result<Value, Refusal>;
impl From<anyhow::Error> for Refusal {
    fn from(e: anyhow::Error) -> Self {
        println!("  panel: {e:#}");
        Self(StatusCode::INTERNAL_SERVER_ERROR, "Server gagal memproses. Lihat journalctl -u pvtk.".into())
    }
}
fn refuse<T>(why: impl Into<String>) -> Result<T, Refusal> {
    Err(Refusal(StatusCode::UNPROCESSABLE_ENTITY, why.into()))
}
fn status<T>(code: u16, why: &str) -> Result<T, Refusal> {
    Err(Refusal(StatusCode::from_u16(code).expect("kode HTTP"), why.into()))
}
fn done(text: impl Into<String>) -> Value {
    json!({ "pesan": text.into() })
}

pub async fn serve<S: AsyncRead + AsyncWrite + Unpin + Send + 'static>(app: Arc<App>, stream: S, secure: bool) {
    let router = Router::new().fallback(move |state, request| answer(state, request, secure)).with_state(app);
    let _ = hyper::server::conn::http1::Builder::new().timer(TokioTimer::new()).header_read_timeout(Duration::from_secs(60))
        .serve_connection(TokioIo::new(stream), TowerToHyperService::new(router)).await; // kesalahan = browser memutus sambungan
}

async fn answer(State(app): State<Arc<App>>, request: Request, secure: bool) -> Response {
    let (head, body) = request.into_parts();
    let zip = head.headers.get(header::ACCEPT_ENCODING).and_then(|v| v.to_str().ok()).is_some_and(|v| v.contains("gzip"));
    let path = head.uri.path().to_owned();
    let Some(api) = path.strip_prefix("/api/") else { return page(&path, zip) };
    let limit = if api == "gambar" { MAX_PICTURES } else { 1_000_000 };
    let Ok(Ok(body)) = tokio::time::timeout(Duration::from_secs(180), to_bytes(body, limit)).await else {
        return send(StatusCode::PAYLOAD_TOO_LARGE, "application/json", br#"{"salah":"Isian terlalu besar."}"#.to_vec(), false, &[]);
    };
    tokio::task::block_in_place(|| call(&app, &head.method, api, &head.headers, &body, secure, zip))
}

fn send(code: StatusCode, kind: &str, data: Vec<u8>, zip: bool, extra: &[(HeaderName, String)]) -> Response {
    let mut r = Response::builder().status(code).header(header::CONTENT_TYPE, kind).header(header::X_CONTENT_TYPE_OPTIONS, "nosniff").header(header::REFERRER_POLICY, "no-referrer")
        .header(header::CONTENT_SECURITY_POLICY, "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    if !extra.iter().any(|(k, _)| k == header::CACHE_CONTROL) {
        r = r.header(header::CACHE_CONTROL, "no-store");
    }
    for (k, v) in extra {
        r = r.header(k, v);
    }
    let zip = zip && data.len() > 1000;
    if zip {
        r = r.header(header::CONTENT_ENCODING, "gzip").header(header::VARY, "Accept-Encoding");
    }
    r.body(Body::from(if zip { packet::gzip(&data) } else { data })).expect("jawaban HTTP")
}
fn page(path: &str, zip: bool) -> Response {
    let forever = [(header::CACHE_CONTROL, "public, max-age=31536000, immutable".to_owned())];
    let kind = match path.rsplit_once('.') {
        Some((_, "js")) => "text/javascript; charset=utf-8",
        Some((_, "css")) => "text/css; charset=utf-8",
        _ => "",
    };
    if let Some(file) = WEB.get_file(path.trim_start_matches('/')).filter(|_| !kind.is_empty()) {
        return send(StatusCode::OK, kind, file.contents().to_vec(), zip, &forever);
    }
    let index = WEB.get_file("index.html").map(|f| f.contents().to_vec()).unwrap_or_default();
    send(if path == "/" { StatusCode::OK } else { StatusCode::NOT_FOUND }, "text/html; charset=utf-8", index, zip, &[])
}

fn call(app: &App, method: &Method, path: &str, headers: &HeaderMap, body: &Bytes, secure: bool, zip: bool) -> Response {
    let token = headers.get_all(header::COOKIE).iter().filter_map(|v| v.to_str().ok()).flat_map(|v| v.split(';'))
        .find_map(|c| c.trim().strip_prefix("pvtk_admin=")).unwrap_or("").to_owned();
    let saved = {
        let g = app.game.lock();
        db::one(&g.db, "SELECT csrf, until FROM admin_sessions WHERE token=? AND until>?", (&token, game::now()), |r| Ok((r.get::<_, String>(0)?, r.get::<_, i64>(1)?))).unwrap_or_default()
    };
    let admin = saved.is_some();
    let (token, csrf, fresh) = match saved {
        Some((csrf, until)) => {
            if until < game::now() + LOGIN_TIME - 86_400 {
                let _ = db::run(&app.game.lock().db, "UPDATE admin_sessions SET until=? WHERE token=?", (game::now() + LOGIN_TIME, &token));
            }
            (token, csrf, path == "sesi") // cookie ikut diperpanjang
        }
        None => {
            let mut all = app.sessions.lock();
            match all.get(&token) {
                Some(s) => (token, s.csrf.clone(), false),
                None => {
                    all.retain(|_, s| s.made > game::now() - GUEST_TIME);
                    let (token, csrf) = (game::random_hex(16), game::random_hex(16));
                    if path == "sesi" && all.len() < 5000 {
                        all.insert(token.clone(), Session { csrf: csrf.clone(), made: game::now() });
                    }
                    (token, csrf, path == "sesi")
                }
            }
        }
    };
    let cookie = |token: &str, age: i64| (header::SET_COOKIE, format!("pvtk_admin={token}; Path=/; Max-Age={age}; HttpOnly; SameSite=Strict{}", if secure { "; Secure" } else { "" }));
    let mut extra = if fresh { vec![cookie(&token, if admin { LOGIN_TIME } else { GUEST_TIME })] } else { vec![] };
    let result = (|| -> Answer {
        if method != Method::GET && headers.get("x-csrf").map(|v| v.as_bytes()) != Some(csrf.as_bytes()) {
            return status(419, "Sesi berakhir, muat ulang halaman lalu coba lagi.");
        }
        if path == "sesi" {
            return Ok(json!({ "masuk": admin, "csrf": csrf }));
        }
        let input = match () {
            _ if body.is_empty() || path == "gambar" => Value::Null,
            _ => serde_json::from_slice(body).ok().filter(|v: &Value| v.is_object() || v.is_array()).ok_or(Refusal(StatusCode::BAD_REQUEST, "Isian tidak terbaca.".into()))?,
        };
        if path == "masuk" && method == Method::POST {
            login(app, &text(&input, "password"))?;
            let new = game::random_hex(32);
            app.sessions.lock().remove(&token);
            let g = app.game.lock();
            db::run(&g.db, "DELETE FROM admin_sessions WHERE until<=?", [game::now()])?;
            db::run(&g.db, "INSERT INTO admin_sessions(token,csrf,until) VALUES(?,?,?)", (&new, &csrf, game::now() + LOGIN_TIME))?;
            extra = vec![cookie(&new, LOGIN_TIME)];
            return Ok(done("Selamat datang."));
        }
        if !admin {
            return status(401, "Silakan masuk dulu.");
        }
        if path == "keluar" && method == Method::POST {
            db::run(&app.game.lock().db, "DELETE FROM admin_sessions WHERE token=?", [&token])?;
            extra = vec![cookie("", 0)];
            return Ok(done("Sudah keluar."));
        }
        if path == "password" && method == Method::POST {
            change_password(app, &token, &text(&input, "lama"), &text(&input, "baru"))?;
            return Ok(done("Password diganti. Perangkat lain sudah dikeluarkan."));
        }
        route(app, method, path, &input, body)
    })();
    match result {
        // paket gambar dikirim apa adanya; alamatnya membawa ?v= yang berganti tiap unggahan
        Ok(Value::Null) => match std::fs::read(pictures(app)) {
            Ok(data) => send(StatusCode::OK, "application/json", data, zip, &[(header::CACHE_CONTROL, "private, max-age=31536000, immutable".into())]),
            Err(_) => send(StatusCode::OK, "application/json", b"{}".to_vec(), false, &[]),
        },
        Ok(v) => send(StatusCode::OK, "application/json; charset=utf-8", v.to_string().into_bytes(), zip, &extra),
        Err(Refusal(code, why)) => send(code, "application/json; charset=utf-8", json!({ "salah": why }).to_string().into_bytes(), false, &extra),
    }
}

fn login(app: &App, password: &str) -> Result<(), Refusal> {
    let (hash, fails, since) = {
        let g = app.game.lock();
        let get = |k: &str| db::one(&g.db, "SELECT v FROM settings WHERE k=?", [k], |r| r.get::<_, String>(0)).map(Option::unwrap_or_default);
        let tries = get("admin_fails")?;
        let (fails, since) = tries.split_once(',').map_or((0, 0), |(a, b)| (a.parse().unwrap_or(0), b.parse().unwrap_or(0)));
        (get("admin_hash")?, fails, since)
    };
    let (fails, since) = if since < game::now() - 600 { (0, game::now()) } else { (fails, since) };
    if fails >= 10 {
        return status(429, "Terlalu banyak percobaan, coba lagi 10 menit.");
    }
    // dicatat sebelum diperiksa, supaya banyak percobaan serentak tetap terhitung
    db::set(&app.game.lock().db, "admin_fails", &format!("{},{since}", fails + 1))?;
    if !game::verify(password, &hash) {
        return status(401, "Password salah.");
    }
    db::set(&app.game.lock().db, "admin_fails", "0,0")?;
    Ok(())
}
fn change_password(app: &App, token: &str, old: &str, new: &str) -> Result<(), Refusal> {
    if new.chars().count() < 8 || new.len() > 72 {
        return refuse("Password baru harus 8 sampai 72 karakter.");
    }
    // 422, bukan 401: salah ketik password lama tidak boleh mengeluarkan admin
    login(app, old).map_err(|e| if e.0 == StatusCode::UNAUTHORIZED { Refusal(StatusCode::UNPROCESSABLE_ENTITY, "Password lama salah.".into()) } else { e })?;
    let hash = game::hash(new)?;
    let g = app.game.lock();
    db::set(&g.db, "admin_hash", &hash)?;
    db::run(&g.db, "DELETE FROM admin_sessions WHERE token<>?", [token])?;
    Ok(())
}
/// Buat akun atau ganti passwordnya. @return password baru
pub fn new_password(db: &Connection, user: &str) -> Result<String> {
    let password = game::random_hex(4);
    db::run(db, "INSERT INTO accounts(username,password) VALUES(?,?) ON CONFLICT(username) DO UPDATE SET password=excluded.password", [user, &game::hash(&password)?])?;
    Ok(password)
}
fn pictures(app: &App) -> std::path::PathBuf {
    app.config.dir.join("gambar-pvtk.json")
}

/// Isian sebagai teks, seperti dari formulir; angka JSON juga diterima.
fn plain(v: &Value) -> String {
    match v {
        Value::String(s) => s.clone(),
        Value::Number(n) => n.to_string(),
        _ => String::new(),
    }
}
fn text(v: &Value, key: &str) -> String {
    v.get(key).map(plain).unwrap_or_default()
}
fn number(label: &str, v: &str, min: i64, max: i64) -> Result<i64, Refusal> {
    match v.trim().parse::<i64>() {
        Ok(n) if (min..=max).contains(&n) => Ok(n),
        _ => refuse(format!("{label} harus angka {min} sampai {max}.")),
    }
}

fn route(app: &App, method: &Method, path: &str, input: &Value, raw: &Bytes) -> Answer {
    let part: Vec<&str> = path.split('/').collect();
    let (get, put, post) = (method == Method::GET, method == Method::PUT, method == Method::POST);
    if part[0] == "gambar" && put {
        return install_pictures(app, raw);
    }
    if part[0] == "gambar" && get {
        return Ok(Value::Null);
    }
    let mut g = app.game.lock();
    match part[..] {
        ["semua"] if get => {
            let version = std::fs::metadata(pictures(app)).and_then(|m| m.modified()).ok().and_then(|t| t.duration_since(std::time::UNIX_EPOCH).ok()).map_or(0, |d| d.as_secs());
            everything(&g.data, &g.db, version)
        }
        ["data", kind, id] if data::KINDS.contains(&kind) => change(&mut g, method, kind, id, input),
        ["setelan"] if put => {
            let mut values = Vec::new();
            for (key, label) in [("exp", "EXP"), ("exp_high", "EXP level atas"), ("silver", "Silver")] {
                values.push((key, number(label, &text(input, key), 0, 10_000)?.to_string()));
            }
            values.push(("notice", text(input, "notice").trim().chars().take(500).collect()));
            values.push(("register", Some(text(input, "register")).filter(|r| r == "0" || r == "1").unwrap_or_default()));
            let save = || -> Result<()> {
                let change = g.db.unchecked_transaction()?;
                for (k, v) in &values {
                    db::set(&g.db, k, v)?;
                }
                touch(&g.db)?;
                Ok(change.commit()?)
            };
            save()?;
            g.reload()?;
            Ok(done("Pengaturan tersimpan."))
        }
        ["setelan"] if get => Ok(["exp", "exp_high", "silver", "notice", "register"].into_iter().map(|k| (k.to_owned(), Value::from(g.data.setting(k)))).collect::<Map<_, _>>().into()),
        ["akun"] if post => {
            let user = text(input, "username").trim().to_owned();
            if !game::username_ok(&user) {
                return refuse("Username harus 4-20 huruf atau angka.");
            }
            let password = new_password(&g.db, &user)?;
            Ok(json!({ "pesan": format!("Akun {user} siap."), "username": user, "password": password }))
        }
        ["online"] if get => {
            // posisi dibaca dari database: peta di memori tidak diperbarui saat pindah
            let mut list = Vec::new();
            for actor in g.social.online() {
                if let Some(a) = db::Actor::load(&g.db, actor.id)? {
                    list.push(json!({ "id": a.id, "name": a.name, "level": a.level, "peta": world::name(&g.data, a.map) }));
                }
            }
            Ok(json!({ "online": list }))
        }
        ["pengumuman"] if post => {
            let body: String = text(input, "pesan").trim().chars().take(80).collect();
            if body.is_empty() {
                return refuse("Tulis pesannya dulu.");
            }
            match g.social.announce(&body) {
                0 => refuse("Tidak ada pemain yang sedang online."),
                n => Ok(done(format!("Pesan tampil di chat {n} pemain."))),
            }
        }
        ["hadiah"] if post => send_gift(&g, input),
        ["pemain"] if get => {
            let list = db::list(&g.db, "SELECT a.id, a.name, a.level, a.money, a.job, a.map, c.username FROM actors a JOIN accounts c ON c.id=a.account_id ORDER BY a.level DESC, a.id", [], |r| {
                Ok(json!({ "id": r.get::<_, i64>(0)?, "name": r.get::<_, String>(1)?, "level": r.get::<_, i64>(2)?, "money": r.get::<_, i64>(3)?, "job": r.get::<_, i64>(4)?,
                    "map": r.get::<_, i64>(5)?, "username": r.get::<_, String>(6)? }))
            })?;
            Ok(json!({ "pemain": list }))
        }
        ["pemain", id, ref rest @ ..] => player(&g, id.parse().unwrap_or(0), rest, get, input),
        _ => status(404, "Alamat tidak dikenal."),
    }
}

/// Tandai data berubah, supaya program lain yang memakai database ini ikut memuat ulang.
fn touch(db: &Connection) -> Result<()> {
    db::run(db, "INSERT INTO settings(k,v) VALUES('version','1') ON CONFLICT(k) DO UPDATE SET v=CAST(v AS INTEGER)+1", [])?;
    Ok(())
}

fn install_pictures(app: &App, raw: &Bytes) -> Answer {
    use base64::{Engine, prelude::BASE64_STANDARD};
    const WRONG: &str = "Berkas ini bukan paket gambar PVTK yang benar.";
    let pack: Value = serde_json::from_slice(raw).unwrap_or_default();
    let Some(list) = pack.get("gambar").and_then(Value::as_object).filter(|l| pack["versi"] == 1 && !l.is_empty()) else { return refuse(WRONG) };
    for (key, picture) in list {
        let name = key.split_once('/').is_some_and(|(a, b)| (3..=10).contains(&a.len()) && a.bytes().all(|c| c.is_ascii_lowercase()) && (1..=5).contains(&b.len()) && b.bytes().all(|c| c.is_ascii_digit()));
        let bytes = picture.as_str().and_then(|p| BASE64_STANDARD.decode(p).ok()).unwrap_or_default();
        if !name || !(bytes.starts_with(b"\x89PNG") || bytes.starts_with(b"RIFF")) {
            return refuse(WRONG);
        }
    }
    let new = app.config.dir.join("gambar-pvtk.json.baru");
    if std::fs::write(&new, pack["gambar"].to_string()).and_then(|_| std::fs::rename(&new, pictures(app))).is_err() {
        return status(500, "Gambar tidak bisa disimpan di server.");
    }
    Ok(done(format!("{} gambar terpasang.", list.len())))
}

/// Semua data permainan beserta bentuk formulirnya.
fn everything(d: &Data, db: &Connection, pictures: u64) -> Answer {
    let mut changed: HashMap<String, Vec<i64>> = HashMap::new();
    for (kind, id) in db::list(db, "SELECT kind, id FROM game_data", [], |r| Ok((r.get::<_, String>(0)?, r.get(1)?)))? {
        changed.entry(kind).or_default().push(id);
    }
    let per_kind = |f: &dyn Fn(&str) -> Value| data::KINDS.iter().map(|k| ((*k).to_owned(), f(k))).collect::<Map<_, _>>();
    let pages: Vec<Value> = FORMS["halaman"].as_array().into_iter().flatten().map(|p| {
        let mut p = p.clone();
        p["tambah"] = (!p["nomor_baru"].is_null()).into();
        for c in p["kolom"].as_array_mut().into_iter().flatten() {
            c["pilihan"] = choices(d, c).map_or(Value::Null, |o| o.into_iter().map(|(k, v)| json!([k, v])).collect());
        }
        p
    }).collect();
    Ok(json!({
        "halaman": pages,
        "data": per_kind(&|k| d.rows[k].iter().map(|(id, row)| json!([id, row])).collect()),
        "diubah": per_kind(&|k| changed.get(k).cloned().unwrap_or_default().into()),
        "bawaan": per_kind(&|k| data::defaults()[k].keys().copied().collect()),
        "peta": world::NAMES.iter().map(|(id, name)| json!({ "id": id, "nama": name, "dinding": world::walls(*id) })).collect::<Vec<_>>(),
        "pilihan": { "serangan": FORMS["serangan"], "sasaran": FORMS["sasaran"], "efek": FORMS["efek"] },
        "gambar": pictures, "level_atas": data::HIGH_LEVEL,
    }))
}
/// Pilihan sebuah kolom: yang tetap dari formulir.json, ditambah isi data yang ditunjuk "dari".
fn choices(d: &Data, column: &Value) -> Option<Vec<(i64, String)>> {
    let mut out: Vec<(i64, String)> = column["pilihan"].as_array()?.iter().filter_map(|o| Some((o[0].as_i64()?, o[1].as_str()?.to_owned()))).collect();
    let named = |id: &i64, name: &str| (*id, format!("{id}. {name}"));
    match column["dari"].as_str().unwrap_or("") {
        "goods" => out.extend(d.goods.iter().map(|(id, g)| named(id, &g.name))),
        "item" => out.extend(d.item.iter().map(|(id, g)| named(id, &g.name))),
        "equip" => out.extend(d.equip.iter().map(|(id, g)| named(id, &g.name))),
        "monster" => out.extend(d.monster.iter().map(|(id, m)| named(id, &m.name))),
        "quest" => out.extend(d.quest.iter().map(|(id, q)| named(id, &q.title))),
        "petskill" => out.extend(d.petskill.iter().map(|(id, s)| named(id, &s.name))),
        "group" => out.extend(d.group.iter().map(|(id, g)| (*id, format!("{} x{}", d.monster.get(&g.monster).map_or("?", |m| &m.name), g.count)))),
        "npc" => out.extend(d.people().map(|id| (id, format!("{} - {}", d.npc[&id].name, world::name(d, d.npc[&id].map))))),
        _ => {}
    }
    Some(out)
}

/// Simpan, kembalikan, atau hapus satu data.
fn change(g: &mut game::Game, method: &Method, kind: &str, id: &str, input: &Value) -> Answer {
    let page = FORMS["halaman"].as_array().and_then(|l| l.iter().find(|p| p["jenis"] == kind)).ok_or_else(|| anyhow!("halaman {kind}"))?;
    let range = page["nomor_baru"].as_array().and_then(|r| Some(r[0].as_i64()?..=r[1].as_i64()?));
    let put = method == Method::PUT;
    let new = id == "baru" && put && range.is_some();
    let mut id: i64 = id.parse().unwrap_or(-1);
    let old = g.data.rows[kind].get(&id).cloned();
    if !new && old.is_none() {
        return status(404, "Data tidak ditemukan.");
    }
    let undo = |why: String| refuse(format!("{why} Belum ada yang disimpan."));
    let row = match put {
        true => match parse(&g.data, kind, &page["kolom"], old.as_ref(), &input["isi"]) {
            Ok(row) => Some(row),
            Err(Refusal(StatusCode::UNPROCESSABLE_ENTITY, why)) => return undo(why),
            Err(e) => return Err(e),
        },
        false if method == Method::DELETE => None,
        false => return undo("Perintah tidak dikenal.".into()),
    };
    if new {
        match range.into_iter().flatten().find(|n| !g.data.rows[kind].contains_key(n)) {
            Some(free) => id = free,
            None => return undo("Tempat untuk data baru sudah habis.".into()),
        }
    }
    let builtin = data::defaults()[kind].contains_key(&id);
    let save = || -> Result<Result<Data, String>> {
        let step = g.db.unchecked_transaction()?;
        match &row {
            Some(row) => db::run(&g.db, "INSERT OR REPLACE INTO game_data(kind,id,json) VALUES(?,?,?)", (kind, id, row.to_string()))?,
            None => db::run(&g.db, "DELETE FROM game_data WHERE kind=? AND id=?", (kind, id))?,
        };
        if row.is_none() && kind == "dungeon" && !builtin { // jangan tinggalkan pemain di dungeon yang sudah tidak ada
            db::run(&g.db, "UPDATE actors SET map=?, gx=?, gy=? WHERE map=?", [world::VILLAGE, world::START.0, world::START.1, id])?;
        }
        touch(&g.db)?;
        let data = Data::load(&g.db)?;
        if !data.rows[kind].contains_key(&id) && row.is_some() {
            return Ok(Err("Isian tidak lengkap.".into()));
        }
        if let Some(why) = data.problem(&g.db)? {
            return Ok(Err(why));
        }
        step.commit()?;
        Ok(Ok(data))
    };
    match save()? {
        Err(why) => undo(why),
        Ok(data) => {
            g.data = data;
            let text = match (put, builtin) {
                (true, _) => "Tersimpan. Berlaku saat pemain membuka peta, toko, atau quest berikutnya.",
                (_, true) => "Dikembalikan ke bawaan.",
                _ => "Dihapus.",
            };
            Ok(json!({ "pesan": text, "id": id }))
        }
    }
}

/// Ubah isian formulir menjadi baris data.
fn parse(d: &Data, kind: &str, columns: &Value, old: Option<&Value>, input: &Value) -> Answer {
    let mut out = Vec::new();
    for (i, c) in columns.as_array().into_iter().flatten().enumerate() {
        let label = c["nama"].as_str().unwrap_or("?");
        let v = input.get(i).or_else(|| input.get(i.to_string())).unwrap_or(&Value::Null); // daftar, atau objek bernomor
        let max = c["maks"].as_i64().unwrap_or(0);
        let options = |c: &Value| choices(d, c).unwrap_or_default();
        let pick = |label: &str, v: &str, options: &[(i64, String)]| match v.parse::<i64>().ok().filter(|n| options.iter().any(|o| o.0 == *n)) {
            Some(n) => Ok(n),
            None => refuse(format!("{label}: pilihan tidak dikenal.")),
        };
        let fixed = |key: &str| -> Vec<(i64, String)> { FORMS[key].as_array().into_iter().flatten().filter_map(|o| Some((o[0].as_i64()?, String::new()))).collect() };
        let cell = |r: &Value, k: usize| plain(&r[k]);
        // baris berisi; baris tanpa pilihan pertama dianggap dihapus
        let rows: Vec<&Value> = v.as_array().into_iter().flatten().filter(|r| r.is_array() && !cell(r, 0).is_empty()).collect();
        out.push(match c["tipe"].as_str().unwrap_or("") {
            "fixed" => old.map(|o| o[i].clone()).ok_or_else(|| anyhow!("kolom tetap tanpa data lama"))?,
            "text" | "long" => {
                let t = v.as_str().unwrap_or("").replace('\r', "").trim().to_owned();
                if t.is_empty() || t.chars().count() as i64 > max {
                    return refuse(format!("{label} wajib diisi, maksimum {max} huruf."));
                }
                t.into()
            }
            "int" => number(label, &plain(v), c["min"].as_i64().unwrap_or(0), max)?.into(),
            "select" => pick(label, &plain(v), &options(c))?.into(),
            "hunts" => {
                let options = options(c);
                let mut list: Vec<Value> = Vec::new();
                for r in rows.into_iter().take(3) {
                    let id = pick(label, &cell(r, 0), &options)?;
                    if list.iter().any(|l| l[0] == id) {
                        return refuse("Monster buruan tidak boleh sama dua kali.");
                    }
                    let name = &d.monster[&id].name;
                    let short = Some(pets::latin(name)).filter(|n| !n.is_empty()).unwrap_or(name); // tanpa huruf Cina, sama seperti teks quest
                    list.push(json!([id, short, number("Jumlah buruan", &cell(r, 1), 1, 99)?]));
                }
                list.into()
            }
            "isi" => {
                let options = options(c);
                let mut list: Vec<Value> = Vec::new();
                for r in rows.into_iter().take(6).filter(|r| !cell(r, 0).is_empty()) {
                    let id = pick(label, &cell(r, 0), &options)?;
                    if list.iter().any(|l| l[0] == id) {
                        return refuse("Isi peti tidak boleh sama dua kali.");
                    }
                    list.push(json!([id, number("Jumlah isi", &cell(r, 1), 1, 99)?]));
                }
                list.into()
            }
            "gears" => {
                let options = options(c);
                let mut list: Vec<i64> = Vec::new();
                for g in v.as_array().into_iter().flatten().take(max as usize).map(plain).filter(|g| !g.is_empty()) {
                    let id = pick(label, &g, &options)?;
                    if !list.contains(&id) {
                        list.push(id);
                    }
                }
                list.into()
            }
            "attack" if cell(v, 0).is_empty() => Value::Null,
            "attack" => {
                let mut a = vec![pick("Jenis serangan", &cell(v, 0), &fixed("serangan"))?, pick("Sasaran", &cell(v, 1), &fixed("sasaran"))?, number("Biaya MP", &cell(v, 2), 0, 1000)?,
                    pick("Animasi", &cell(v, 3), &fixed("efek"))?];
                let rounds = if v[4].is_null() { 0 } else { number("Lama efek", &cell(v, 4), 0, 9)? };
                if rounds > 0 {
                    a.push(rounds);
                }
                a.into()
            }
            _ => { // spawns
                let options = choices(d, &json!({ "pilihan": [], "dari": "group" })).unwrap_or_default();
                let mut list = Vec::new();
                for r in rows {
                    list.push(json!([pick(label, &cell(r, 0), &options)?, number("Posisi X", &cell(r, 1), 0, world::WIDTH - 1)?, number("Posisi Y", &cell(r, 2), 0, world::HEIGHT - 1)?]));
                }
                list.into()
            }
        });
    }
    Ok(if kind == "spawn" { out.swap_remove(0) } else { out.into() })
}

/// Surat hadiah untuk satu karakter atau semua karakter.
fn send_gift(g: &game::Game, input: &Value) -> Answer {
    let body: String = text(input, "pesan").trim().chars().take(300).collect();
    let silver = number("Silver", &Some(text(input, "silver")).filter(|s| !s.is_empty()).unwrap_or_else(|| "0".into()), 0, 100_000_000)?;
    let mut items = Vec::new();
    let item = text(input, "item");
    if !item.is_empty() {
        let item = item.parse().unwrap_or(0);
        let Some(good) = g.data.goods.get(&item) else { return refuse("Barang tidak dikenal.") };
        items.push((item, text(input, "count").parse::<i64>().unwrap_or(1).clamp(1, 99).min(good.stack)));
    }
    if body.is_empty() && silver == 0 && items.is_empty() {
        return refuse("Isi pesan, silver, atau barang dulu.");
    }
    let to = text(input, "tujuan");
    let ids: Vec<i64> = match to.as_str() {
        "semua" => db::list(&g.db, "SELECT id FROM actors WHERE delete_at=0", [], |r| r.get(0))?,
        id => db::list(&g.db, "SELECT id FROM actors WHERE delete_at=0 AND id=?", [id.parse::<i64>().unwrap_or(0)], |r| r.get(0))?,
    };
    if ids.is_empty() {
        return refuse("Pilih penerima dulu.");
    }
    let body = if body.is_empty() { "A gift from the game master.".into() } else { body };
    let mail = mail::gift(body, silver, items);
    let change = g.db.unchecked_transaction().map_err(anyhow::Error::from)?;
    let mut news = Vec::new();
    for id in &ids {
        if let Some(number) = mail::deliver(&g.db, *id, &mail)? {
            news.push((*id, number));
        }
    }
    change.commit().map_err(anyhow::Error::from)?;
    for (id, number) in &news {
        g.notify(*id, &mail::notice(*number, &mail.title));
    }
    match ids.len() - news.len() {
        0 => Ok(done(format!("Surat terkirim ke {} karakter.", news.len()))),
        full => Ok(done(format!("Surat terkirim ke {} karakter. {full} kotak surat penuh.", news.len()))),
    }
}

fn player(g: &game::Game, id: i64, rest: &[&str], get: bool, input: &Value) -> Answer {
    let (db, core) = (&g.db, g.core());
    let Some(a) = db::Actor::load(db, id)? else { return status(404, "Karakter tidak ditemukan.") };
    let maps = || world::NAMES.iter().filter(|(map, _)| world::allowed(*map, a.east()));
    if get && rest.is_empty() {
        let bag: Vec<_> = core.stacks(id)?.iter().map(|s| json!([s.id, s.count])).collect();
        let pets: Vec<_> = core.pets(id)?.iter().map(|p| json!({ "nama": p.name, "level": p.level, "jenis": p.species, "aktif": p.slot == pets::ACTIVE })).collect();
        return Ok(json!({ "id": id, "name": a.name, "level": a.level, "exp": a.exp, "money": a.money, "job": a.job, "expMax": stats::exp_max(a.level), "peta": world::name(&g.data, a.map),
            "pilihanPeta": maps().map(|(id, name)| json!([id, name])).collect::<Vec<_>>(), "barang": bag, "pet": pets }));
    }
    const LATER: &str = "Pemain perlu keluar lalu masuk lagi untuk melihatnya.";
    match rest {
        ["status"] => {
            let get = |key: &str, label: &str, min: i64, max: i64| number(label, &text(input, key), min, max);
            let (level, exp, money) = (get("level", "Level", 1, stats::MAX_LEVEL)?, get("exp", "EXP", 0, 1_000_000)?, get("money", "Silver", 0, 2_000_000_000)?);
            db::run(db, "UPDATE actors SET level=?, exp=?, money=? WHERE id=?", [level, exp.min(stats::exp_max(level) - 1), money, id])?;
            db::run(db, "UPDATE pets SET level=MIN(level,?) WHERE actor_id=?", [level, id])?;
            let map = text(input, "map").parse().unwrap_or(0);
            if maps().any(|m| m.0 == map) {
                let (x, y) = world::entry(&g.data, map);
                db::run(db, "UPDATE actors SET map=?, gx=?, gy=? WHERE id=?", [map, x, y, id])?;
            }
            Ok(done(format!("Tersimpan. {LATER}")))
        }
        ["barang"] => {
            let item = text(input, "item").parse().unwrap_or(0);
            let Some(good) = g.data.goods.get(&item) else { return refuse("Barang tidak dikenal.") };
            let count = text(input, "count").parse::<i64>().unwrap_or(1).clamp(1, 99).min(good.stack);
            // pemain yang sedang online tidak perlu masuk ulang: barangnya dikirim lewat surat
            if g.social.link(id).is_some() || core.free_count(id)? == 0 {
                let gift = mail::gift("Selamat menikmati! Tekan ambil untuk menerima barangnya.".into(), 0, vec![(item, count)]);
                let Some(number) = mail::deliver(db, id, &gift)? else { return refuse("Kotak surat pemain penuh.") };
                g.notify(id, &mail::notice(number, &gift.title));
                return Ok(done("Barang dikirim lewat surat di dalam game."));
            }
            if !core.add(id, item, count)? {
                return refuse("Tas pemain penuh.");
            }
            Ok(done(format!("Barang masuk ke tas. {LATER}")))
        }
        ["reset"] => {
            db::run(db, "UPDATE actors SET add_str=0, add_con=0, add_agi=0, add_int=0, add_wis=0 WHERE id=?", [id])?;
            db::run(db, "DELETE FROM skills WHERE actor_id=?", [id])?;
            Ok(done(format!("Poin dikembalikan. {LATER}")))
        }
        _ => status(404, "Alamat tidak dikenal."),
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    /// Setiap data bawaan harus sah, dan bisa dibuka lalu disimpan lewat formulir tanpa berubah.
    #[test]
    fn every_default_survives_its_form() {
        let db = db::open(":memory:").unwrap();
        let d = Data::load(&db).unwrap();
        assert_eq!(d.problem(&db).unwrap(), None);
        for page in FORMS["halaman"].as_array().unwrap() {
            let kind = page["jenis"].as_str().unwrap();
            assert_eq!(d.rows[kind].len(), data::defaults()[kind].len());
            for (id, row) in &d.rows[kind] {
                let mut form = if kind == "spawn" { json!([row]) } else { row.clone() };
                if kind == "quest" {
                    form[8] = form[8].as_array().unwrap().iter().map(|h| json!([h[0], h[2]])).collect();
                }
                let back = parse(&d, kind, &page["kolom"], Some(row), &form).unwrap_or_else(|e| panic!("{kind} {id}: {}", e.1));
                assert_eq!(&back, row, "{kind} {id}");
            }
        }
        assert!(crate::items::sold(&d, crate::items::GENERAL_SHOP, 1).len() > 3 && crate::monsters::path(&d, 1, 5, false).is_some());
    }
}
