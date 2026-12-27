//! Data permainan yang bisa diatur dari panel admin. Isi bawaan ada di data/bawaan.json;
//! perubahan disimpan di tabel game_data (satu baris JSON per entri) dan menimpa bawaan.
use crate::{db, gear, items, monsters, pets, world};
use anyhow::{Result, anyhow};
use indexmap::IndexMap;
use rusqlite::Connection;
use serde_json::Value;
use std::{collections::{HashMap, HashSet}, sync::LazyLock};

pub const KINDS: [&str; 11] = ["item", "equip", "monster", "group", "spawn", "npc", "quest", "skill", "dungeon", "pet", "petskill"];
pub const HIGH_LEVEL: i64 = 30; // mulai level ini EXP memakai pengali sendiri
pub type Table<T> = IndexMap<i64, T>;
pub type Rows = IndexMap<String, Table<Value>>;

static DEFAULTS: LazyLock<Rows> = LazyLock::new(|| {
    let all: IndexMap<String, Vec<(i64, Value)>> = {
        let v: Value = serde_json::from_str(include_str!("../data/bawaan.json")).expect("bawaan.json rusak");
        let Value::Object(o) = v else { panic!("bawaan.json rusak") };
        o.into_iter()
            .map(|(k, l)| (k, l.as_array().expect("daftar").iter().map(|r| (r[0].as_i64().expect("nomor"), r[1].clone())).collect()))
            .collect()
    };
    let mut rows: Rows = all.into_iter().map(|(k, l)| (k, l.into_iter().collect())).collect();
    // quest tanpa hadiah pilihan dan barang tanpa isi peti boleh tidak menulis kolom terakhir
    for (kind, length) in [("quest", 14), ("item", 9)] {
        for row in rows.get_mut(kind).into_iter().flat_map(|t| t.values_mut()) {
            if let Value::Array(r) = row && r.len() == length {
                r.push(Value::Array(vec![]));
            }
        }
    }
    rows
});
pub fn defaults() -> &'static Rows {
    &DEFAULTS
}

#[derive(Clone)]
pub struct Item { pub name: String, pub info: String, pub icon: i64, pub price: i64, pub power: i64, pub value: i64, pub grade: i64, pub stack: i64, pub shop: i64, pub contents: Vec<(i64, i64)> }
#[derive(Clone)]
pub struct Equip {
    pub name: String, pub kind: i64, pub level: i64, pub grade: i64, pub job: i64, pub price: i64, pub sold: bool, pub atk: [i64; 2], pub def: [i64; 3],
    pub power: [(i64, i64); 2], pub look: i64, pub icon: i64,
}
/// sprite negatif = manusia (lihat monsters::HUMANS); drop -1 = perlengkapan acak
pub struct Monster { pub name: String, pub sprite: i64, pub level: i64, pub hp: i64, pub atk: [i64; 2], pub exp: i64, pub silver: i64, pub drop: i64, pub chance: i64 }
pub struct Group { pub monster: i64, pub count: i64, pub helper: i64 }
#[derive(Clone, Copy)]
pub struct Spawn { pub group: i64, pub x: i64, pub y: i64 }
/// kind: 0 quest, 2 toko, 3 portal, 5 menu dungeon, 7 guru skill
#[derive(Clone)]
pub struct Npc { pub map: i64, pub name: String, pub x: i64, pub y: i64, pub kind: i64, pub talk: String }
pub struct Hunt { pub monster: i64, pub name: String, pub count: i64 }
/// faction: 0 semua, 1 Barat, 2 Timur
pub struct Quest {
    pub title: String, pub giver: i64, pub target: i64, pub summary: String, pub offer: String, pub done: String, pub exp: i64, pub silver: i64,
    pub hunts: Vec<Hunt>, pub item: i64, pub prev: i64, pub faction: i64, pub gear: Vec<i64>, pub choices: Vec<i64>, pub level: i64,
}
pub struct Attack { pub kind: i64, pub area: i64, pub mp: i64, pub anime: i64, pub rounds: i64 }
/// family: kelas untuk skill karakter, golongan untuk skill pet; nature: sifat pet yang boleh (0 = semua)
pub struct Skill { pub name: String, pub info: String, pub level: i64, pub effect: i64, pub base: i64, pub step: i64, pub attack: Option<Attack>, pub family: i64, pub nature: i64 }
pub struct Dungeon { pub name: String, pub level: i64, pub limit: i64, pub bonus: i64, pub theme: i64, pub open: bool, pub spawns: Vec<Spawn> }
pub struct Pet { pub name: String, pub style: i64, pub icon: i64, pub grade: i64, pub nature: i64, pub attack: i64, pub base: [i64; 5], pub grow: [i64; 5], pub skills: Vec<i64> }

