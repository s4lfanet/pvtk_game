//! Guru skill (NPC tipe 7). Nama skill dari kamus APK; ANGKA (daya, MP, biaya, syarat level) buatan sendiri.
use crate::{Core, data::Skill, db::{self, Actor}, packet::Out, pets};
use anyhow::Result;
use indexmap::IndexMap;

const PASSIVE: i64 = 1;
const ACTIVE: i64 = 3;
const MAX_LEVEL: i64 = 10; // teks APK: guru di kota mengajar sampai level 10
const SLOTS: i64 = 40;
pub const SP_PER_LEVEL: i64 = 20; // terlihat di video: naik level = poin skill +20

/// Guru yang ada di desa tiap faksi: skill faksi lain tidak diajarkan di desa pemula.
pub fn taught(shop: i64, east: bool) -> bool {
    shop == pets::SKILL_SHOP || (1..=4).contains(&shop) && (shop <= 2) == east
}
fn sp(level: i64) -> i64 {
    4 + level
}
fn price(level: i64) -> i64 {
    40 * level * level
}
pub fn need(s: &Skill, level: i64) -> i64 {
    s.level + 2 * (level - 1)
}

/// Skill.fromBaseBytes; `kind` dipakai bila skillnya bukan pasif.
pub fn write_row(p: &mut Out, id: i64, level: i64, s: &Skill, kind: i64) {
    p.s(id).b(level).t(&s.name).b(if s.attack.is_some() { kind } else { PASSIVE }).t(&s.info)
        .b(0) // semua senjata
        .b(s.effect).s(s.base + s.step * (level - 1)).b(0).s(0).b(0).s(0);
    if let Some(a) = &s.attack {
        let melee = a.kind == 0 || a.kind == 2;
        p.b(a.kind).b(a.area).b(a.rounds).b(0) // lama (ronde), pukulan tambahan
            .s(a.mp + 2 * (level - 1)).s(0)
            .b(!melee as i64).s(a.anime).s(0) // gaya, efek di sasaran
            .b(melee as i64) // 1 = maju ke depan sasaran
            .b(0).b(0).b(0);
    }
    p.b(0); // bukan dari buku
}
/// Skill.fromShopBytes
fn write_cost(p: &mut Out, id: i64, level: i64, s: &Skill) {
    write_row(p, id, level, s, ACTIVE);
    p.s(sp(level)).s(0).s(0).i(price(level)).b(s.family).b(need(s, level)); // kelas: beda dengan karakter = "(Overstep rank)"
}

impl Core<'_> {
    /// ID => level; skill yang sudah dihapus dari panel tidak dihitung, jadi poinnya kembali.
    fn learned(self, actor: i64) -> Result<IndexMap<i64, i64>> {
        let rows = db::list(self.db, "SELECT skill_id, level FROM skills WHERE actor_id=? ORDER BY skill_id", [actor], |r| Ok((r.get(0)?, r.get(1)?)))?;
        Ok(rows.into_iter().filter(|(id, _)| self.data.skill.contains_key(id)).collect())
    }
    /// Poin skill = 20 tiap naik level, dikurangi yang sudah dipakai.
    pub fn skill_points(self, actor: i64, level: i64) -> Result<i64> {
        let used: i64 = self.learned(actor)?.values().flat_map(|have| 1..=*have).map(sp).sum();
        Ok(((level - 1) * SP_PER_LEVEL - used).max(0))
    }
    /// Blok 32: skill yang dimiliki.
    pub fn write_learned(self, p: &mut Out, actor: i64) -> Result<()> {
        let have = self.learned(actor)?;
        p.s(have.len() as i64);
        for (id, level) in have {
            write_row(p, id, level, &self.data.skill[&id], ACTIVE);
            p.b(0); // tanpa bonus level
        }
        Ok(())
    }
    /// 14001
    pub fn skill_shop(self, a: &Actor, shop: i64) -> Result<Out> {
        let mut out = Out::new(14001);
        out.s(shop);
        if !taught(shop, a.east()) {
            out.b(-1).t("This mentor does not teach your faction");
            return Ok(out);
        }
        let have = self.learned(a.id)?;
        let list: Vec<_> = self.data.skill.iter().filter(|(_, s)| s.family == shop).collect();
        out.b(list.len() as i64).b(SLOTS);
        for (id, s) in list {
            write_cost(&mut out, *id, MAX_LEVEL.min(have.get(id).unwrap_or(&0) + 1), s);
            out.b(MAX_LEVEL);
        }
        Ok(out)
    }
    /// 14003 lupakan skill, 14006 turunkan satu level; poin skill kembali, uangnya tidak.
    pub fn forget_skill(self, a: &Actor, kind: u16, id: i64, owner: i64) -> Result<Out> {
        if owner != 0 {
            return Ok(Out::fail(kind, "Pet skills cannot be forgotten yet"));
        }
        let Some(have) = self.learned(a.id)?.get(&id).copied() else { return Ok(Out::fail(kind, "Skill not found")) };
        let left = if kind == 14006 { have - 1 } else { 0 };
        if left > 0 {
            db::run(self.db, "UPDATE skills SET level=? WHERE actor_id=? AND skill_id=?", [left, a.id, id])?;
        } else {
            db::run(self.db, "DELETE FROM skills WHERE actor_id=? AND skill_id=?", [a.id, id])?;
        }
        let mut out = Out::new(kind);
        out.b(0).i(id).i(self.skill_points(a.id, a.level)?).i(0).i(0).i(a.money).b((left > 0) as i64);
        if left > 0 {
            write_row(&mut out, id, left, &self.data.skill[&id], ACTIVE);
            out.b(0); // tanpa bonus level
        }
        Ok(out)
    }
    /// 14002
    pub fn learn_skill(self, a: &Actor, shop: i64, id: i64, level: i64) -> Result<Out> {
        let fail = |why: String| Ok(Out::fail(14002, why));
        let have = self.learned(a.id)?.get(&id).copied().unwrap_or(0);
        let Some(s) = self.data.skill.get(&id).filter(|s| s.family == shop && taught(shop, a.east()) && level == have + 1 && level <= MAX_LEVEL) else {
            return fail("This skill cannot be learned".into());
        };
        if a.level < need(s, level) {
            return fail(format!("Requires character level {}", need(s, level)));
        }
        let points = self.skill_points(a.id, a.level)? - sp(level);
        if points < 0 {
            return fail(format!("Not enough skill points. Each level gives {SP_PER_LEVEL} points"));
        }
        let money = a.money - price(level);
        if money < 0 {
            return fail("Not enough money".into());
        }
        let change = self.db.unchecked_transaction()?;
        db::run(self.db, "UPDATE actors SET money=? WHERE id=?", [money, a.id])?;
        db::run(self.db, "INSERT OR REPLACE INTO skills(actor_id, skill_id, level) VALUES(?,?,?)", [a.id, id, level])?;
        change.commit()?;
        let mut out = Out::new(14002);
        out.b(0).i(id).i(points).i(0).i(0).i(money);
        if level < MAX_LEVEL {
            out.b(1);
            write_cost(&mut out, id, level + 1, s);
        } else {
            out.b(0);
        }
        out.b(0); // tanpa bonus level
        Ok(out)
    }
}
