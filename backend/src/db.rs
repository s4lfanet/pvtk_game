//! Database SQLite; bentuk tabelnya sama dengan versi PHP, jadi database lama langsung terpakai.
use anyhow::Result;
use rusqlite::{Connection, OptionalExtension, Params, Row};

pub fn open(path: &str) -> Result<Connection> {
    let db = Connection::open(path)?;
    db.execute_batch(
        "PRAGMA busy_timeout=5000; PRAGMA journal_mode=WAL;
        CREATE TABLE IF NOT EXISTS accounts(id INTEGER PRIMARY KEY, username TEXT UNIQUE COLLATE NOCASE, password TEXT);
        CREATE TABLE IF NOT EXISTS actors(
            id INTEGER PRIMARY KEY, account_id INTEGER, name TEXT UNIQUE COLLATE NOCASE,
            sex INTEGER, race INTEGER, job INTEGER, icon1 INTEGER, icon2 INTEGER, icon3 INTEGER, level INTEGER DEFAULT 1);
        CREATE TABLE IF NOT EXISTS items(actor_id INTEGER, slot INTEGER, item_id INTEGER, qty INTEGER, PRIMARY KEY(actor_id, slot));
        CREATE TABLE IF NOT EXISTS quests(
            actor_id INTEGER, quest_id INTEGER, done INTEGER DEFAULT 0, kills INTEGER DEFAULT 0, PRIMARY KEY(actor_id, quest_id));
        CREATE TABLE IF NOT EXISTS skills(actor_id INTEGER, skill_id INTEGER, level INTEGER, PRIMARY KEY(actor_id, skill_id));
        CREATE TABLE IF NOT EXISTS pets(
            id INTEGER PRIMARY KEY, actor_id INTEGER, slot INTEGER, species INTEGER, name TEXT, level INTEGER DEFAULT 1, exp INTEGER DEFAULT 0);
        CREATE TABLE IF NOT EXISTS game_data(kind TEXT, id INTEGER, json TEXT, PRIMARY KEY(kind, id));
        CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
        CREATE TABLE IF NOT EXISTS admin_sessions(token TEXT PRIMARY KEY, csrf TEXT, until INTEGER);
        CREATE TABLE IF NOT EXISTS mails(
            id INTEGER PRIMARY KEY, actor_id INTEGER, kind INTEGER, sender INTEGER, name TEXT, title TEXT, body TEXT, sent_at TEXT,
            read INTEGER DEFAULT 0, silver INTEGER DEFAULT 0, ask INTEGER DEFAULT 0, items TEXT DEFAULT '[]');
        CREATE INDEX IF NOT EXISTS mails_actor ON mails(actor_id);
        CREATE INDEX IF NOT EXISTS mails_sender ON mails(sender);
        CREATE TABLE IF NOT EXISTS relations(actor_id INTEGER, other INTEGER, kind INTEGER, PRIMARY KEY(actor_id, other));
        CREATE TABLE IF NOT EXISTS online_gifts(actor_id INTEGER PRIMARY KEY, stage INTEGER, since INTEGER, day TEXT);
        CREATE TABLE IF NOT EXISTS dungeon_runs(actor_id INTEGER, map INTEGER, day TEXT, runs INTEGER, PRIMARY KEY(actor_id, map));",
    )?;
    // kolom yang ditambahkan belakangan
    let added: [(&str, &[(&str, &str)]); 3] = [
        ("pets", &[("grow", "INTEGER DEFAULT 30"), ("compre", "INTEGER DEFAULT 30"), ("learned", "TEXT DEFAULT '{}'"), ("innate", "TEXT DEFAULT '{}'"),
            ("pending", "TEXT DEFAULT '{}'"), ("off", "TEXT DEFAULT '[]'")]),
        ("quests", &[("kills2", "INTEGER DEFAULT 0"), ("kills3", "INTEGER DEFAULT 0")]),
        ("actors", &[("gx", "INTEGER DEFAULT 13"), ("gy", "INTEGER DEFAULT 11"), ("delete_at", "INTEGER DEFAULT 0"), ("exp", "INTEGER DEFAULT 0"),
            ("money", "INTEGER DEFAULT 0"), ("map", "INTEGER DEFAULT 1"), ("add_str", "INTEGER DEFAULT 0"), ("add_con", "INTEGER DEFAULT 0"),
            ("add_agi", "INTEGER DEFAULT 0"), ("add_int", "INTEGER DEFAULT 0"), ("add_wis", "INTEGER DEFAULT 0"), ("armed", "INTEGER DEFAULT 0")]),
    ];
    for (table, columns) in added {
        let have: Vec<String> = list(&db, &format!("SELECT name FROM pragma_table_info('{table}')"), [], |r| r.get(0))?;
        for (name, kind) in columns {
            if !have.iter().any(|h| h == name) {
                db.execute_batch(&format!("ALTER TABLE {table} ADD COLUMN {name} {kind}"))?;
            }
        }
    }
    lift_low_ids(&db)?;
    english_pet_names(&db)?;
    // quest 248 disisipkan antara quest 1 dan 2: karakter yang sudah melewatinya dianggap selesai
    run(&db, "INSERT OR IGNORE INTO quests(actor_id, quest_id, done) SELECT actor_id, 248, 1 FROM quests WHERE quest_id=2", [])?;
    // sama untuk quest sisipan 1.10.0: (quest baru, quest lama penanda sudah terlewati)
    for (new, passed) in [(252, 6), (249, 15), (250, 19), (251, 19), (253, 14)] {
        run(&db, "INSERT OR IGNORE INTO quests(actor_id, quest_id, done) SELECT actor_id, ?, 1 FROM quests WHERE quest_id=?", [new, passed])?;
    }
    Ok(db)
}

