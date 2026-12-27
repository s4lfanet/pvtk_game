//! Peliharaan. Satu baris = satu pet; slot 1 = sedang aktif, slot 30+ = di dalam tas.
//! Nama telur, peran, dan skill khas mengikuti teks APK; angka atribut dan kekuatan skill buatan sendiri.
use crate::{Core, data::{self, Data, Skill}, db::{self, Actor}, packet::Out, skills, stats};
use anyhow::{Result, anyhow};
use indexmap::IndexMap;
use rand::{Rng, seq::SliceRandom};
use std::collections::HashMap;

pub const ACTIVE: i64 = 1; // PlayerBag.PET_POS
pub const SKILL_SHOP: i64 = 2100; // 2000-3499 = toko skill pet di klien
const ITEM_KIND: i64 = 32; // ITEM_TYPE_PET
const AGE_MS: i64 = 3650 * 86_400_000; // umur pet: praktis tidak habis
const SP_PER_LEVEL: i64 = 10;
const MAX_SKILL: i64 = 10;
const AUTO_SLOTS: usize = 6;
pub const NATURES: [(i64, &str); 3] = [(7, "Wise"), (8, "Brave"), (9, "Nimble")];
const TAUGHT: i64 = 0; // golongan skill: dari pelatih, bakat acak, khas
const TALENT: i64 = 1;

type Skills = IndexMap<i64, i64>; // ID => level

#[derive(Clone)]
pub struct Pet {
    pub id: i64, actor: i64, pub slot: i64, pub species: i64, pub name: String, pub level: i64, exp: i64, grow: i64, compre: i64,
    learned: String, innate: String, pending: String, off: String,
}

fn sp(level: i64) -> i64 {
    2 + level
}
fn price(level: i64) -> i64 {
    30 * level * level
}
fn to_json(s: &Skills) -> String {
    let map: serde_json::Map<String, serde_json::Value> = s.iter().map(|(id, l)| (id.to_string(), (*l).into())).collect();
    serde_json::Value::Object(map).to_string()
}
/// Skill hasil belajar dan bakat; yang sudah dihapus dari panel dilewati.
fn known(d: &Data, json: &str) -> Skills {
    let map: IndexMap<String, i64> = serde_json::from_str::<serde_json::Map<String, serde_json::Value>>(json)
        .map(|m| m.into_iter().filter_map(|(k, v)| Some((k, v.as_i64()?))).collect()).unwrap_or_default();
    map.into_iter().filter_map(|(k, v)| Some((k.parse().ok()?, v))).filter(|(id, _)| d.petskill.contains_key(id)).collect()
}
fn numbers(json: &str) -> Vec<i64> {
    serde_json::from_str::<Vec<serde_json::Value>>(json).map(|l| l.iter().filter_map(|v| v.as_i64()).collect()).unwrap_or_default()
}
fn write_skill(p: &mut Out, d: &Data, id: i64, level: i64) {
    skills::write_row(p, id, level, &d.petskill[&id], 2); // 2 = dipakai otomatis tiap ronde
}
fn write_cost(p: &mut Out, d: &Data, id: i64, level: i64, job: i64) {
    write_skill(p, d, id, level);
    p.s(sp(level)).s(0).s(0).i(price(level)).b(job).b(skills::need(&d.petskill[&id], level));
}
fn is_han(c: char) -> bool {
    matches!(c as u32, 0x2E80..=0x2FD5 | 0x3005 | 0x3007 | 0x3021..=0x3029 | 0x3400..=0x4DBF | 0x4E00..=0x9FFF | 0xF900..=0xFAFF | 0x20000..=0x323AF)
}
/// Nama tanpa huruf Cina di depannya.
pub fn latin(name: &str) -> &str {
    name.rfind(is_han).map_or(name, |i| name[i..].trim_start_matches(is_han)).trim()
}