/// Pembaca kolom satu baris JSON.
struct Cells<'a>(&'a [Value]);
impl Cells<'_> {
    fn n(&self, i: usize) -> Result<i64> {
        self.0.get(i).and_then(Value::as_i64).ok_or_else(|| anyhow!("kolom {i} bukan angka"))
    }
    /// kolom yang ditambahkan belakangan boleh tidak ada
    fn later(&self, i: usize, default: i64) -> Result<i64> {
        if self.0.len() > i { self.n(i) } else { Ok(default) }
    }
    fn t(&self, i: usize) -> Result<String> {
        self.0.get(i).and_then(Value::as_str).map(str::to_owned).ok_or_else(|| anyhow!("kolom {i} bukan teks"))
    }
    fn list(&self, i: usize) -> Result<&[Value]> {
        match self.0.get(i) {
            None => Ok(&[]),
            Some(v) => v.as_array().map(Vec::as_slice).ok_or_else(|| anyhow!("kolom {i} bukan daftar")),
        }
    }
    fn numbers<const N: usize>(&self, from: usize) -> Result<[i64; N]> {
        let mut out = [0; N];
        for (k, o) in out.iter_mut().enumerate() {
            *o = self.n(from + k)?;
        }
        Ok(out)
    }
}
fn cells(v: &Value) -> Result<Cells<'_>> {
    v.as_array().map(|a| Cells(a)).ok_or_else(|| anyhow!("bukan daftar"))
}
fn spawns(list: &[Value]) -> Result<Vec<Spawn>> {
    list.iter().map(|v| cells(v).and_then(|c| Ok(Spawn { group: c.n(0)?, x: c.n(1)?, y: c.n(2)? }))).collect()
}
/// Isi peti: daftar [nomor barang, jumlah].
fn pairs(list: &[Value]) -> Result<Vec<(i64, i64)>> {
    list.iter().map(|v| cells(v).and_then(|c| Ok((c.n(0)?, c.n(1)?)))).collect()
}
fn numbers(list: &[Value]) -> Result<Vec<i64>> {
    list.iter().map(|v| v.as_i64().ok_or_else(|| anyhow!("isi daftar bukan angka"))).collect()
}
fn skill(v: &Value) -> Result<Skill> {
    let c = cells(v)?;
    let attack = match c.0.get(6) {
        None | Some(Value::Null) => None,
        Some(a) => {
            let a = cells(a)?;
            Some(Attack { kind: a.n(0)?, area: a.n(1)?, mp: a.n(2)?, anime: a.n(3)?, rounds: a.later(4, 0)? })
        }
    };
    Ok(Skill { name: c.t(0)?, info: c.t(1)?, level: c.n(2)?, effect: c.n(3)?, base: c.n(4)?, step: c.n(5)?, attack, family: c.n(7)?, nature: c.later(8, 0)? })
}

#[derive(Default)]
pub struct Data {
    /// baris mentah untuk panel
    pub rows: Rows,
    pub item: Table<Item>,
    pub equip: Table<Equip>,
    /// semua barang: item + equip dalam bentuk Item
    pub goods: Table<Item>,
    pub monster: Table<Monster>,
    pub group: Table<Group>,
    pub spawn: Table<Vec<Spawn>>,
    pub npc: Table<Npc>,
    pub quest: Table<Quest>,
    pub skill: Table<Skill>,
    pub dungeon: Table<Dungeon>,
    pub pet: Table<Pet>,
    pub petskill: Table<Skill>,
    pub settings: HashMap<String, String>,
}

