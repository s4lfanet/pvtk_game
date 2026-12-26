//! Teman, blokir, melihat pemain lain, dan peringkat.
use crate::{Core, db::{self, Actor}, items, packet::{In, Out}, world};
use anyhow::Result;
use std::collections::HashSet;

pub const FRIEND: i64 = 0;
pub const BLOCKED: i64 = 1;
const MAX_RELATIONS: i64 = 100;
/// ID, judul, kolom kedua, nilai kolom kedua, urutan
const RANKS: [(i64, &str, &str, &str); 4] = [
    (1, "Level", "Level", "a.level"),
    (2, "Kekayaan", "Silver", "a.money"),
    (3, "Petualang", "Quest", "(SELECT COUNT(*) FROM quests q WHERE q.actor_id=a.id AND q.done=1)"),
    (4, "Pet", "Level pet", "COALESCE((SELECT MAX(p.level) FROM pets p WHERE p.actor_id=a.id),0)"),
];
const RANK_GROUPS: [(i64, &str); 5] = [(0, "Semua kelas"), (1, "Swordsman"), (2, "Taoist"), (3, "Warrior"), (4, "Mage")];

impl Core<'_> {
    pub fn relations(self, actor: i64, kind: i64) -> Result<HashSet<i64>> {
        Ok(db::list(self.db, "SELECT other FROM relations WHERE actor_id=? AND kind=?", [actor, kind], |r| r.get(0))?.into_iter().collect())
    }
    /// Apakah `actor` memblokir `other`?
    pub fn blocks(self, actor: i64, other: i64) -> Result<bool> {
        Ok(db::number(self.db, "SELECT COUNT(*) FROM relations WHERE actor_id=? AND other=? AND kind=1", [actor, other])? > 0)
    }
    /// 13529
    pub fn relation_list(self, a: &Actor, p: &mut In, online: impl Fn(i64) -> bool) -> Result<Out> {
        let (kind, size, page) = (p.byte()?, p.byte()?.clamp(1, 20), p.short()?.max(1));
        let mut list = db::list(self.db, "SELECT a.id, a.name, a.level, a.map FROM relations r JOIN actors a ON a.id=r.other WHERE r.actor_id=? AND r.kind=? ORDER BY a.name", [a.id, kind],
            |r| Ok((r.get::<_, i64>(0)?, r.get::<_, String>(1)?, r.get::<_, i64>(2)?, r.get::<_, i64>(3)?)))?;
        list.sort_by_key(|x| !online(x.0)); // yang online di atas
        let mut out = Out::new(13529);
        out.s(list.len() as i64);
        if list.is_empty() {
            return Ok(out);
        }
        let part: Vec<_> = list.iter().skip(((page - 1) * size) as usize).take(size as usize).collect();
        out.b(part.len() as i64);
        if kind == 3 || kind == 4 {
            out.b(0);
        }
        for (id, name, level, map) in part {
            out.i(*id).t(name).b(*level).b(0);
            if kind == 7 {
                out.i(0);
            }
            out.b(online(*id) as i64);
            if online(*id) {
                out.t(world::name(self.data, *map));
            }
            out.b(0).t(""); // tanda, catatan
        }
        Ok(out)
    }
    /// 13530
    pub fn add_relation(self, a: &Actor, p: &mut In) -> Result<Out> {
        let kind = p.byte()?;
        let id = match p.byte()? {
            1 => p.int()?,
            2 => db::number(self.db, "SELECT id FROM actors WHERE name=?", [p.str()?.trim()])?,
            _ => p.str()?.chars().filter(char::is_ascii_digit).collect::<String>().parse().unwrap_or(0),
        };
        let fail = |why: &str| Ok(Out::fail(13530, why));
        if kind != FRIEND && kind != BLOCKED {
            return fail("Fitur ini belum tersedia");
        }
        if id == a.id || Actor::load(self.db, id)?.is_none() {
            return fail("Pemain tidak ditemukan");
        }
        if db::number(self.db, "SELECT COUNT(*) FROM relations WHERE actor_id=? AND kind=?", [a.id, kind])? >= MAX_RELATIONS {
            return fail("Daftar sudah penuh");
        }
        // satu pemain hanya di satu daftar: teman atau diblokir
        db::run(self.db, "INSERT OR REPLACE INTO relations(actor_id, other, kind) VALUES(?,?,?)", [a.id, id, kind])?;
        let mut out = Out::new(13530);
        out.b(0);
        Ok(out)
    }
    /// 13531
    pub fn drop_relation(self, a: &Actor, kind: i64, id: i64) -> Result<Out> {
        db::run(self.db, "DELETE FROM relations WHERE actor_id=? AND other=? AND kind=?", [a.id, id, kind])?;
        let mut out = Out::new(13531);
        out.b(0);
        Ok(out)
    }
    /// 13532: penampilan dan perlengkapan pemain lain; hanya bila online.
    pub fn view_player(self, id: i64, online: bool) -> Result<Out> {
        let mut out = Out::new(13532);
        let Some(a) = Actor::load(self.db, id)?.filter(|_| online) else {
            out.b(0);
            return Ok(out);
        };
        out.b(1).i(a.id).t(&a.name).b(a.level).b(0).b(a.job).i(a.icon[0]).i(a.icon[1]).i(a.icon[2])
            .t("").i(0).i(0).i(0).i(0).t("").t("").b(0) // pasangan, kekuatan, kill, menang, kalah, negara, gelar, VIP
            .b(0); // set
        let worn: Vec<_> = self.stacks(id)?.into_iter().filter(|s| s.slot < items::FIRST_SLOT).collect();
        out.b(worn.len() as i64);
        for s in worn {
            items::write_item(&mut out, self.data, s);
        }
        out.i(0).s(0); // sihiran, ikon pet
        Ok(out)
    }
    /// 13541: jenis peringkat.
    pub fn rank_types(self) -> Out {
        let mut out = Out::new(13541);
        out.b(RANKS.len() as i64);
        for (id, title, ..) in RANKS {
            out.b(id).t(title).b(RANK_GROUPS.len() as i64);
            for (group, name) in RANK_GROUPS {
                out.b(group).t(name);
            }
        }
        out
    }
    /// 13542
    pub fn rank_list(self, p: &mut In) -> Result<Out> {
        let (kind, group, size, page) = (p.byte()?, p.byte()?, p.byte()?.clamp(1, 20), p.short()?.max(1));
        let (_, _, column, value) = RANKS.iter().find(|r| r.0 == kind).unwrap_or(&RANKS[0]);
        let total = db::number(self.db, "SELECT COUNT(*) FROM actors WHERE delete_at=0 AND job>0 AND (?1=0 OR job=?1)", [group])?.min(100);
        let list = db::list(self.db, &format!("SELECT a.id, a.name, {value} AS v FROM actors a WHERE a.delete_at=0 AND a.job>0 AND (?1=0 OR a.job=?1) ORDER BY v DESC, a.level DESC, a.exp DESC, a.id LIMIT ?2 OFFSET ?3"),
            [group, size.min(total - (page - 1) * size).max(0), (page - 1) * size], |r| Ok((r.get::<_, i64>(0)?, r.get::<_, String>(1)?, r.get::<_, i64>(2)?)))?;
        let mut out = Out::new(13542);
        out.s(total).b(2).t("Nama").t(column).b(list.len() as i64);
        for (i, (id, name, v)) in list.iter().enumerate() {
            out.b(0).i(*id).t(name).b(0).s((page - 1) * size + i as i64 + 1).b(2).t(name).t(&v.to_string()).b(0);
        }
        Ok(out)
    }
    /// 13543: peringkat sendiri.
    pub fn my_rank(self, a: &Actor, kind: i64) -> Result<Out> {
        let (_, title, _, value) = RANKS.iter().find(|r| r.0 == kind).unwrap_or(&RANKS[0]);
        let place = db::number(self.db, &format!("SELECT n FROM (SELECT a.id, ROW_NUMBER() OVER (ORDER BY {value} DESC, a.level DESC, a.exp DESC, a.id) AS n FROM actors a WHERE a.delete_at=0 AND a.job>0) WHERE id=?"), [a.id])?;
        let mut out = Out::new(13543);
        out.t(&format!("{title}: kamu peringkat {place}"));
        Ok(out)
    }
}