impl Pet {
    const COLUMNS: &str = "id, actor_id, slot, species, name, level, exp, grow, compre, learned, innate, pending, off";
    fn read(r: &rusqlite::Row) -> rusqlite::Result<Self> {
        Ok(Self { id: r.get(0)?, actor: r.get(1)?, slot: r.get(2)?, species: r.get(3)?, name: r.get(4)?, level: r.get(5)?, exp: r.get(6)?, grow: r.get(7)?, compre: r.get(8)?,
            learned: r.get(9)?, innate: r.get(10)?, pending: r.get(11)?, off: r.get(12)? })
    }
    fn kind<'a>(&self, d: &'a Data) -> &'a data::Pet {
        d.pet.get(&self.species).or_else(|| d.pet.values().next()).expect("jenis pet selalu ada")
    }
    /// Level skill khas naik sendiri bersama level pet; bakat (compre) mempercepatnya.
    fn signature(&self, d: &Data, level: i64) -> Skills {
        let have = MAX_SKILL.min(1 + level * (20 + self.compre) / 250);
        self.kind(d).skills.iter().filter(|id| d.petskill.contains_key(*id)).map(|id| (*id, have)).collect()
    }
    /// Semua skill: khas, bakat, hasil belajar.
    fn skills(&self, d: &Data) -> Skills {
        let mut all = self.signature(d, self.level);
        for (id, level) in known(d, &self.innate).into_iter().chain(known(d, &self.learned)) {
            all.entry(id).or_insert(level);
        }
        all
    }
    /// STR, CON, AGI, INT, WIS tanpa skill; tambahan tiap level dipengaruhi pertumbuhan (30 = normal).
    fn attributes(&self, d: &Data, level: i64) -> [i64; 5] {
        let kind = self.kind(d);
        std::array::from_fn(|i| kind.base[i] + kind.grow[i] * (level - 1) * (50 + self.grow) / 80)
    }
    /// HP dan MP penuh termasuk skill pasif, dengan rumus MyPet.get.
    fn vitals(&self, d: &Data) -> (i64, i64) {
        let mut power: HashMap<i64, i64> = HashMap::new();
        for (id, level) in self.skills(d) {
            let s = &d.petskill[&id];
            if s.attack.is_none() {
                *power.entry(s.effect).or_default() += s.base + s.step * (level - 1);
            }
        }
        let of = |i: i64| power.get(&i).copied().unwrap_or(0);
        let raw = self.attributes(d, self.level);
        let [str, con, _, int, wis] = std::array::from_fn(|i| {
            let value = raw[i] + of(i as i64 * 2 + 1);
            value + value * of(i as i64 * 2 + 2) / 100
        });
        let up = self.level - 1;
        let hp = con * 65 / 10 + str * 3 + 100 + up * 20 + of(11);
        let mp = int * 5 + wis * 2 + 40 + up * 5 + of(13);
        (hp + hp * of(12) / 100, mp + mp * of(14) / 100)
    }
    fn skill_points(&self, d: &Data) -> i64 {
        let used: i64 = known(d, &self.learned).values().flat_map(|have| 1..=*have).map(sp).sum();
        ((self.level - 1) * SP_PER_LEVEL - used).max(0)
    }
    /// MyPet.fromBytesDetail
    pub fn write_detail(&self, p: &mut Out, d: &Data) {
        let (kind, level, skills, (hp, mp)) = (self.kind(d), self.level, self.skills(d), self.vitals(d));
        p.b(self.id % 100).t(&self.name).b(level).i(kind.style).i(hp).i(mp).i(self.exp).i(stats::exp_max(level)).i(self.skill_points(d));
        for value in self.attributes(d, level) {
            p.s(value);
        }
        p.b(self.grow).b(self.compre).b(0).b(level - 1) // tumbuh, bakat, poin, level tumbuh
            .l(AGE_MS).s(95).b(kind.attack) // umur, akurasi, jenis serangan
            .s(8 + level * 3 + kind.grade * 4).s(12 + level * 4 + kind.grade * 6).b(0).b(kind.nature).b(kind.grade);
        let off = numbers(&self.off);
        let mut auto = skills.keys().filter(|id| d.petskill[*id].attack.is_some() && !off.contains(id));
        p.b(AUTO_SLOTS as i64);
        for _ in 0..AUTO_SLOTS {
            p.s(auto.next().copied().unwrap_or(0));
        }
        p.s(0).s(skills.len() as i64);
        for (id, have) in &skills {
            write_skill(p, d, *id, *have);
        }
        p.b(0).i(0).s(kind.style); // VIP, status bawaan, potret (tx_<nomor>.png, ditanam ke APK)
    }
    /// Item.fromBytes untuk pet (kelas 3).
    pub fn write_item(&self, p: &mut Out, d: &Data) {
        let kind = self.kind(d);
        let nature = NATURES.iter().find(|n| n.0 == kind.nature).map_or("?", |n| n.1);
        p.s(1).s(0).b(0).b(0).s(0).s(self.slot).b(0).b(ITEM_KIND).t(&self.name).b(kind.icon).t(&format!("{}, {nature} nature.", kind.name))
            .b(kind.grade).b(0).s(kind.style).b(self.level).b(0);
    }
    fn can_learn(&self, d: &Data, s: &Skill) -> bool {
        s.family == TAUGHT && (s.nature == 0 || s.nature == self.kind(d).nature)
    }
}