impl Data {
    pub fn load(db: &Connection) -> Result<Self> {
        let mut rows = DEFAULTS.clone();
        for (kind, id, json) in db::list(db, "SELECT kind, id, json FROM game_data ORDER BY id", [], |r| Ok((r.get::<_, String>(0)?, r.get::<_, i64>(1)?, r.get::<_, String>(2)?)))? {
            let (Some(table), Ok(Value::Array(mut row))) = (rows.get_mut(&kind), serde_json::from_str(&json)) else { continue };
            for (i, value) in match kind.as_str() {
                "monster" => vec![(8, Value::from(0)), (9, Value::from(0))],
                "quest" => vec![(12, Value::Array(vec![])), (13, Value::from(1)), (14, Value::Array(vec![]))],
                "petskill" => vec![(8, Value::from(0))],
                "item" => vec![(9, Value::Array(vec![]))],
                _ => vec![],
            } {
                if row.len() == i {
                    row.push(value);
                }
            }
            table.insert(id, Value::Array(row));
        }
        let mut d = Data { settings: HashMap::from([("exp", "100"), ("exp_high", "300"), ("silver", "100"), ("notice", ""), ("register", ""), ("version", "0")].map(|(k, v)| (k.to_owned(), v.to_owned()))), ..Default::default() };
        d.settings.extend(db::list(db, "SELECT k, v FROM settings", [], |r| Ok((r.get::<_, String>(0)?, r.get::<_, String>(1)?)))?);
        for (kind, table) in &mut rows {
            table.retain(|id, row| match d.add(kind, *id, row) {
                Ok(()) => true,
                Err(e) => {
                    eprintln!("Data {kind} {id} dilewati: {e}");
                    false
                }
            });
        }
        d.rows = rows;
        d.goods = d.item.clone();
        for (id, g) in &d.equip {
            let shop = if !g.sold { 0 } else if gear::is_weapon(g.kind) || g.kind == gear::MOUNT { gear::WEAPON_SHOP } else { gear::ARMOR_SHOP };
            d.goods.insert(*id, Item { name: g.name.clone(), info: String::new(), icon: g.icon, price: g.price, power: 0, value: 0, grade: g.grade, stack: 1, shop, contents: vec![] });
        }
        Ok(d)
    }

    fn add(&mut self, kind: &str, id: i64, row: &Value) -> Result<()> {
        let c = cells(row)?;
        match kind {
            "item" => { self.item.insert(id, Item { name: c.t(0)?, info: c.t(1)?, icon: c.n(2)?, price: c.n(3)?, power: c.n(4)?, value: c.n(5)?, grade: c.n(6)?, stack: c.n(7)?, shop: c.n(8)?, contents: pairs(c.list(9)?)? }); }
            "equip" => {
                self.equip.insert(id, Equip { name: c.t(0)?, kind: c.n(1)?, level: c.n(2)?, grade: c.n(3)?, job: c.n(4)?, price: c.n(5)?, sold: c.n(6)? != 0, atk: c.numbers(7)?, def: c.numbers(9)?,
                    power: [(c.n(12)?, c.n(13)?), (c.n(14)?, c.n(15)?)], look: c.n(16)?, icon: c.n(17)? });
            }
            "monster" => { self.monster.insert(id, Monster { name: c.t(0)?, sprite: c.n(1)?, level: c.n(2)?, hp: c.n(3)?, atk: c.numbers(4)?, exp: c.n(6)?, silver: c.n(7)?, drop: c.n(8)?, chance: c.n(9)? }); }
            "group" => { self.group.insert(id, Group { monster: c.n(0)?, count: c.n(1)?, helper: c.n(2)? }); }
            "spawn" => { self.spawn.insert(id, spawns(c.0)?); }
            "npc" => { self.npc.insert(id, Npc { map: c.n(0)?, name: c.t(1)?, x: c.n(2)?, y: c.n(3)?, kind: c.n(4)?, talk: c.t(5)? }); }
            "quest" => {
                let hunts = c.list(8)?.iter().map(|h| cells(h).and_then(|h| Ok(Hunt { monster: h.n(0)?, name: h.t(1)?, count: h.n(2)? }))).collect::<Result<_>>()?;
                self.quest.insert(id, Quest { title: c.t(0)?, giver: c.n(1)?, target: c.n(2)?, summary: c.t(3)?, offer: c.t(4)?, done: c.t(5)?, exp: c.n(6)?, silver: c.n(7)?, hunts,
                    item: c.n(9)?, prev: c.n(10)?, faction: c.n(11)?, gear: numbers(c.list(12)?)?, level: c.n(13)?, choices: numbers(c.list(14)?)? });
            }
            "skill" => { self.skill.insert(id, skill(row)?); }
            "petskill" => { self.petskill.insert(id, skill(row)?); }
            "dungeon" => { self.dungeon.insert(id, Dungeon { name: c.t(0)?, level: c.n(1)?, limit: c.n(2)?, bonus: c.n(3)?, theme: c.n(4)?, open: c.n(5)? != 0, spawns: spawns(c.list(6)?)? }); }
            "pet" => {
                self.pet.insert(id, Pet { name: c.t(0)?, style: c.n(1)?, icon: c.n(2)?, grade: c.n(3)?, nature: c.n(4)?, attack: c.n(5)?, base: c.numbers(6)?, grow: c.numbers(11)?, skills: numbers(c.list(16)?)? });
            }
            _ => {}
        }
        Ok(())
    }

