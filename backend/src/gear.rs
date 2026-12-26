//! Perlengkapan. Nama, ID, dan ikon dari kamus APK; angka mengikuti pola kartu barang asli (isi datanya di data/bawaan.json).
use crate::{Core, data::{Data, Equip}, db::{self, Actor}, items, packet::Out};
use anyhow::Result;
use rand::seq::IndexedRandom;
use std::collections::HashMap;

pub const RING: i64 = 9;
pub const MOUNT: i64 = 11;
pub const WEAPON_SHOP: i64 = 2;
pub const ARMOR_SHOP: i64 = 3;
const CLASSES: [&str; 6] = ["All", "Swordsman", "Taoist", "Warrior", "Mage", "Taoist and Mage"];
const LEFT: i64 = 8; // tempat senjata
const RIGHT: i64 = 10;
const TWO_HANDS: [i64; 7] = [14, 16, 18, 19, 20, 22, 23];

pub fn is_weapon(kind: i64) -> bool {
    kind >= 13
}
/// Jenis => tempat di badan (PlayerBag.getEquipPosByType).
fn places(kind: i64) -> &'static [i64] {
    match kind {
        0 => &[7],
        1 => &[5],
        2 => &[12],
        3 => &[13],
        4 => &[11],
        5 => &[4],
        10 => &[14],
        6 => &[9],
        7 => &[6],
        RING => &[2, 16],
        MOUNT => &[15],
        _ => &[LEFT, RIGHT],
    }
}
/// Jenis serangan (0 tebas, 2 tusuk, 3 panah, 4 sihir) dan akurasi senjata.
fn strike(kind: i64) -> (i64, i64) {
    match kind {
        13 => (2, 120),
        15 => (0, 120),
        19 => (4, 110),
        20 => (2, 110),
        21 => (3, 120),
        22 => (3, 110),
        23 => (3, 115),
        _ => (0, 110),
    }
}
pub fn fits(g: &Equip, job: i64) -> bool {
    g.job == 0 || g.job == job || (g.job == 5 && (job == 2 || job == 4))
}
/// Senjata Lv 1 tiap kelas (0 = tidak ada).
pub fn class_weapon(job: i64) -> i64 {
    match job {
        1 => 45101,
        2 | 4 => 20005,
        3 => 20400,
        _ => 0,
    }
}
/// Syarat atribut dari kartu asli: STR, CON, AGI, INT, WIS menurut kelas dan level.
fn needs(g: &Equip) -> [i64; 5] {
    let l = g.level;
    if is_weapon(g.kind) {
        return [if g.job == 3 { l } else { 0 }, 0, if g.job == 1 { l } else { 0 }, 0, 0];
    }
    match g.job {
        1 => [0, l * 3 / 10, l, 0, 0],
        2 => [0, l / 5, 0, 0, 2 * l],
        3 => [l, l * 3 / 10, 0, 0, 0],
        4 => [0, l / 5, 0, l, l / 2],
        _ => [0; 5],
    }
}

/// Item.fromBytesAtts2 untuk kelas 1 (senjata) dan 2 (lainnya).
pub fn write_attributes(p: &mut Out, id: i64, g: &Equip) {
    let weapon = is_weapon(g.kind);
    let (attack, hit) = strike(g.kind);
    let suits = if g.job == 0 { "For all classes".to_owned() } else { format!("For {}", CLASSES.get(g.job as usize).unwrap_or(&"?")) };
    p.b(g.kind).s(id).t(&g.name).b(g.icon).t(&suits)
        .b(g.grade).b(0).b(1) // kualitas, ikat, tumpukan
        .s(g.look).s(0).b(200) // gambar, masa berlaku, daya tahan
        .i(g.price / 4).b(0).b(0).b(g.level); // harga jual, lubang permata, set
    for need in needs(g) {
        p.s(need);
    }
    p.s(g.def[0]).s(g.def[1]).s(g.def[2]).b(g.power[0].0).s(g.power[0].1).b(g.power[1].0).s(g.power[1].1).b(0).s(0)
        .t("").b(0).s(0).b(0).s(0); // teks skill, bonus ikatan
    if weapon {
        p.b(attack).b(0).s(g.atk[0]).s(g.atk[1]);
    }
    p.b(0).b(0); // bintang
    if weapon {
        p.b(hit);
    }
    p.b(0).s(0).s(0).s(0).s(0).b(0).b(0).b(0); // VIP, sihiran, peningkatan
}

/// Hadiah acak: perlengkapan untuk kelas ini, tidak melewati level yang diberikan.
pub fn random(d: &Data, job: i64, level: i64) -> Option<i64> {
    let pool: Vec<i64> = d.equip.iter().filter(|(_, g)| fits(g, job) && g.kind != MOUNT && g.level <= level && g.level >= level - 10).map(|(id, _)| *id).collect();
    pool.choose(&mut rand::rng()).copied()
}

/// Tambahan atribut dari perlengkapan: ID efek => jumlah.
#[derive(Default)]
pub struct Bonus(HashMap<i64, i64>);
impl Bonus {
    pub fn get(&self, power: i64) -> i64 {
        self.0.get(&power).copied().unwrap_or(0)
    }
}