/// Klien menganggap nomor di bawah 10 bukan pemain (menu lihat, chat, dan teman tidak muncul), jadi nomor karakter mulai dari 1001.
fn lift_low_ids(db: &Connection) -> Result<()> {
    let change = db.unchecked_transaction()?;
    for id in list(db, "SELECT id FROM actors WHERE id<10", [], |r| r.get::<_, i64>(0))? {
        let new = number(db, "SELECT MAX(1000, MAX(id))+1 FROM actors", [])?;
        for table in OWNED {
            run(db, &format!("DELETE FROM {table} WHERE actor_id=?"), [new])?;
            run(db, &format!("UPDATE {table} SET actor_id=? WHERE actor_id=?"), [new, id])?;
        }
        run(db, "UPDATE relations SET other=? WHERE other=?", [new, id])?;
        run(db, "UPDATE mails SET sender=? WHERE sender=?", [new, id])?;
        run(db, "UPDATE actors SET id=? WHERE id=?", [new, id])?;
    }
    Ok(change.commit()?)
}
/// Nama bawaan pet sebelum 1.2.0 (bahasa Indonesia) -> bahasa Inggris. Nama buatan pemain tidak disentuh.
const OLD_PET_NAMES: [(&str, &str); 13] = [
    ("Elang Perang", "War Eagle"),
    ("Anjing Pembu", "Hound"),
    ("Kucing Pembu", "Hunting Cat"),
    ("Pelayan Imut", "Cute Maid"),
    ("Peri Sihir", "Magic Fairy"),
    ("Roh Api", "Fire Spirit"),
    ("Roh Es", "Ice Spirit"),
    ("Beruang Peta", "Bear Warrior"),
    ("Serigala Sal", "Snow Hound"),
    ("Ksatria Bert", "Masked Rider"),
    ("Naga Biru Ke", "Azure Dragon"),
    ("Rubah Ekor S", "Sky Fox"),
    ("Penguasa Ele", "Element Lord"),
];
fn english_pet_names(db: &Connection) -> Result<()> {
    for (old, new) in OLD_PET_NAMES {
        run(db, "UPDATE pets SET name=? WHERE name=?", [new, old])?;
    }
    Ok(())
}
/// Tabel milik karakter.
const OWNED: [&str; 8] = ["online_gifts", "items", "quests", "skills", "pets", "dungeon_runs", "mails", "relations"];