    pub fn setting(&self, key: &str) -> &str {
        self.settings.get(key).map_or("", String::as_str)
    }
    pub fn percent(&self, key: &str, value: i64) -> i64 {
        value * self.setting(key).parse().unwrap_or(100) / 100
    }
    /// EXP dengan pengali level atas.
    pub fn high_exp(&self, exp: i64, level: i64) -> i64 {
        if level >= HIGH_LEVEL { self.percent("exp_high", exp) } else { exp }
    }
    pub fn open_dungeon(&self, map: i64) -> Option<&Dungeon> {
        self.dungeon.get(&map).filter(|d| d.open)
    }
    pub fn open_dungeons(&self) -> impl Iterator<Item = (i64, &Dungeon)> {
        self.dungeon.iter().filter(|(_, d)| d.open).map(|(id, d)| (*id, d))
    }
    /// Kelompok monster di sebuah peta.
    pub fn spawns(&self, map: i64) -> &[Spawn] {
        self.spawn.get(&map).or_else(|| self.open_dungeon(map).map(|d| &d.spawns)).map_or(&[], Vec::as_slice)
    }
    /// NPC yang bisa memberi atau menerima quest.
    pub fn people(&self) -> impl Iterator<Item = i64> {
        self.npc.iter().filter(|(_, n)| n.kind == 0).map(|(id, _)| *id)
    }

