//! Quest: tawaran, syarat, buruan, hadiah, dan penunjuk jalan (auto-track).
use crate::{Core, data::Quest, db::{self, Actor}, gear, items, monsters, packet::Out, skills, stats, world};
use anyhow::Result;
use indexmap::IndexMap;
use std::collections::{HashMap, HashSet};

const SIGN_SUBMIT: i64 = 1;
const SIGN_DOING: i64 = 2;
const SIGN_AVAILABLE: i64 = 3;
const SHOW_GUIDE: i64 = 256;
const GUIDE_MISSION: i64 = 8192;

#[derive(Clone, Copy)]
struct Progress { done: bool, kills: [i64; 3] }
type State = IndexMap<i64, Progress>;

/// Tutorial (buatan sendiri): hadiah senjata, lalu wajib memakainya; di Desa wajib belajar 1 skill.
/// Quest 14 tidak memberi senjata bila karakter sudah menerimanya di Desa (quest 2).
const WEAPON_GIFT: [i64; 2] = [2, 14]; // teks asli: perlengkapan diambil lagi dari Donghai
const NEEDS_WEAPON: [i64; 2] = [3, 15];
const NEEDS_SKILL: [i64; 1] = [13];
/// Hanya quest ini yang ditemani NPC (Barat: 10, 22, 25; Timur: 15, 19). Pilihan sendiri berdasar teks asli.
const HELPED_QUESTS: [i64; 5] = [10, 22, 25, 15, 19];
/// Mulai level ini tidak ada lagi pembantu.
const HELP_BELOW_LEVEL: i64 = 10;
/// Quest pertama untuk kedua faksi (di Desa).
const FIRST_QUEST: i64 = 1;
fn open_to(q: &Quest, east: bool) -> bool {
    q.faction != if east { 1 } else { 2 }
}
fn hunted(q: &Quest, kills: [i64; 3]) -> bool {
    q.hunts.iter().zip(kills).all(|(h, k)| k >= h.count)
}
fn ready(state: &State, q: &Quest) -> bool {
    q.prev == 0 || state.get(&q.prev).is_some_and(|s| s.done)
}
fn condition(b: &mut Out, kind: i64, fill: impl FnOnce(&mut Out)) {
    let mut data = Out::default();
    fill(&mut data);
    b.b(kind).b(0).b(data.buf.len() as i64).raw(&data.buf);
}