/// Detail pet, atau satu byte -1 bila tidak ada.
pub fn write_optional(p: &mut Out, d: &Data, pet: Option<&Pet>) {
    match pet {
        Some(pet) => pet.write_detail(p, d),
        None => {
            p.b(-1);
        }
    }
}

impl Core<'_> {
    pub fn pet(self, actor: i64, slot: i64) -> Result<Option<Pet>> {
        db::one(self.db, &format!("SELECT {} FROM pets WHERE actor_id=? AND slot=?", Pet::COLUMNS), [actor, slot], Pet::read)
    }
    fn pet_at(self, actor: i64, slot: i64) -> Result<Pet> {
        self.pet(actor, slot)?.ok_or_else(|| anyhow!("pet hilang"))
    }
    pub fn pets(self, actor: i64) -> Result<Vec<Pet>> {
        db::list(self.db, &format!("SELECT {} FROM pets WHERE actor_id=? ORDER BY slot", Pet::COLUMNS), [actor], Pet::read)
    }
    pub fn create_pet(self, actor: i64, slot: i64, species: i64) -> Result<Pet> {
        let kind = self.data.pet.get(&species).ok_or_else(|| anyhow!("jenis pet {species} tidak ada"))?;
        let name: String = Some(latin(&kind.name)).filter(|n| !n.is_empty()).unwrap_or("Pet").chars().take(12).collect();
        let (grow, compre) = (rand::rng().random_range(20..=40), rand::rng().random_range(20..=40));
        db::run(self.db, "INSERT INTO pets(actor_id, slot, species, name, grow, compre) VALUES(?,?,?,?,?,?)", (actor, slot, species, name, grow, compre))?;
        self.pet_at(actor, slot)
    }
    /// Aktifkan pet dari tas; yang sedang aktif bertukar tempat (sama seperti swapItem di klien).
    pub fn equip_pet(self, actor: i64, slot: i64) -> Result<bool> {
        let Some(pet) = self.pet(actor, slot)?.filter(|_| slot != ACTIVE) else { return Ok(false) };
        let old = self.pet(actor, ACTIVE)?;
        db::run(self.db, "UPDATE pets SET slot=? WHERE id=?", [ACTIVE, pet.id])?;
        if let Some(old) = old {
            db::run(self.db, "UPDATE pets SET slot=? WHERE id=?", [slot, old.id])?;
        }
        Ok(true)
    }
    pub fn rest_pet(self, actor: i64, slot: i64) -> Result<()> {
        db::run(self.db, "UPDATE pets SET slot=? WHERE actor_id=? AND slot=?", [slot, actor, ACTIVE])?;
        Ok(())
    }
    pub fn release_pet(self, actor: i64, slot: i64) -> Result<bool> {
        Ok(slot != ACTIVE && db::run(self.db, "DELETE FROM pets WHERE actor_id=? AND slot=?", [actor, slot])? > 0)
    }
    pub fn rename_pet(self, actor: i64, slot: i64, name: &str) -> Result<bool> {
        let name = name.trim();
        Ok((1..=12).contains(&name.chars().count()) && db::run(self.db, "UPDATE pets SET name=? WHERE actor_id=? AND slot=?", (name, actor, slot))? > 0)
    }
    /// Nama dan gambar pet aktif, untuk pemain lain.
    pub fn pet_brief(self, actor: i64) -> Result<Option<(String, i64)>> {
        Ok(self.pet(actor, ACTIVE)?.map(|p| (p.name.clone(), p.kind(self.data).style)))
    }
    /// EXP pet aktif setelah menang, diawali penanda "punya pet".
    pub fn reward_pet(self, p: &mut Out, actor: i64, gain: i64, owner_level: i64) -> Result<()> {
        let pet = self.pet(actor, ACTIVE)?;
        p.b(pet.is_some() as i64);
        pet.map_or(Ok(()), |pet| self.grow_pet(p, &pet, gain, owner_level))
    }
    /// Tambah EXP, ditulis dengan format parsePetReward.
    /// Level pet tidak bisa melewati level pemiliknya, sebab klien menolak memasang pet yang lebih tinggi.
    fn grow_pet(self, p: &mut Out, pet: &Pet, gain: i64, owner_level: i64) -> Result<()> {
        let (level, exp, up) = stats::grow(pet.level, pet.exp + gain, owner_level);
        let exp = exp.min(stats::exp_max(level) - 1);
        db::run(self.db, "UPDATE pets SET level=?, exp=? WHERE id=?", [level, exp, pet.id])?;
        p.i(if up > 0 { gain } else { exp - pet.exp }).b(up); // tertahan di batas level pemilik
        if up > 0 {
            p.s(up * SP_PER_LEVEL).b(up); // poin skill, level tumbuh
            let before = pet.attributes(self.data, pet.level);
            for (value, old) in pet.attributes(self.data, level).iter().zip(before) {
                p.s(value - old);
            }
            let old = pet.signature(self.data, pet.level);
            let better: Vec<_> = pet.signature(self.data, level).into_iter().filter(|(id, l)| old.get(id) != Some(l)).collect();
            p.i(exp).i(stats::exp_max(level)).b(0).b(better.len() as i64);
            for (id, have) in better {
                write_skill(p, self.data, id, have);
            }
        }
        Ok(())
    }
    /// Tiket EXP. @return false bila pet sudah setara level pemiliknya
    pub fn feed_pet(self, p: &mut Out, pet: &Pet, exp: i64, owner_level: i64) -> Result<bool> {
        if pet.level >= owner_level && pet.exp >= stats::exp_max(pet.level) - 1 {
            return Ok(false);
        }
        self.grow_pet(p, pet, exp, owner_level)?;
        self.pet_at(pet.actor, pet.slot)?.write_item(p, self.data);
        Ok(true)
    }
    /// Batu Pemurni: undi ulang pertumbuhan dan bakat, pet kembali ke level 1 (sesuai peringatan di klien).
    pub fn purify_pet(self, p: &mut Out, pet: &Pet) -> Result<()> {
        let (grow, compre): (i64, i64) = (rand::rng().random_range(10..=50), rand::rng().random_range(10..=50));
        db::run(self.db, "UPDATE pets SET level=1, exp=0, learned='{}', grow=?, compre=? WHERE id=?", [grow, compre, pet.id])?;
        let pet = self.pet_at(pet.actor, pet.slot)?;
        pet.write_item(p, self.data);
        pet.write_detail(p, self.data);
        Ok(())
    }
    /// Batu Potensi: dua bakat acak. Bila sudah punya, bakat baru menunggu persetujuan pemain (12022).
    pub fn awaken_pet(self, p: &mut Out, pet: &Pet) -> Result<bool> {
        let mut pool: Vec<i64> = self.data.petskill.iter().filter(|(_, s)| s.family == TALENT).map(|(id, _)| *id).collect();
        if pool.len() < 2 {
            return Ok(false);
        }
        let mut dice = rand::rng();
        pool.shuffle(&mut dice);
        let new: Skills = pool[..2].iter().map(|id| (*id, dice.random_range(1..=5).min(dice.random_range(1..=5)))).collect(); // level tinggi lebih jarang
        let old = known(self.data, &pet.innate);
        let column = if old.len() == 2 { "pending" } else { "innate" };
        db::run(self.db, &format!("UPDATE pets SET {column}=? WHERE id=?"), (to_json(&new), pet.id))?;
        let old: Vec<i64> = if old.len() == 2 { old.into_keys().collect() } else { vec![] }; // klien membandingkan dua lawan dua
        p.b(old.len() as i64);
        for id in old {
            p.s(id);
        }
        p.b(2);
        for (id, level) in new {
            write_skill(p, self.data, id, level);
        }
        Ok(true)
    }
    /// 12022: setuju mengganti bakat lama.
    pub fn confirm_talent(self, actor: i64, number: i64) -> Result<bool> {
        let Some(pet) = self.pets(actor)?.into_iter().find(|p| p.id % 100 == number && p.pending != "{}") else { return Ok(false) };
        db::run(self.db, "UPDATE pets SET innate=pending, pending='{}' WHERE id=?", [pet.id])?;
        Ok(true)
    }
    /// 14004/14005: nyalakan atau matikan skill otomatis.
    pub fn auto_skill(self, actor: i64, skill: i64, on: bool) -> Result<bool> {
        let Some(pet) = self.pet(actor, ACTIVE)?.filter(|p| p.skills(self.data).contains_key(&skill)) else { return Ok(false) };
        let mut off = numbers(&pet.off);
        off.retain(|id| *id != skill);
        if !on {
            off.push(skill);
        }
        db::run(self.db, "UPDATE pets SET off=? WHERE id=?", (serde_json::to_string(&off)?, pet.id))?;
        Ok(true)
    }
    /// 14001 untuk pelatih pet.
    pub fn pet_skill_shop(self, a: &Actor) -> Result<Out> {
        let mut out = Out::new(14001);
        out.s(SKILL_SHOP);
        let Some(pet) = self.pet(a.id, ACTIVE)? else {
            out.b(-1).t("Equip a pet before visiting the trainer");
            return Ok(out);
        };
        let have = known(self.data, &pet.learned);
        let list: Vec<i64> = self.data.petskill.iter().filter(|(_, s)| pet.can_learn(self.data, s)).map(|(id, _)| *id).collect();
        out.b(list.len() as i64).b(40);
        for id in list {
            write_cost(&mut out, self.data, id, MAX_SKILL.min(have.get(&id).unwrap_or(&0) + 1), a.job);
            out.b(MAX_SKILL);
        }
        Ok(out)
    }
    /// 14002 untuk pelatih pet.
    pub fn learn_pet_skill(self, a: &Actor, id: i64, level: i64) -> Result<Out> {
        let fail = |why: String| Ok(Out::fail(14002, why));
        let Some(pet) = self.pet(a.id, ACTIVE)? else { return fail("Equip a pet first".into()) };
        let mut have = known(self.data, &pet.learned);
        let Some(s) = self.data.petskill.get(&id).filter(|s| pet.can_learn(self.data, s) && level == have.get(&id).unwrap_or(&0) + 1 && level <= MAX_SKILL) else {
            return fail("This skill cannot be learned".into());
        };
        if pet.level < skills::need(s, level) {
            return fail(format!("Requires pet level {}", skills::need(s, level)));
        }
        let (points, money) = (pet.skill_points(self.data) - sp(level), a.money - price(level));
        if points < 0 || money < 0 {
            return fail(if points < 0 { "Not enough pet skill points" } else { "Not enough money" }.into());
        }
        have.insert(id, level);
        let change = self.db.unchecked_transaction()?;
        db::run(self.db, "UPDATE actors SET money=? WHERE id=?", [money, a.id])?;
        db::run(self.db, "UPDATE pets SET learned=? WHERE id=?", (to_json(&have), pet.id))?;
        change.commit()?;
        let mut out = Out::new(14002);
        out.b(0).i(id).i(points).i(0).i(0).i(money).b((level < MAX_SKILL) as i64);
        if level < MAX_SKILL {
            write_cost(&mut out, self.data, id, level + 1, a.job);
        }
        out.b(0); // tanpa bonus level
        Ok(out)
    }
}