    /// Periksa seluruh data; kesalahan pertama dikembalikan sebagai kalimat untuk panel.
    pub fn problem(&self, db: &Connection) -> Result<Option<String>> {
        Ok(self.check(db)?.err())
    }
    fn check(&self, db: &Connection) -> Result<Result<(), String>> {
        let owned = db::list(db, "SELECT item_id FROM items UNION SELECT json_extract(j.value,'$[0]') FROM mails, json_each(mails.items) j", [], |r| r.get::<_, i64>(0))?;
        let species = db::list(db, "SELECT DISTINCT species FROM pets", [], |r| r.get::<_, i64>(0))?;
        Ok(self.consistent(&owned, &species))
    }
    fn consistent(&self, owned: &[i64], species: &[i64]) -> Result<(), String> {
        let no = |s: String| Err(s);
        for (id, i) in &self.item {
            if i.power == items::PET_EGG && !self.pet.contains_key(&i.value) {
                return no(format!("Barang {id}: untuk telur, kolom nilai harus berisi nomor jenis pet yang ada."));
            }
            if i.shop != 0 && i.price < 1 {
                return no(format!("Barang {id}: harga harus lebih dari 0 kalau dijual di toko."));
            }
        }
        if let Some(id) = owned.iter().find(|i| !self.goods.contains_key(*i)) {
            return no(format!("Barang {id} masih dimiliki pemain, jadi belum bisa dihapus."));
        }
        if let Some(id) = species.iter().find(|i| !self.pet.contains_key(*i)) {
            return no(format!("Jenis pet {id} masih dimiliki pemain, jadi belum bisa dihapus."));
        }
        for (id, p) in &self.pet {
            if p.skills.iter().any(|s| !self.petskill.contains_key(s)) {
                return no(format!("Jenis pet {id} memakai skill yang tidak ada."));
            }
            if !pets::NATURES.iter().any(|n| n.0 == p.nature) {
                return no(format!("Jenis pet {id}: sifat tidak dikenal."));
            }
        }
        for (id, g) in &self.equip {
            if self.item.contains_key(id) {
                return no(format!("Nomor {id} dipakai barang dan perlengkapan sekaligus."));
            }
            if g.atk[0] > g.atk[1] {
                return no(format!("Perlengkapan {id}: serangan minimum lebih besar daripada maksimum."));
            }
            if g.sold && g.price < 1 {
                return no(format!("Perlengkapan {id}: harga harus lebih dari 0 kalau dijual."));
            }
        }
        for job in 1..=4 {
            for shop in items::GENERAL_SHOP..=items::PET_SHOP {
                if items::sold(self, shop, job).len() > 120 {
                    return no("Terlalu banyak barang di satu toko (maksimum 120 untuk tiap kelas).".into());
                }
            }
        }
        for (id, m) in &self.monster {
            if m.drop > 0 && !self.goods.contains_key(&m.drop) {
                return no(format!("Monster {id} menjatuhkan barang yang tidak ada."));
            }
            if m.atk[0] > m.atk[1] {
                return no(format!("Monster {id}: serangan minimum lebih besar daripada maksimum."));
            }
        }
        for (id, g) in &self.group {
            if !self.monster.contains_key(&g.monster) || (g.helper != 0 && !monsters::FIGHTERS.iter().any(|f| f.0 == g.helper)) {
                return no(format!("Kelompok {id} memakai monster atau pembantu yang tidak ada."));
            }
        }
        let places = world::NAMES.iter().map(|(map, name)| (*map, *name, if *map == world::VILLAGE { 5 } else { 19 }, self.spawn.get(map)))
            .chain(self.dungeon.iter().map(|(map, d)| (*map, d.name.as_str(), 40, Some(&d.spawns))));
        for (map, name, max, list) in places {
            let list = list.map_or(&[][..], Vec::as_slice);
            if list.len() > max {
                return no(format!("{name}: maksimum {max} kelompok monster."));
            }
            for s in list {
                if !self.group.contains_key(&s.group) {
                    return no(format!("{name} memakai kelompok {} yang tidak ada.", s.group));
                }
                if world::blocked(world::theme(self, map), s.x, s.y) {
                    return no(format!("{name}: titik ({}, {}) terhalang, pilih kotak lain.", s.x, s.y));
                }
            }
        }
        for n in self.npc.values() {
            if world::blocked(n.map, n.x, n.y) {
                return no(format!("NPC {}: titik ({}, {}) terhalang.", n.name, n.x, n.y));
            }
        }
        for i in self.item.values() {
            if i.power == crate::items::CHEST && i.contents.is_empty() {
                return no(format!("Peti {}: isinya masih kosong.", i.name));
            }
            for (id, count) in &i.contents {
                let Some(good) = self.goods.get(id) else { return no(format!("Peti {}: isinya barang yang tidak ada.", i.name)) };
                if *count < 1 || *count > good.stack {
                    return no(format!("Peti {}: jumlah {} harus 1 sampai {}.", i.name, good.name, good.stack));
                }
            }
        }
        let people: HashSet<i64> = self.people().collect();
        for (id, q) in &self.quest {
            if !people.contains(&q.giver) || !people.contains(&q.target) {
                return no(format!("Quest {id}: NPC pemberi atau tujuan tidak ada."));
            }
            if q.hunts.iter().any(|h| !self.monster.contains_key(&h.monster)) {
                return no(format!("Quest {id} memburu monster yang tidak ada."));
            }
            if q.gear.iter().chain([&q.item]).chain(&q.choices).any(|g| *g != 0 && !self.goods.contains_key(g)) {
                return no(format!("Quest {id} memberi barang yang tidak ada."));
            }
            let homes = [self.npc[&q.giver].map, self.npc[&q.target].map];
            if q.faction != 0 {
                if homes.iter().any(|m| !world::allowed(*m, q.faction == 2)) {
                    return no(format!("Quest {id}: NPC-nya berada di peta faksi lain."));
                }
            } else if homes.iter().any(|m| *m != world::VILLAGE) {
                return no(format!("Quest {id} untuk semua faksi, jadi NPC-nya harus di desa."));
            }
            let (mut seen, mut at) = (HashSet::new(), *id);
            while at != 0 {
                let Some(step) = self.quest.get(&at).filter(|_| seen.insert(at)) else {
                    return no(format!("Quest {id}: syarat quest sebelumnya berputar atau tidak ada."));
                };
                if step.faction != 0 && step.faction != q.faction {
                    return no(format!("Quest {id}: syaratnya quest milik faksi lain."));
                }
                at = step.prev;
            }
        }
        for job in 1..=4 {
            if self.skill.values().filter(|s| s.family == job).count() > 40 {
                return no("Maksimum 40 skill per kelas.".into());
            }
        }
        Ok(())
    }
}