impl Core<'_> {
    /// Quest faksi lain (data lama) diabaikan.
    fn quest_state(self, a: &Actor) -> Result<State> {
        let rows = db::list(self.db, "SELECT quest_id, done, kills, kills2, kills3 FROM quests WHERE actor_id=? ORDER BY quest_id", [a.id],
            |r| Ok((r.get::<_, i64>(0)?, Progress { done: r.get::<_, i64>(1)? != 0, kills: [r.get(2)?, r.get(3)?, r.get(4)?] })))?;
        Ok(rows.into_iter().filter(|(id, _)| self.data.quest.get(id).is_some_and(|q| open_to(q, a.east()))).collect())
    }
    /// ID semua barang hadiah quest untuk kelas ini.
    fn quest_gifts(self, id: i64, q: &Quest, a: &Actor) -> Result<Vec<i64>> {
        let job = a.job;
        let given = id == 14 && self.quest_state(a)?.get(&2).is_some_and(|s| s.done);
        let weapon = if WEAPON_GIFT.contains(&id) && !given { gear::class_weapon(job) } else { 0 };
        Ok([weapon, q.item].iter().chain(&q.gear).copied().filter(|g| *g != 0 && self.data.goods.contains_key(g) && self.data.equip.get(g).is_none_or(|e| gear::fits(e, job))).collect())
    }
    /// ID NPC => tanda (0 = tanpa tanda), urut menurut daftar NPC.
    fn signs(self, a: &Actor) -> Result<IndexMap<i64, i64>> {
        let state = self.quest_state(a)?;
        let mut signs: IndexMap<i64, i64> = self.data.people().map(|id| (id, 0)).collect();
        let rank = |sign: i64| match sign { SIGN_SUBMIT => 3, SIGN_AVAILABLE => 2, SIGN_DOING => 1, _ => 0 };
        let mut mark = |npc: i64, sign: i64| {
            if let Some(now) = signs.get_mut(&npc).filter(|now| rank(sign) > rank(**now)) {
                *now = sign;
            }
        };
        for (id, q) in &self.data.quest {
            match state.get(id) {
                None if a.level >= q.level && open_to(q, a.east()) && ready(&state, q) => mark(q.giver, SIGN_AVAILABLE),
                Some(s) if !s.done => mark(q.target, if hunted(q, s.kills) && self.lacking(a, *id)?.is_none() { SIGN_SUBMIT } else { SIGN_DOING }),
                _ => {}
            }
        }
        Ok(signs)
    }
    pub fn sign_map(self, a: &Actor) -> Result<HashMap<i64, i64>> {
        Ok(self.signs(a)?.into_iter().collect())
    }
    /// Karakter baru: tutorial klien aktif sampai quest pertama diambil.
    pub fn is_newbie(self, a: &Actor) -> Result<bool> {
        Ok(self.quest_state(a)?.is_empty())
    }
    pub fn write_signs(self, p: &mut Out, a: &Actor) -> Result<()> {
        let signs = self.signs(a)?;
        p.b(signs.len() as i64);
        for (npc, sign) in signs {
            p.b(npc).b(sign);
        }
        Ok(())
    }

    /// Format Mission.fromBytes.
    fn quest_bytes(self, id: i64, q: &Quest, a: &Actor, kills: [i64; 3]) -> Result<Vec<u8>> {
        let (map, x, y) = self.data.npc.get(&q.target).map_or((1, 0, 0), |n| (n.map, n.x, n.y));
        let mut b = Out::default();
        b.s(id).utf(&q.title).b(1).utf(&q.summary).utf(&q.offer).s(SHOW_GUIDE | if id == FIRST_QUEST { GUIDE_MISSION } else { 0 }).s(map).b(q.target).s(map).b(x).b(y)
            .utf(&q.offer).utf(&q.summary).utf(&q.done).i(self.data.high_exp(q.exp, a.level)).s(0).s(q.silver);
        // hadiah tetap, lalu hadiah pilihan (tidak disaring menurut kelas, seperti aslinya)
        for list in [self.quest_gifts(id, q, a)?, q.choices.clone()] {
            b.b(list.len() as i64);
            for id in list {
                let g = &self.data.goods[&id];
                b.s(id).b(1).utf(&g.name).b(g.icon).b(g.grade);
            }
        }
        // syarat terima: quest sebelumnya selesai, level cukup
        b.b((q.prev != 0) as i64 + (q.level > 1) as i64);
        if q.prev != 0 {
            condition(&mut b, 9, |c| { c.s(q.prev).utf(self.data.quest.get(&q.prev).map_or("?", |p| &p.title)); });
        }
        if q.level > 1 {
            condition(&mut b, 1, |c| { c.b(q.level); });
        }
        let weapon = gear::class_weapon(a.job);
        let wear = NEEDS_WEAPON.contains(&id) && self.data.goods.contains_key(&weapon);
        b.b(q.hunts.len() as i64 + wear as i64);
        if wear { // CONDITION_EQUIP_ITEM: diperiksa klien juga
            condition(&mut b, 8, |c| { c.i(weapon).utf(&self.data.goods[&weapon].name); });
        }
        for (h, k) in q.hunts.iter().zip(kills) {
            condition(&mut b, 2, |c| { c.s(h.monster).utf(&h.name).b(h.count).b(k.min(h.count)); });
        }
        Ok(b.buf)
    }
    /// Blok 4 (bit quest selesai) dan blok 8 (quest yang sedang diambil).
    pub fn write_quests(self, p: &mut Out, a: &Actor) -> Result<()> {
        let state = self.quest_state(a)?;
        let mut bits = [0u8; 32]; // ID quest maksimum 255
        for id in state.iter().filter(|(_, s)| s.done).map(|(id, _)| *id as usize) {
            if let Some(byte) = bits.get_mut(id >> 3) {
                *byte |= 1 << (id & 7);
            }
        }
        p.block(&bits);
        let active: Vec<_> = state.iter().filter(|(_, s)| !s.done).collect();
        p.b(active.len() as i64);
        for (id, s) in active {
            p.block(&self.quest_bytes(*id, &self.data.quest[id], a, s.kills)?);
        }
        Ok(())
    }
    /// Monster quest berpembantu yang belum diselesaikan. Tidak menunggu quest diambil, karena klien
    /// hanya memuat kelompok monster saat masuk peta atau bicara dengan NPC.
    pub fn helped_monsters(self, a: &Actor) -> Result<HashSet<i64>> {
        if a.level >= HELP_BELOW_LEVEL {
            return Ok(HashSet::new());
        }
        let state = self.quest_state(a)?;
        Ok(HELPED_QUESTS.iter().filter(|id| !state.get(*id).is_some_and(|s| s.done))
            .filter_map(|id| self.data.quest.get(id)).filter(|q| open_to(q, a.east()))
            .flat_map(|q| q.hunts.iter().map(|h| h.monster)).collect())
    }
    /// Syarat tutorial di luar buruan. @return pesan bila belum terpenuhi
    fn lacking(self, a: &Actor, id: i64) -> Result<Option<&'static str>> {
        if NEEDS_WEAPON.contains(&id) {
            let worn = db::number(self.db, "SELECT COUNT(*) FROM items WHERE actor_id=? AND slot<? AND item_id=?", [a.id, items::FIRST_SLOT, gear::class_weapon(a.job)])?;
            if worn == 0 {
                return Ok(Some("Equip your weapon from the bag first"));
            }
        }
        if NEEDS_SKILL.contains(&id) && db::number(self.db, "SELECT COUNT(*) FROM skills WHERE actor_id=?", [a.id])? == 0 {
            return Ok(Some("Learn a skill from a mentor first"));
        }
        Ok(None)
    }
    /// Balasan 14501: semua quest milik NPC ini; syarat diperiksa klien.
    pub fn quest_offers(self, a: &Actor, npc: i64) -> Result<Out> {
        let mut list: Vec<_> = self.data.quest.iter().filter(|(_, q)| q.giver == npc && open_to(q, a.east())).collect();
        if list.len() > 8 { // NPC dengan banyak quest: kirim yang bisa diambil saja
            let state = self.quest_state(a)?;
            list.retain(|(id, q)| !state.get(*id).is_some_and(|s| s.done) && ready(&state, q) && a.level >= q.level);
        }
        let mut out = Out::new(14501);
        out.b(list.len() as i64);
        for (id, q) in list {
            out.block(&self.quest_bytes(*id, q, a, [0; 3])?);
        }
        // kirim ulang kelompok di peta ini supaya pembantu ikut muncul/hilang tanpa pindah peta
        crate::monsters::write_groups(&mut out, self.data, a.map, &self.helped_monsters(a)?);
        out.b(0); // tanpa monster baru
        Ok(out)
    }
    pub fn accept_quest(self, a: &Actor, npc: i64, id: i64) -> Result<Out> {
        let state = self.quest_state(a)?;
        let able = self.data.quest.get(&id).is_some_and(|q| q.giver == npc && !state.contains_key(&id) && a.level >= q.level && open_to(q, a.east()) && ready(&state, q));
        if !able {
            return Ok(Out::refuse(14502, 1, "You cannot take this quest yet"));
        }
        db::run(self.db, "INSERT INTO quests(actor_id, quest_id) VALUES(?,?)", [a.id, id])?;
        let mut out = Out::new(14502);
        out.b(0);
        self.write_signs(&mut out, a)?;
        out.b(0);
        Ok(out)
    }
    pub fn abandon_quest(self, a: &Actor, id: i64) -> Result<Out> {
        db::run(self.db, "DELETE FROM quests WHERE actor_id=? AND quest_id=? AND done=0", [a.id, id])?;
        let mut out = Out::new(14504);
        out.b(0);
        self.write_signs(&mut out, a)?;
        Ok(out)
    }
    /// `pick` = barang pilihan dari klien (-1 = tidak memilih).
    pub fn submit_quest(self, a: &Actor, npc: i64, id: i64, pick: i64) -> Result<Out> {
        let progress = self.quest_state(a)?.get(&id).copied();
        let (Some(q), Some(_)) = (self.data.quest.get(&id), progress.filter(|s| !s.done && self.data.quest.get(&id).is_some_and(|q| q.target == npc && hunted(q, s.kills)))) else {
            return Ok(Out::refuse(14503, 1, "The quest is not finished"));
        };
        if let Some(why) = self.lacking(a, id)? {
            return Ok(Out::refuse(14503, 1, why));
        }
        let mut gifts = self.quest_gifts(id, q, a)?;
        if !q.choices.is_empty() {
            if !q.choices.contains(&pick) {
                return Ok(Out::refuse(14503, 1, "Choose one reward first"));
            }
            gifts.push(pick);
        }
        if self.free_count(a.id)? < gifts.len() as i64 {
            return Ok(Out::refuse(14503, 1, format!("Bag is full, free {} slots first", gifts.len())));
        }
        let gain = self.data.high_exp(q.exp, a.level);
        let (level, exp, up) = stats::grow(a.level, a.exp + gain, stats::MAX_LEVEL);
        let change = self.db.unchecked_transaction()?;
        for gift in &gifts {
            self.add(a.id, *gift, 1)?;
        }
        db::run(self.db, "UPDATE actors SET level=?, exp=?, money=money+? WHERE id=?", [level, exp, q.silver, a.id])?;
        db::run(self.db, "UPDATE quests SET done=1 WHERE actor_id=? AND quest_id=?", [a.id, id])?;
        change.commit()?;

        let mut out = Out::new(14503);
        out.b(0);
        self.write_signs(&mut out, &Actor { level, ..a.clone() })?;
        out.b(1).s(0).i(0).i(0) // tandai selesai, biaya
            .i(0).i(q.silver).i(gain).b(up);
        write_level_up(&mut out, level, exp, up);
        out.i(0).b(0) // magic exp, magic level
            .b(0).b(0).b(gifts.len() as i64); // pet, barang hilang, barang baru
        for gift in gifts {
            items::write_gift(&mut out, self.data, gift);
        }
        out.b(0).b(0); // kota, hadiah khusus
        Ok(out)
    }

    /// Quest buruan yang sudah terpenuhi tetapi belum diserahkan.
    pub fn ready_hunts(self, a: &Actor) -> Result<Vec<i64>> {
        Ok(self.quest_state(a)?.iter().filter(|(id, s)| !s.done && self.data.quest.get(*id)
            .is_some_and(|q| !q.hunts.is_empty() && q.hunts.iter().zip(s.kills).all(|(h, k)| k >= h.count))).map(|(id, _)| *id).collect())
    }
    /// 10527: jalankan karakter ke NPC penerima tanpa diminta klien. @return None bila tidak ada jalannya
    pub fn walk_to_turn_in(self, a: &Actor, id: i64) -> Result<Option<Out>> {
        Ok(self.path_body(a, 2, id, 0)?.map(|body| {
            let mut out = Out::new(10527);
            out.i(a.map).b(a.gx).b(a.gy).i(0).b(0).raw(&body); // posisi sekarang, tanpa blok data
            out
        }))
    }
    /// Balasan auto-track (10518): langkah lewat portal (bila beda peta) lalu titik akhir.
    /// mode 1 = ke NPC tertentu, 2 = ke tujuan quest.
    pub fn route(self, a: &Actor, mode: i64, arg: i64, npc: i64) -> Result<Out> {
        let Some(body) = self.path_body(a, mode, arg, npc)? else { return Ok(Out::fail(10518, "Destination not found")) };
        let mut out = Out::new(10518);
        out.b(0).raw(&body);
        Ok(out)
    }
    /// Isi Player.fromBytesByAutoMove.
    fn path_body(self, a: &Actor, mode: i64, arg: i64, mut npc: i64) -> Result<Option<Vec<u8>>> {
        let mut goal = None;
        if mode == 2 && let Some(q) = self.data.quest.get(&arg) {
            let state = self.quest_state(a)?.get(&arg).copied();
            npc = if state.is_none() { q.giver } else { q.target };
            if let Some(s) = state.filter(|s| !s.done) {
                // masih berburu?
                goal = q.hunts.iter().zip(s.kills).find(|(h, k)| *k < h.count).and_then(|(h, _)| self.hunting_ground(h.monster, a));
            }
        }
        // Quest yang mewajibkan skill: selagi belum punya, antar dulu ke guru sekelasnya.
        if mode == 2 && goal.is_none() && NEEDS_SKILL.contains(&arg) && self.quest_state(a)?.get(&arg).is_some_and(|s| !s.done)
            && db::number(self.db, "SELECT COUNT(*) FROM skills WHERE actor_id=?", [a.id])? == 0
        {
            goal = self.mentor(a);
        }
        let goal = goal.or_else(|| self.data.npc.get(&npc).filter(|n| n.kind == 0).map(|n| (n.map, n.x, n.y)));
        let Some((hops, (_, x, y))) = goal.and_then(|g| Some((monsters::path(self.data, a.map, g.0, a.east())?, g))) else {
            return Ok(None);
        };
        let mut out = Out::default();
        out.b(hops.len() as i64);
        for h in hops {
            out.b(h.gx).b(h.gy).s(h.map).b(h.x).b(h.y);
        }
        out.b(x).b(y);
        Ok(Some(out.buf))
    }
    /// Guru skill untuk kelas ini: peta sekarang diutamakan.
    fn mentor(self, a: &Actor) -> Option<(i64, i64, i64)> {
        let found: Vec<_> = self.data.npc.iter()
            .filter(|(id, n)| n.kind == 7 && monsters::teaches(**id) == a.job && world::allowed(n.map, a.east()))
            .map(|(_, n)| (n.map, n.x, n.y))
            .collect();
        found.iter().find(|g| g.0 == a.map).or(found.first()).copied()
    }
    /// Tempat berburu: peta sekarang diutamakan, lalu yang bisa didatangi.
    fn hunting_ground(self, monster: i64, a: &Actor) -> Option<(i64, i64, i64)> {
        [a.map].into_iter().chain(world::NAMES.iter().rev().map(|n| n.0)).chain(self.data.open_dungeons().map(|d| d.0))
            .filter(|map| world::allowed(*map, a.east()))
            .find_map(|map| monsters::spawn_of(self.data, map, monster).map(|(x, y)| (map, x, y)))
    }
    /// Catat monster yang dikalahkan untuk quest berburu.
    pub fn killed(self, actor: i64, monster: i64, count: i64) -> Result<()> {
        for (id, q) in &self.data.quest {
            if let Some(i) = q.hunts.iter().position(|h| h.monster == monster).filter(|i| *i < 3) {
                let column = ["kills", "kills2", "kills3"][i];
                db::run(self.db, &format!("UPDATE quests SET {column}={column}+? WHERE actor_id=? AND quest_id=? AND done=0"), [count, actor, *id])?;
            }
        }
        Ok(())
    }
}

/// Blok naik level di balasan battle dan quest; tidak ditulis bila tidak naik.
pub fn write_level_up(out: &mut Out, level: i64, exp: i64, up: i64) {
    if up > 0 {
        out.i(exp).i(stats::exp_max(level)).s(up * skills::SP_PER_LEVEL).b(up * stats::POINTS_PER_LEVEL);
    }
}