pub fn list<T, P: Params>(db: &Connection, sql: &str, args: P, map: impl FnMut(&Row) -> rusqlite::Result<T>) -> Result<Vec<T>> {
    Ok(db.prepare_cached(sql)?.query_map(args, map)?.collect::<rusqlite::Result<_>>()?)
}
pub fn one<T, P: Params>(db: &Connection, sql: &str, args: P, map: impl FnOnce(&Row) -> rusqlite::Result<T>) -> Result<Option<T>> {
    Ok(db.prepare_cached(sql)?.query_row(args, map).optional()?)
}
/// Satu angka; 0 bila barisnya tidak ada.
pub fn number<P: Params>(db: &Connection, sql: &str, args: P) -> Result<i64> {
    Ok(one(db, sql, args, |r| r.get::<_, Option<i64>>(0))?.flatten().unwrap_or(0))
}
/// @return jumlah baris yang berubah
pub fn run<P: Params>(db: &Connection, sql: &str, args: P) -> Result<usize> {
    Ok(db.prepare_cached(sql)?.execute(args)?)
}

/// ID karakter bisa dipakai ulang, jadi data milik karakter yang sudah hilang harus ikut dihapus.
pub fn drop_orphans(db: &Connection) -> Result<()> {
    for table in OWNED {
        db.execute_batch(&format!("DELETE FROM {table} WHERE actor_id NOT IN (SELECT id FROM actors)"))?;
    }
    db.execute_batch("DELETE FROM relations WHERE other NOT IN (SELECT id FROM actors); UPDATE mails SET sender=0 WHERE sender>0 AND sender NOT IN (SELECT id FROM actors)")?;
    Ok(())
}

pub fn set(db: &Connection, key: &str, value: &str) -> Result<()> {
    run(db, "INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v", [key, value])?;
    Ok(())
}

/// Satu karakter.
#[derive(Clone, Debug)]
pub struct Actor {
    pub id: i64,
    pub name: String,
    pub sex: i64,
    pub race: i64,
    pub job: i64,
    pub icon: [i64; 3],
    pub level: i64,
    pub gx: i64,
    pub gy: i64,
    pub delete_at: i64,
    pub exp: i64,
    pub money: i64,
    pub map: i64,
    /// poin yang sudah dibagikan: STR, CON, AGI, INT, WIS
    pub added: [i64; 5],
    pub armed: bool,
}
impl Actor {
    pub const COLUMNS: &str = "id, name, sex, race, job, icon1, icon2, icon3, level, gx, gy, delete_at, exp, money, map, add_str, add_con, add_agi, add_int, add_wis, armed";
    pub fn read(r: &Row) -> rusqlite::Result<Self> {
        let n = |i: usize| r.get::<_, Option<i64>>(i).map(|v| v.unwrap_or(0));
        Ok(Self {
            id: n(0)?, name: r.get(1)?, sex: n(2)?, race: n(3)?, job: n(4)?, icon: [n(5)?, n(6)?, n(7)?], level: n(8)?, gx: n(9)?, gy: n(10)?,
            delete_at: n(11)?, exp: n(12)?, money: n(13)?, map: n(14)?, added: [n(15)?, n(16)?, n(17)?, n(18)?, n(19)?], armed: n(20)? != 0,
        })
    }
    pub fn load(db: &Connection, id: i64) -> Result<Option<Self>> {
        one(db, &format!("SELECT {} FROM actors WHERE id=?", Self::COLUMNS), [id], Self::read)
    }
    /// Faksi Timur: Swordsman dan Taoist.
    pub fn east(&self) -> bool {
        self.job == 1 || self.job == 2
    }
}