impl<'a> Core<'a> {
    /// Tempat => perlengkapan yang dipakai.
    fn worn(self, actor: i64) -> Result<HashMap<i64, &'a Equip>> {
        let rows = db::list(self.db, "SELECT slot, item_id FROM items WHERE actor_id=? AND slot<30", [actor], |r| Ok((r.get(0)?, r.get::<_, i64>(1)?)))?;
        Ok(rows.into_iter().filter_map(|(slot, id)| Some((slot, self.data.equip.get(&id)?))).collect())
    }
    pub fn bonus(self, actor: i64) -> Result<Bonus> {
        let mut sum = Bonus::default();
        for g in self.worn(actor)?.values() {
            for (power, value) in g.power {
                *sum.0.entry(power).or_default() += value;
            }
        }
        Ok(sum)
    }
    fn swap(self, actor: i64, a: i64, b: i64) -> Result<()> {
        db::run(self.db, "UPDATE items SET slot=CASE slot WHEN ?1 THEN -1 ELSE -2 END WHERE actor_id=?2 AND slot IN (?1,?3)", [a, actor, b])?;
        db::run(self.db, "UPDATE items SET slot=CASE slot WHEN -1 THEN ?3 ELSE ?1 END WHERE actor_id=?2 AND slot<0", [a, actor, b])?;
        Ok(())
    }
    /// Pasang barang dari tas; pemilihan tempat meniru PlayerBag.equipItem karena klien tidak menunggu balasan.
    pub fn equip(self, a: &Actor, slot: i64, place: i64) -> Result<bool> {
        let id = db::number(self.db, "SELECT item_id FROM items WHERE actor_id=? AND slot=?", [a.id, slot])?;
        let Some(g) = self.data.equip.get(&id).filter(|g| slot >= items::FIRST_SLOT && a.level >= g.level) else { return Ok(false) };
        let mut worn = self.worn(a.id)?;
        let mut choices = places(g.kind).to_vec();
        if choices.contains(&place) {
            choices = vec![place];
        }
        if is_weapon(g.kind) {
            let hands: Vec<_> = [LEFT, RIGHT].iter().filter_map(|h| worn.get(h)).collect();
            if hands.iter().any(|h| h.kind != g.kind) || TWO_HANDS.contains(&g.kind) {
                if hands.len() == 2 {
                    let Some(free) = self.free_slot(a.id)? else { return Ok(false) };
                    self.swap(a.id, RIGHT, free)?;
                } else if worn.contains_key(&RIGHT) {
                    self.swap(a.id, LEFT, RIGHT)?;
                }
                choices = vec![LEFT];
                worn.remove(&LEFT);
            }
        }
        let target = choices.iter().find(|p| !worn.contains_key(p)).unwrap_or(&choices[0]);
        self.swap(a.id, *target, slot)?;
        self.look(a)?;
        Ok(true)
    }
    /// Senjata pertama, langsung terpasang. Wajib ada: di rumus klien, akurasi serangan fisik berasal dari senjata
    /// (tanpa senjata hampir selalu meleset). Diberikan sekali per karakter, termasuk karakter lama.
    pub fn starter(self, a: &Actor) -> Result<()> {
        let weapon = class_weapon(a.job);
        if weapon == 0 {
            return Ok(());
        }
        if a.armed || self.free_slot(a.id)?.is_none() {
            return Ok(());
        }
        db::run(self.db, "UPDATE actors SET armed=1 WHERE id=?", [a.id])?;
        if !self.worn(a.id)?.values().any(|g| is_weapon(g.kind)) && self.data.equip.contains_key(&weapon) {
            db::run(self.db, "INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,1)", [a.id, LEFT, weapon])?;
            self.look(a)?;
        }
        Ok(())
    }
    pub fn unequip(self, a: &Actor, slot: i64) -> Result<bool> {
        let Some(free) = self.free_slot(a.id)?.filter(|_| slot < items::FIRST_SLOT) else { return Ok(false) };
        self.swap(a.id, slot, free)?;
        self.look(a)?;
        Ok(true)
    }
    /// Hitung ulang kode penampilan (salinan Player.updateIcon) supaya pemain lain dan daftar karakter ikut berubah.
    fn look(self, a: &Actor) -> Result<()> {
        let worn = self.worn(a.id)?;
        // (gaya, warna); per = jumlah nomor gambar tiap gaya
        let style = |place: i64, base: i64, per: i64| match worn.get(&place).map_or(0, |g| g.look) - base {
            v if v > 0 => ((v - 1) / per + 1, ((v - 1) % per) & 3),
            _ => (0, 0),
        };
        let mut icon1 = (a.icon[0] & 0x1FFFF) | 131072 | 2097152;
        let (s, c) = style(7, 10000, 4);
        icon1 |= (s & 31) << 25 | c << 30;
        let (s, c) = style(13, 4000, 8);
        let mut icon2 = (s & 15) | c << 4 | (s >> 4 & 1) << 31;
        let (s, c) = style(LEFT, 8000, 4);
        icon2 |= (s & 255) << 6 | c << 14;
        let (s, c) = style(RIGHT, 8000, 4);
        icon2 |= (s & 255) << 16 | c << 24;
        let (s, c) = style(4, 5000, 4);
        let mut icon3 = (s & 15) | c << 4 | (s >> 4 & 1) << 28;
        let (s, c) = style(5, 6000, 8);
        icon3 |= (s & 63) << 6 | c << 12;
        let (s, c) = style(12, 7000, 8);
        icon3 |= (s & 63) << 14 | c << 20;
        let (s, c) = style(15, 14000, 4);
        icon3 |= (s & 15) << 22 | c << 26 | (s >> 4 & 1) << 29 | (s >> 5 & 1) << 31;
        db::run(self.db, "UPDATE actors SET icon1=?, icon2=?, icon3=? WHERE id=?", [icon1, icon2, icon3, a.id])?;
        Ok(())
    }
}
