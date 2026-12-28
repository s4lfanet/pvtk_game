//! Penerima semua paket game. Satu paket diproses pada satu waktu (Game dikunci oleh net.rs).
use crate::{Config, Core, closed, data::Data, db::{self, Actor}, friends, gear, help, items, mail, monsters, net::Link, packet::{In, Out}, pets, quests, social::Social, sprites, stats, world};
use anyhow::{Result, anyhow};
use rand::Rng;
use rusqlite::Connection;
use std::{collections::HashMap, time::{Instant, SystemTime, UNIX_EPOCH}};

const MAX_ACTORS: i64 = 3;
const DELETE_DELAY_MIN: i64 = 60; // jeda sebelum karakter benar-benar dihapus

/// Keadaan satu koneksi game.
pub struct Conn { pub link: Link, pub ip: String, account: Option<i64>, actor: Option<i64>, battle: Option<Instant>, turn_in: Option<i64> }
impl Conn {
    pub fn new(link: Link, ip: String) -> Self {
        Self { link, ip, account: None, actor: None, battle: None, turn_in: None }
    }
}

pub struct Game {
    pub db: Connection,
    pub data: Data,
    pub config: Config,
    pub social: Social,
    sessions: HashMap<i64, i64>, // sesi => akun
    failed: HashMap<String, (u32, i64)>, // ip => jumlah gagal, waktu gagal pertama
    checked: Instant,
}

pub fn now() -> i64 {
    SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |d| d.as_secs() as i64)
}
/// Sama seperti password_hash PHP, jadi password lama dan baru saling cocok.
pub fn hash(password: &str) -> Result<String> {
    Ok(bcrypt::hash_with_result(password, 10)?.format_for_version(bcrypt::Version::TwoY))
}
pub fn verify(password: &str, hash: &str) -> bool {
    bcrypt::verify(password, hash).unwrap_or(false)
}
pub fn username_ok(user: &str) -> bool {
    (4..=20).contains(&user.chars().count()) && user.chars().all(|c| c.is_alphanumeric() || c == '_')
}
pub fn random_hex(bytes: usize) -> String {
    (0..bytes).map(|_| format!("{:02x}", rand::rng().random::<u8>())).collect()
}
fn trim(s: &str) -> &str {
    s.trim_matches([' ', '\t', '\n', '\r', '\0', '\x0B'])
}

type Reply = Result<Option<Out>>;

impl Game {
    pub fn new(db: Connection, config: Config) -> Result<Self> {
        Ok(Self { data: Data::load(&db)?, db, config, social: Social::default(), sessions: HashMap::new(), failed: HashMap::new(), checked: Instant::now() })
    }
    pub fn core(&self) -> Core<'_> {
        Core { db: &self.db, data: &self.data }
    }
    pub fn reload(&mut self) -> Result<()> {
        self.data = Data::load(&self.db)?;
        Ok(())
    }
    /// Muat ulang bila data diubah program lain (diperiksa paling sering tiap 2 detik).
    fn refresh(&mut self) -> Result<()> {
        if self.checked.elapsed().as_secs() >= 2 {
            self.checked = Instant::now();
            let version = db::one(&self.db, "SELECT v FROM settings WHERE k='version'", [], |r| r.get::<_, String>(0))?.unwrap_or("0".into());
            if version != self.data.setting("version") {
                self.reload()?;
            }
        }
        Ok(())
    }

    pub fn handle(&mut self, p: &mut In, c: &mut Conn) -> Reply {
        self.refresh()?;
        match p.kind {
            5000 => return Ok(Some(self.check_edition())),
            5001 => return self.register(p).map(Some),
            5002 => return self.login(p, c).map(Some),
            5003 => return self.tourist(c).map(Some),
            5007 => return Ok(Some(self.server_list())),
            5008 => return Ok(Some(ok(5008))),
            5009..=5011 => return Ok(Some(Out::fail(p.kind, "Ask the server admin to reset your password"))),
            1 => return self.enter_line(p, c).map(Some),
            3 => { // keluar: 1 ke daftar karakter, 3 menutup game
                let mode = p.byte()?;
                self.social.leave(c.link.id);
                (c.actor, c.battle) = (None, None);
                let mut out = Out::new(3);
                out.b(mode).b(0);
                return Ok(Some(out));
            }
            16001 => return Ok(None), // heartbeat
            10520 => return sprites::reply(p).map(Some),
            10535 => return Ok(Some(ok(10535))), // tidak ada sprite tambahan
            12016 => return self.item_info(p).map(Some),
            10003 | 10004 | 10005 | 10001 | 10002 | 2 => {
                let Some(account) = c.account else { return Ok(None) };
                return match p.kind {
                    10001 => self.actor_list(account, c).map(Some),
                    10002 => self.create_actor(p, account).map(Some),
                    10003 => self.delete_actor(p, account).map(Some),
                    10004 => self.cancel_delete(p, account).map(Some),
                    10005 => self.tourist_actor(p, account).map(Some),
                    _ => self.enter_world(p, account, c).map(Some),
                };
            }
            12502 => return self.battle_end(p, c),
            _ => {}
        }
        const IN_WORLD: [u16; 48] = [11109, 11004, 10503, 12501, 12001, 14501, 14502, 14503, 14504, 10506, 10518, 11003, 14001, 14002, 15502, 15511, 12022, 14004, 14005, 12003, 12004, 12005,
            12006, 10504, 10505, 13509, 11006, 11007, 11008, 11009, 11011, 11012, 11013, 11031, 11034, 13529, 13530, 13531, 13532, 15512, 13541, 13542, 13543, 12017,
            12018, 14003, 14006, 16005];
        if !IN_WORLD.contains(&p.kind) {
            println!("  [belum diimplementasi] opcode {}", p.kind);
            return Ok(closed::reply(p.kind));
        }
        let Some(actor) = c.actor else { return Ok(None) };
        let a = Actor::load(&self.db, actor)?.ok_or_else(|| anyhow!("karakter {actor} hilang"))?;
        let reply = match p.kind {
            10503 => self.world_data(p, &a, c),
            11109 => self.core().claim_online(&a).map(Some),
            12501 => {
                c.battle = Some(Instant::now());
                Ok(None)
            }
            // dikirim klien begitu keluar dari battle: saat yang tepat untuk CP dan jalan otomatis
            11004 => {
                if let Some(walk) = c.turn_in.take().map(|id| self.core().walk_to_turn_in(&a, id)).transpose()?.flatten() {
                    c.link.send(&walk);
                }
                self.combat_packet(a.id).map(Some)
            }
            12001 => self.bag(p, &a, c),
            14501 => self.core().quest_offers(&a, p.short()?).map(Some),
            14502 => {
                let (npc, id) = (p.short()?, p.short()?);
                self.accept_quest(&a, c, npc, id)
            }
            14503 => {
                let (npc, id) = (p.short()?, p.short()?);
                self.core().submit_quest(&a, npc, id, p.int().unwrap_or(-1)).map(Some)
            }
            14504 => self.core().abandon_quest(&a, p.short()?).map(Some),
            10506 => self.jump_map(p, &a, c),
            10518 => {
                let (mode, arg) = (p.byte()?, p.short()?); // mode 1: peta, mode 2: ID quest
                let npc = if mode == 1 { p.byte()? } else { 0 };
                self.core().route(&a, mode, arg, npc).map(Some)
            }
            11003 => self.share_points(p, a).map(Some),
            14001 | 14002 => {
                let (shop, core) = (p.short()?, self.core());
                match (p.kind, shop == pets::SKILL_SHOP) {
                    (14001, true) => core.pet_skill_shop(&a),
                    (14001, false) => core.skill_shop(&a, shop),
                    (_, true) => core.learn_pet_skill(&a, p.int()?, p.byte()?),
                    (_, false) => core.learn_skill(&a, shop, p.int()?, p.byte()?),
                }.map(Some)
            }
            15502 | 15511 | 12022 | 14004 | 14005 => self.pet(p, &a, c).map(Some),
            12003 => {
                self.core().tidy(a.id)?;
                let mut out = ok(12003);
                out.i(a.map).b(a.gx).b(a.gy).i(16);
                self.core().write_bag(&mut out, a.id)?;
                Ok(Some(out))
            }
            12004 => {
                let shop = p.short()?;
                if !(items::GENERAL_SHOP..=items::PET_SHOP).contains(&shop) {
                    return Ok(Some(Out::refuse(12004, 1, "Shop not available yet")));
                }
                let mut out = Out::new(12004);
                items::write_shop(&mut out, &self.data, shop, a.job);
                Ok(Some(out))
            }
            12005 => self.buy(p, &a).map(Some),
            12006 => self.sell(p, &a).map(Some),
            10504 => {
                let (x, y) = (p.byte()?, p.byte()?);
                if world::can_walk(&self.data, a.map, x, y) {
                    db::run(&self.db, "UPDATE actors SET gx=?, gy=? WHERE id=?", [x, y, a.id])?;
                    self.social.moved(c.link.id, x, y);
                }
                Ok(None)
            }
            10505 => Ok(self.social.positions(c.link.id)),
            11006 => Ok(Some(ok(11006))), // pengaturan disimpan di HP
            11007 => self.core().mail_list(&a, p).map(Some),
            11008 => self.core().mail_detail(&a, p.long()?).map(Some),
            11009 => self.post(self.core().send_mail(&a, p)?),
            11011 => self.post(self.core().claim_mail(&a, p.long()?)?),
            11012 => self.post(self.core().return_mail(&a, p.long()?)?),
            11013 => self.core().delete_mail(&a, p.long()?).map(Some),
            11031 => self.core().mail_counts(&a).map(Some),
            11034 => self.core().mail_item(&a, p.long()?, p.byte()?).map(Some),
            13529 => self.core().relation_list(&a, p, |id| self.social.link(id).is_some()).map(Some),
            13530 => {
                let out = self.core().add_relation(&a, p)?;
                self.social.set_blocked(a.id, self.core().relations(a.id, friends::BLOCKED)?);
                Ok(Some(out))
            }
            13531 => {
                let out = self.core().drop_relation(&a, p.byte()?, p.int()?)?;
                self.social.set_blocked(a.id, self.core().relations(a.id, friends::BLOCKED)?);
                Ok(Some(out))
            }
            13532 => {
                let id = p.int()?;
                self.core().view_player(id, self.social.link(id).is_some()).map(Some)
            }
            15512 => self.view_pet(p, &a).map(Some),
            13541 => Ok(Some(self.core().rank_types())),
            13542 => self.core().rank_list(p).map(Some),
            13543 => self.core().my_rank(&a, p.byte()?).map(Some),
            12017 => self.core().store_list(a.id).map(Some),
            12018 => {
                let put = p.byte()? == 1;
                let done = self.core().store_move(a.id, put, p.short()?)?;
                Ok(Some(if done { ok(12018) } else { Out::fail(12018, if put { "Warehouse is full or item is missing" } else { "Bag is full or item is missing" }) }))
            }
            14003 | 14006 => self.core().forget_skill(&a, p.kind, p.int()?, p.byte()?).map(Some),
            16005 => Ok(Some(help::page())),
            _ => {
                let (channel, text, _) = (p.byte()?, p.str()?, p.byte()?);
                let target = if channel == 5 { p.int()? } else { 0 };
                self.social.chat(c.link.id, channel, trim(&text), target);
                Ok(None)
            }
        }?;
        // perlengkapan atau poin atribut berubah: CP di layar ikut diperbarui
        if matches!(p.kind, 11003 | 12001 | 14503) {
            c.link.send(&self.combat_packet(actor)?);
        }
        Ok(reply)
    }

    // --- dunia ---

    fn enter_world(&mut self, p: &mut In, account: i64, c: &mut Conn) -> Result<Out> {
        let id = p.int()?;
        let mine = db::number(&self.db, "SELECT COUNT(*) FROM actors WHERE id=? AND account_id=? AND delete_at=0", [id, account])? > 0;
        let Some(a) = Actor::load(&self.db, id)?.filter(|_| mine) else { return Ok(Out::refuse(2, 1, "Character not found")) };
        c.actor = Some(id);
        // peta milik faksi lain, atau posisi lama kini tertutup
        if world::allowed(a.map, a.east()) && !world::can_walk(&self.data, a.map, a.gx, a.gy) && world::NAMES.iter().any(|n| n.0 == a.map) {
            // bentuk peta bisa berubah setelah update: pindah ke titik masuk peta yang sama
            let (x, y) = world::entry(&self.data, a.map);
            db::run(&self.db, "UPDATE actors SET gx=?, gy=? WHERE id=?", [x, y, id])?;
        } else if !world::allowed(a.map, a.east()) || !world::can_walk(&self.data, a.map, a.gx, a.gy) {
            db::run(&self.db, "UPDATE actors SET map=?, gx=?, gy=? WHERE id=?", [world::VILLAGE, world::START.0, world::START.1, id])?;
        }
        self.core().split_stacks(id)?;
        self.core().starter(&a)?;
        let a = Actor::load(&self.db, id)?.ok_or_else(|| anyhow!("karakter {id} hilang"))?;
        // hasil, loginSetting, lalu 5 tarif (tipe uang + nilai) yang tidak dipakai dulu
        let mut out = ok(2);
        out.i(0).b(0).i(0).b(0).i(0).i(0).b(0).i(0).b(0).s(0).b(0).i(0);
        // blok detail pemain(2), quest(4 dan 8), barang(16), skill(32), peta(256)
        out.i(a.map).b(a.gx).b(a.gy).i(2 | 4 | 8 | 16 | 32 | 256);
        self.write_player(&mut out, &a)?;
        self.core().write_quests(&mut out, &a)?;
        self.core().write_bag(&mut out, id)?;
        self.core().write_learned(&mut out, id)?;
        world::write(&mut out, &self.data, a.map);
        c.link.send(&self.core().enter_online(id)?);
        Ok(out)
    }

    /// Player.fromBytes + pet; HP/MP selalu penuh.
    fn write_player(&self, out: &mut Out, a: &Actor) -> Result<()> {
        let gear = self.core().bonus(a.id)?;
        out.i(a.id).t(&a.name).t("").t("").b(a.sex).b(a.race).b(a.job).b(a.level).b(0).i(0).i(0) // level2, exp2, expMax2
            .i(a.icon[0]).i(a.icon[1]).i(a.icon[2])
            .i(0).i(0).b(0) // setting, status, mode
            .i(-1) // tanpa negara
            .i(a.exp).i(stats::exp_max(a.level)).i(stats::hp_max(a, &gear)).i(stats::mp_max(a, &gear))
            .s(stats::points(a)).i(self.core().skill_points(a.id, a.level)?);
        for value in stats::attributes(a) {
            out.s(value);
        }
        out.i(0).i(0).i(a.money).b(20).b(items::STORE_SIZE); // uang x3, slot tas, gudang
        for _ in 0..5 {
            out.i(0); // honor, city, kill, pk menang/kalah
        }
        out.b(0).i(-1).t("").t(""); // master, pasangan, helpCountry, lovePlayer
        out.i(0).i(0).i(0).i(self.combat_power(a)?); // integral, poin arena x2, CP
        for _ in 0..6 {
            out.i(0); // ignore_*
        }
        out.b(0).b(0).b(0) // vip
            .b(0).s(0) // auto skill
            .b(0) // item set
            .b(0).s(0).b(0).s(0).b(0).s(0) // power, gelar
            .b(0).i(0); // negara, enchant
        pets::write_optional(out, &self.data, self.core().pet(a.id, pets::ACTIVE)?.as_ref());
        out.b(0).b(0); // mercenary, notifikasi surat (dikirim terpisah)
        Ok(())
    }

    /// CP (rumus buatan sendiri): HP, MP, atribut termasuk perlengkapan, dan level.
    fn combat_power(&self, a: &Actor) -> Result<i64> {
        let gear = self.core().bonus(a.id)?;
        let attributes: i64 = stats::attributes(a).iter().sum::<i64>() + [1, 3, 5, 7, 9].iter().map(|k| gear.get(*k)).sum::<i64>();
        Ok((stats::hp_max(a, &gear) + stats::mp_max(a, &gear)) / 10 + attributes * 2 + a.level * 10)
    }
    /// 12049: CP lalu enam nilai "abaikan pertahanan" (tidak dipakai).
    fn combat_packet(&self, actor: i64) -> Result<Out> {
        let a = Actor::load(&self.db, actor)?.ok_or_else(|| anyhow!("karakter {actor} hilang"))?;
        let mut out = Out::new(12049);
        out.i(self.combat_power(&a)?);
        for _ in 0..6 {
            out.i(0);
        }
        Ok(out)
    }

    /// Blok 1024 NPC, 2048 grup monster, 4096 monster.
    fn map_blocks(&self, out: &mut Out, a: &Actor, flag: i64) -> Result<()> {
        if flag & 1024 != 0 {
            monsters::write_npcs(out, &self.data, a.map, &self.core().sign_map(a)?, self.core().is_newbie(a)?, a.east());
        }
        if flag & 2048 != 0 {
            monsters::write_groups(out, &self.data, a.map, &self.core().helped_monsters(a)?);
        }
        if flag & 4096 != 0 {
            monsters::write_types(out, &self.data, a.map);
        }
        Ok(())
    }
    /// Awal paket 10503: hasil, peta, posisi, flag blok.
    fn block(a: &Actor, flag: i64) -> Out {
        let mut out = ok(10503);
        out.i(a.map).b(a.gx).b(a.gy).i(flag);
        out
    }
    fn join(&mut self, a: &Actor, c: &Conn) -> Result<()> {
        let pet = self.core().pet_brief(a.id)?;
        self.social.join(&c.link, a.clone(), pet);
        self.social.set_blocked(a.id, self.core().relations(a.id, friends::BLOCKED)?);
        Ok(())
    }
    fn world_data(&mut self, p: &mut In, a: &Actor, c: &Conn) -> Reply {
        p.short()?; // mapID klien
        p.byte()?; // cek battle
        let flag = p.int()? & (1024 | 2048 | 4096); // NPC, grup monster, monster
        let mut out = Self::block(a, flag);
        self.map_blocks(&mut out, a, flag)?;
        c.link.send(&out); // data dunia dulu, baru pemain lain
        self.join(a, c)?;
        self.core().unread_mail(a.id)
    }
    /// Kabari penerima surat bila ia sedang online.
    fn post(&self, (reply, news): mail::Sent) -> Reply {
        if let Some((to, notice)) = news {
            self.notify(to, &notice);
        }
        Ok(Some(reply))
    }
    pub fn notify(&self, actor: i64, out: &Out) {
        if let Some(link) = self.social.link(actor) {
            link.send(out);
        }
    }
    /// Terima quest (14502). Bila penerimanya di peta lain, karakter langsung dijalankan ke sana.
    fn accept_quest(&mut self, a: &Actor, c: &mut Conn, npc: i64, id: i64) -> Reply {
        let away = self.data.quest.get(&id).is_some_and(|q| q.hunts.is_empty() && self.data.npc.get(&q.target).is_some_and(|n| n.map != a.map));
        let reply = self.core().accept_quest(a, npc, id)?;
        // hanya bila quest benar-benar tercatat; jalan dikirim sesudah balasan
        let taken = db::number(&self.db, "SELECT COUNT(*) FROM quests WHERE actor_id=? AND quest_id=? AND done=0", [a.id, id])? > 0;
        if away && taken && let Some(walk) = self.core().walk_to_turn_in(a, id)? {
            c.link.send(&reply);
            c.link.send(&walk);
            return Ok(None);
        }
        Ok(Some(reply))
    }
    /// Pindah peta lewat portal (10506). Posisi tiba ditentukan server.
    fn jump_map(&mut self, p: &mut In, a: &Actor, c: &Conn) -> Reply {
        let to = p.short()?;
        let Some(hop) = monsters::portal(&self.data, a.map, to, a.east()) else { return Ok(Some(Out::fail(10506, "You cannot go there"))) };
        if let Some(why) = self.dungeon_closed(a, hop.map)? {
            return Ok(Some(Out::fail(10506, why)));
        }
        self.social.leave(c.link.id);
        db::run(&self.db, "UPDATE actors SET map=?, gx=?, gy=? WHERE id=?", [hop.map, hop.x, hop.y, a.id])?;
        let a = Actor { map: hop.map, gx: hop.x, gy: hop.y, ..a.clone() };
        // pemain(64, kosong), peta(256), NPC, grup, monster
        let mut out = ok(10506);
        out.i(hop.map).b(hop.x).b(hop.y).i(64 | 256 | 1024 | 2048 | 4096).s(0).s(0);
        world::write(&mut out, &self.data, hop.map);
        self.map_blocks(&mut out, &a, 1024 | 2048 | 4096)?;
        c.link.send(&out);
        self.join(&a, c)?;
        Ok(None)
    }
    /// Periksa level dan jatah harian; bila boleh, masuknya langsung dicatat.
    fn dungeon_closed(&self, a: &Actor, map: i64) -> Result<Option<String>> {
        let Some(d) = self.data.open_dungeon(map) else { return Ok(None) };
        if a.level < d.level {
            return Ok(Some(format!("This dungeon requires level {}", d.level)));
        }
        const TODAY: &str = "date('now','+7 hours')"; // pergantian hari waktu Jakarta
        let runs = db::number(&self.db, &format!("SELECT runs FROM dungeon_runs WHERE actor_id=? AND map=? AND day={TODAY}"), [a.id, map])?;
        if d.limit > 0 && runs >= d.limit {
            return Ok(Some(format!("No entries left today (limit {})", d.limit)));
        }
        db::run(&self.db, &format!("INSERT OR REPLACE INTO dungeon_runs(actor_id, map, day, runs) VALUES(?,?,{TODAY},?)"), [a.id, map, runs + 1])?;
        Ok(None)
    }

    // --- pertarungan ---

    /// Pertarungan dihitung di klien; server hanya memeriksa hal dasar (ada awal battle, durasi wajar, grup dikenal) lalu memberi hadiah.
    fn battle_end(&mut self, p: &mut In, c: &mut Conn) -> Reply {
        let (Some(actor), Some(started)) = (c.actor, c.battle.take()) else { return Ok(Some(Out::fail(12502, "Invalid battle"))) };
        p.int()?; // HP awal
        p.int()?; // MP awal
        let hp = p.int()?;
        p.int()?; // MP akhir
        p.short()?; // seed
        let group = p.short()?;
        self.use_in_battle(p, actor)?;
        let found = self.data.group.get(&group).and_then(|g| Some((g, self.data.monster.get(&g.monster)?)));
        let Some((g, m)) = found.filter(|_| started.elapsed().as_secs_f64() >= 1.0) else { return Ok(Some(Out::fail(12502, "Battle rejected"))) };
        let a = Actor::load(&self.db, actor)?.ok_or_else(|| anyhow!("karakter {actor} hilang"))?;
        // buff, mercenary, pindah peta, buff negara
        let tail = |o: &mut Out| { o.b(1).b(0).b(0).b(1); };
        if hp <= 0 { // kalah: tanpa hadiah, HP dipulihkan
            let mut lost = ok(12502);
            tail(&mut lost);
            c.link.send(&lost);
            let mut restore = Self::block(&a, 2 | 16);
            self.write_player(&mut restore, &a)?;
            self.core().write_bag(&mut restore, actor)?;
            return Ok(Some(restore));
        }
        let bonus = self.data.open_dungeon(a.map).map_or(0, |d| d.bonus);
        let gain = self.data.high_exp(self.data.percent("exp", m.exp * g.count) * (100 + bonus) / 100, a.level);
        let money = self.data.percent("silver", m.silver * g.count);
        let (level, exp, up) = stats::grow(a.level, a.exp + gain, stats::MAX_LEVEL);
        let core = self.core();
        let change = self.db.unchecked_transaction()?;
        db::run(&self.db, "UPDATE actors SET level=?, exp=?, money=money+? WHERE id=?", [level, exp, money, actor])?;
        let waiting = core.ready_hunts(&a)?;
        core.killed(actor, g.monster, g.count)?;
        c.turn_in = core.ready_hunts(&a)?.into_iter().find(|id| !waiting.contains(id)); // baru saja terpenuhi

        let mut out = Out::new(12502);
        out.b(2).i(money).i(gain).b(up);
        quests::write_level_up(&mut out, level, exp, up);
        out.i(0).b(0) // magic exp, magic level
            .b(0); // tas penuh
        core.reward_pet(&mut out, actor, gain, level)?;
        out.b(1).s(g.monster).b(g.count) // monster terbunuh
            .b(0); // escort
        let drop = self.drop(m, g.count, &a)?;
        out.b(drop.is_some() as i64);
        if let Some(id) = drop {
            items::write_gift(&mut out, &self.data, id);
        }
        core.write_signs(&mut out, &Actor { level, ..a })?; // status misi NPC
        tail(&mut out);
        change.commit()?;
        Ok(Some(out))
    }
    /// Undi barang jatuhan; langsung masuk tas.
    fn drop(&self, m: &crate::data::Monster, count: i64, a: &Actor) -> Result<Option<i64>> {
        if !(0..count).any(|_| rand::rng().random_range(1..=100) <= m.chance) {
            return Ok(None);
        }
        let item = if m.drop == -1 { gear::random(&self.data, a.job, m.level) } else { Some(m.drop).filter(|i| *i > 0) };
        Ok(match item {
            Some(id) if self.core().add(a.id, id, 1)? => Some(id),
            _ => None,
        })
    }
    /// Ramuan yang dipakai saat battle ikut dikurangi dari tas (aksi 3 = pakai barang). Laporan terpotong: abaikan sisanya.
    fn use_in_battle(&self, p: &mut In, actor: i64) -> Result<()> {
        let mut plans = || -> Result<Vec<Vec<i64>>> {
            let mut out = Vec::new();
            let count = if p.byte()? != 0 { 2 } else { 1 } * p.byte()?;
            for _ in 0..count {
                let len = p.byte()? << 16 | p.short()?;
                match (0..len).map(|_| p.byte()).collect::<Result<Vec<_>>>() {
                    Ok(plan) => out.push(plan),
                    Err(_) => break,
                }
            }
            Ok(out)
        };
        for plan in plans().unwrap_or_default() {
            if let [3, _, slot, ..] = plan[..] {
                self.core().remove(actor, slot, 1)?;
            }
        }
        Ok(())
    }

    // --- tas, toko, pet ---

    /// 15512: pet milik pemain lain; jenis 4 = pet aktif, 1 dan 5 = pet di slot tertentu.
    fn view_pet(&self, p: &mut In, a: &Actor) -> Result<Out> {
        let kind = p.byte()?;
        let pet = match kind {
            4 => self.core().pet(p.int()?, pets::ACTIVE)?,
            1 | 5 => {
                let (id, slot) = (p.int()?, p.short()?);
                self.core().pet(id, slot)?.filter(|_| id == a.id || slot == pets::ACTIVE)
            }
            _ => None,
        };
        let Some(pet) = pet else { return Ok(Out::fail(15512, "Pet not found")) };
        let mut out = ok(15512);
        pet.write_detail(&mut out, &self.data);
        Ok(out)
    }

    /// Operasi tas: 1 pasang, 2 lepas, 3 pakai, 4 buang, 8 pakai banyak. wait 0 = klien tidak menunggu balasan.
    fn bag(&mut self, p: &mut In, a: &Actor, c: &Conn) -> Reply {
        let (wait, action, slot) = (p.byte()?, p.byte()?, p.short()?);
        let core = self.core();
        if core.pet(a.id, slot)?.is_some() {
            return self.pet_bag(wait, action, slot, a, c).map(Some);
        }
        let row = core.stack(a.id, slot)?;
        let mut done = false;
        if let Some(row) = row {
            let item = self.data.item.get(&row.id);
            if let Some(egg) = item.filter(|i| action == 3 && i.power == items::PET_EGG) {
                core.remove(a.id, slot, 1)?; // telur habis lebih dulu, jadi selalu ada tempat
                let free = core.free_slot(a.id)?.ok_or_else(|| anyhow!("tas penuh"))?;
                let pet = core.create_pet(a.id, free, egg.value)?;
                let mut out = Out::new(12001);
                out.b(wait).b(0) // tidak ada barang lain yang hilang
                    .b(1).b(1).b(1).b(0); // 1 barang baru, baru, jumlah, slot (diabaikan klien)
                pet.write_item(&mut out, &self.data);
                return Ok(Some(out));
            }
            if let Some(chest) = item.filter(|i| action == 3 && i.power == items::CHEST && slot >= items::FIRST_SLOT) {
                // semua isi harus muat, dihitung sebelum petinya dipakai
                if core.free_count(a.id)? < chest.contents.len() as i64 {
                    return Ok(Some(Out::fail(12001, "Your bag is full")));
                }
                core.remove(a.id, slot, 1)?;
                let mut out = Out::new(12001);
                out.b(wait).b(0).b(chest.contents.len() as i64); // peti dibuang klien sendiri
                for &(id, count) in &chest.contents {
                    if !core.add(a.id, id, count)? {
                        return Err(anyhow!("isi peti tidak muat"));
                    }
                    out.b(1).b(count).b(0);
                    items::write_item(&mut out, &self.data, items::Stack { slot: 0, id, count });
                }
                return Ok(Some(out));
            }
            if let Some(item) = item && (action == 3 || action == 8) && (item.power == items::EXP_TICKET || [items::POTENTIAL_STONE, items::PURIFY_STONE].contains(&row.id)) {
                return self.pet_item(p, wait, action, row, item.value, a).map(Some);
            }
            if self.data.equip.contains_key(&row.id) && action != 4 {
                let place = if action == 1 { p.byte()? } else { 255 };
                done = match action {
                    1 => core.equip(a, slot, place)?,
                    2 => core.unequip(a, slot)?,
                    _ => false,
                };
                if done {
                    let new = Actor::load(&self.db, a.id)?.ok_or_else(|| anyhow!("karakter hilang"))?;
                    self.social.dressed(c.link.id, new);
                }
            } else if slot < items::FIRST_SLOT {
                // yang sedang dipakai tidak bisa dibuang
            } else if action == 4 || action == 3 {
                done = core.remove(a.id, slot, if action == 4 { row.count } else { 1 })?;
            } else if action == 8 {
                p.byte()?; // flag upgrade
                done = core.remove(a.id, slot, p.int()?)?;
            }
        }
        if wait == 0 {
            return Ok(None);
        }
        Ok(Some(if done {
            let mut out = Out::new(12001);
            out.b(wait);
            out
        } else {
            Out::fail(12001, "This item cannot be used")
        }))
    }
    /// 12016: rincian barang, misalnya hadiah quest yang diketuk.
    fn item_info(&self, p: &mut In) -> Result<Out> {
        let id = p.int()?;
        if !self.data.goods.contains_key(&id) {
            return Ok(Out::fail(12016, "Unknown item"));
        }
        let mut out = ok(12016);
        items::write_attributes(&mut out, &self.data, id);
        out.b(0); // tanpa set
        Ok(out)
    }
    /// Tiket EXP, Batu Potensi, dan Batu Pemurni; setelah slot, klien mengirim slot pet yang dituju.
    fn pet_item(&self, p: &mut In, wait: i64, action: i64, row: items::Stack, value: i64, a: &Actor) -> Result<Out> {
        let core = self.core();
        let pet = core.pet(a.id, p.short()?)?;
        p.byte()?; // flag upgrade
        let count = if action == 8 { p.int()? } else { 1 };
        let Some(pet) = pet.filter(|_| (1..=row.count).contains(&count)) else { return Ok(Out::fail(12001, "Choose a pet first")) };
        let mut out = Out::new(12001);
        out.b(wait);
        let change = self.db.unchecked_transaction()?;
        let used = match row.id {
            items::PURIFY_STONE => {
                core.purify_pet(&mut out, &pet)?;
                1
            }
            items::POTENTIAL_STONE if core.awaken_pet(&mut out, &pet)? => 1,
            items::POTENTIAL_STONE => 0,
            _ if core.feed_pet(&mut out, &pet, value * count, a.level)? => count,
            _ => 0,
        };
        if used == 0 {
            return Ok(Out::fail(12001, "Your pet is already at your level"));
        }
        core.remove(a.id, row.slot, used)?;
        change.commit()?;
        Ok(out)
    }
    /// Pet di dalam tas atau yang sedang aktif: pasang, istirahatkan, lepas.
    fn pet_bag(&mut self, wait: i64, action: i64, slot: i64, a: &Actor, c: &Conn) -> Result<Out> {
        let core = self.core();
        let mut out = Out::new(12001);
        out.b(wait);
        let free = core.free_slot(a.id)?;
        let done = match (action, free) {
            (1, _) => {
                let done = core.equip_pet(a.id, slot)?;
                if done {
                    pets::write_optional(&mut out, &self.data, core.pet(a.id, pets::ACTIVE)?.as_ref());
                }
                done
            }
            (2, Some(free)) if slot == pets::ACTIVE => {
                core.rest_pet(a.id, free)?;
                out.s(free);
                true
            }
            (4, _) => core.release_pet(a.id, slot)?,
            _ => false,
        };
        if !done {
            return Ok(Out::fail(12001, "Cannot process the pet, check your bag"));
        }
        let brief = core.pet_brief(a.id)?;
        self.social.pet_changed(c.link.id, brief);
        Ok(out)
    }
    /// 15502 lihat pet di tas, 15511 ganti nama (gratis), 12022 setuju bakat baru, 14004/14005 skill otomatis.
    fn pet(&mut self, p: &mut In, a: &Actor, c: &Conn) -> Result<Out> {
        let core = self.core();
        match p.kind {
            12022 => {
                let (number, agree) = (p.byte()?, p.byte()? != 0);
                Ok(if agree && core.confirm_talent(a.id, number)? { ok(12022) } else { Out::fail(12022, "No talent is waiting") })
            }
            14004 | 14005 => {
                let done = p.byte()? != 1 || core.auto_skill(a.id, p.int()?, p.kind == 14004)?;
                Ok(if done { ok(p.kind) } else { Out::fail(p.kind, "Pet skill not found") })
            }
            15502 => {
                let Some(pet) = core.pet(a.id, p.short()?)? else { return Ok(Out::fail(15502, "Pet not found")) };
                let mut out = ok(15502);
                pet.write_detail(&mut out, &self.data);
                Ok(out)
            }
            _ => {
                let slot = p.short()?;
                if !core.rename_pet(a.id, slot, trim(&p.str()?))? {
                    return Ok(Out::fail(15511, "Pet name must be 1-12 characters"));
                }
                if slot == pets::ACTIVE {
                    let brief = core.pet_brief(a.id)?;
                    self.social.pet_changed(c.link.id, brief);
                }
                let mut out = ok(15511);
                out.i(0).i(0).i(a.money);
                Ok(out)
            }
        }
    }
    fn buy(&self, p: &mut In, a: &Actor) -> Result<Out> {
        let fail = |why: String| Ok(Out::fail(12005, why));
        let (shop, id, count) = (p.short()?, p.int()?, p.byte()?);
        let Some(good) = self.data.goods.get(&id).filter(|g| shop >= 1 && g.shop == shop && (1..=99).contains(&count)) else { return fail("Invalid purchase".into()) };
        if count > good.stack {
            return fail(format!("You can buy at most {} at once", good.stack));
        }
        let left = a.money - good.price * count;
        if left < 0 {
            return fail("Not enough silver".into());
        }
        let change = self.db.unchecked_transaction()?;
        if !self.core().add(a.id, id, count)? {
            return fail("Bag is full".into());
        }
        db::run(&self.db, "UPDATE actors SET money=? WHERE id=?", [left, a.id])?;
        change.commit()?;
        let mut out = ok(12005);
        out.i(id).s(0).b(count).i(0).i(0).i(left).s(0).s(0);
        Ok(out)
    }
    fn sell(&self, p: &mut In, a: &Actor) -> Result<Out> {
        p.short()?;
        let (id, slot, count) = (p.int()?, p.short()?, p.byte()?);
        let price = self.data.goods.get(&id).map_or(0, |g| g.price);
        let mine = slot >= items::FIRST_SLOT && price > 0 && self.core().stack(a.id, slot)?.is_some_and(|s| s.id == id);
        if !mine || !self.core().remove(a.id, slot, count)? {
            return Ok(Out::fail(12006, "This item cannot be sold"));
        }
        let money = a.money + price / 4 * count;
        db::run(&self.db, "UPDATE actors SET money=? WHERE id=?", [money, a.id])?;
        let mut out = ok(12006);
        out.i(money);
        Ok(out)
    }
    /// 11003: bagikan poin atribut; nilai negatif menarik kembali poin yang sudah dibagikan (gratis).
    fn share_points(&self, p: &mut In, mut a: Actor) -> Result<Out> {
        let mut free = stats::points(&a);
        for _ in 0..p.byte()? {
            let (id, change) = (p.short()?, p.int()?);
            let Some(added) = usize::try_from(id - 6).ok().and_then(|i| a.added.get_mut(i)).filter(|_| change.abs() <= 1000) else {
                return Ok(Out::fail(11003, "Unknown attribute"));
            };
            *added += change;
            free -= change;
        }
        if a.added.iter().any(|v| *v < 0) {
            return Ok(Out::fail(11003, "Base attributes cannot be reduced"));
        }
        if free < 0 {
            return Ok(Out::fail(11003, "Not enough attribute points"));
        }
        let [str, con, agi, int, wis] = a.added;
        db::run(&self.db, "UPDATE actors SET add_str=?, add_con=?, add_agi=?, add_int=?, add_wis=? WHERE id=?", [str, con, agi, int, wis, a.id])?;
        let gear = self.core().bonus(a.id)?;
        let mut out = ok(11003);
        out.s(free).i(stats::hp_max(&a, &gear)).i(stats::mp_max(&a, &gear));
        for value in stats::attributes(&a) {
            out.s(value);
        }
        out.i(0).i(0).i(a.money).i(0); // uang x3, kekuatan tempur
        Ok(out)
    }

    // --- akun dan karakter ---

    fn register_open(&self) -> bool {
        match self.data.setting("register") {
            "" => self.config.open_register,
            s => s == "1",
        }
    }
    fn check_edition(&self) -> Out {
        let mut out = ok(5000);
        out.b(0); // isPass, flag
        let notice = Some(self.data.setting("notice")).filter(|n| !n.is_empty()).unwrap_or(&self.config.notice);
        if notice.is_empty() {
            out.b(0);
        } else {
            out.b(1).t(&self.config.name).t(notice).t("");
        }
        out.t(""); // IP baru: tidak diganti
        out
    }
    fn register(&self, p: &mut In) -> Result<Out> {
        if !self.register_open() {
            return Ok(Out::fail(5001, "Registration is closed, ask the admin for an account"));
        }
        let (user, pass) = (p.str()?, p.str()?);
        let user = trim(&user);
        if !username_ok(user) || pass.len() < 4 {
            return Ok(Out::fail(5001, "Username 4-20 letters/digits, password at least 4"));
        }
        if db::number(&self.db, "SELECT COUNT(*) FROM accounts WHERE username=?", [user])? > 0 {
            return Ok(Out::fail(5001, "Username is already taken"));
        }
        db::run(&self.db, "INSERT INTO accounts(username,password) VALUES(?,?)", [user, &hash(&pass)?])?;
        Ok(ok(5001))
    }
    fn login(&mut self, p: &mut In, c: &mut Conn) -> Result<Out> {
        let (user, pass) = (p.str()?, p.str()?);
        self.failed.retain(|_, (_, since)| now() - *since <= 600);
        let (n, since) = self.failed.get(&c.ip).copied().unwrap_or((0, now()));
        if n >= 10 {
            return Ok(Out::fail(5002, "Too many attempts, try again in 10 minutes"));
        }
        let account = db::one(&self.db, "SELECT id, password FROM accounts WHERE username=?", [trim(&user)], |r| Ok((r.get::<_, i64>(0)?, r.get::<_, String>(1)?)))?;
        let Some((id, _)) = account.filter(|(_, h)| verify(&pass, h)) else {
            self.failed.insert(c.ip.clone(), (n + 1, since));
            return Ok(Out::fail(5002, "Wrong username or password"));
        };
        let sid = self.new_session(id, c);
        let mut out = ok(5002);
        out.l(id).i(sid).t(&self.config.public_ip).i(0); // ukey, sesi, IP, loginSetting
        Ok(out)
    }
    fn new_session(&mut self, account: i64, c: &mut Conn) -> i64 {
        if self.sessions.len() > 10_000 {
            self.sessions.clear();
        }
        let sid = rand::rng().random_range(1..=0x7FFF_FFFF);
        self.sessions.insert(sid, account);
        c.account = Some(account);
        sid
    }
    fn enter_line(&self, p: &mut In, c: &mut Conn) -> Result<Out> {
        let (ukey, sid) = (p.long()?, p.int()?);
        if self.sessions.get(&sid) != Some(&ukey) {
            return Ok(Out::fail(1, "Session expired, please log in again"));
        }
        c.account = Some(ukey);
        Ok(ok(1))
    }
    /// "Main tanpa akun": hanya bila registrasi dibuka.
    fn tourist(&mut self, c: &mut Conn) -> Result<Out> {
        if !self.register_open() {
            return Ok(Out::fail(5003, "Guest mode is closed, ask the admin for an account"));
        }
        let (user, pass) = (format!("tamu{}", rand::rng().random_range(100_000..=999_999)), random_hex(4));
        db::run(&self.db, "INSERT INTO accounts(username,password) VALUES(?,?)", [&user, &hash(&pass)?])?;
        let id = self.db.last_insert_rowid();
        let sid = self.new_session(id, c);
        let mut out = ok(5003);
        out.t(&user).t(&pass).l(id).i(sid).t(&self.config.public_ip);
        self.write_area(&mut out);
        self.write_line(&mut out);
        Ok(out)
    }
    fn write_area(&self, out: &mut Out) {
        out.s(1).t(&self.config.name).b(0).b(0).t("").t("").b(0);
    }
    fn write_line(&self, out: &mut Out) {
        let url = format!("socket://{}:{}", self.config.public_ip, self.config.port);
        out.s(1).t("Line 1").t(&url).t(&url).t(&format!("http://{}:8079/A?", self.config.public_ip)).b(0).t("");
    }
    fn server_list(&self) -> Out {
        let mut out = Out::new(5007);
        out.b(1); // jumlah area
        self.write_area(&mut out);
        out.b(1); // jumlah line
        self.write_line(&mut out);
        out
    }
    fn actor_count(&self, account: i64) -> Result<i64> {
        db::number(&self.db, "SELECT COUNT(*) FROM actors WHERE account_id=?", [account])
    }
    fn tourist_actor(&self, p: &mut In, account: i64) -> Result<Out> {
        let sex = p.byte()?;
        p.byte()?;
        if self.actor_count(account)? > 0 {
            return Ok(Out::fail(10005, "The guest account already has a character"));
        }
        let name = format!("Guest{}", rand::rng().random_range(10_000..=99_999));
        db::run(&self.db, "INSERT INTO actors(id,account_id,name,sex,race,job,icon1,icon2,icon3,money) VALUES((SELECT MAX(1000,COALESCE(MAX(id),0))+1 FROM actors),?,?,?,0,0,0,0,0,50)", (account, name, sex))?;
        let mut out = ok(10005);
        out.i(self.db.last_insert_rowid());
        Ok(out)
    }
    fn delete_actor(&self, p: &mut In, account: i64) -> Result<Out> {
        let n = db::run(&self.db, "UPDATE actors SET delete_at=? WHERE id=? AND account_id=? AND delete_at=0", [now() + DELETE_DELAY_MIN * 60, p.int()?, account])?;
        if n == 0 {
            return Ok(Out::refuse(10003, 1, "This character cannot be deleted"));
        }
        let mut out = ok(10003);
        out.s(DELETE_DELAY_MIN);
        Ok(out)
    }
    fn cancel_delete(&self, p: &mut In, account: i64) -> Result<Out> {
        let n = db::run(&self.db, "UPDATE actors SET delete_at=0 WHERE id=? AND account_id=? AND delete_at>?", [p.int()?, account, now()])?;
        Ok(if n > 0 { ok(10004) } else { Out::refuse(10004, 1, "This character cannot be restored") })
    }
    fn write_actor(&self, out: &mut Out, a: &Actor) {
        out.i(a.id).t(&a.name).b(a.sex).b(a.race).b(a.job).b(a.level).b(0).t("Start").i(a.icon[0]).i(a.icon[1]).i(a.icon[2])
            .i(if a.delete_at != 0 { 4 } else { 0 }); // status: bit 4 = menunggu dihapus
        if a.delete_at != 0 {
            out.s(((a.delete_at - now() + 59) / 60).max(0));
        }
    }
    fn actor_list(&mut self, account: i64, c: &mut Conn) -> Result<Out> {
        self.social.leave(c.link.id); // kembali ke layar pilih karakter
        c.actor = None;
        db::run(&self.db, "DELETE FROM actors WHERE delete_at>0 AND delete_at<=?", [now()])?;
        db::drop_orphans(&self.db)?;
        let rows = db::list(&self.db, &format!("SELECT {} FROM actors WHERE account_id=? ORDER BY id LIMIT {MAX_ACTORS}", Actor::COLUMNS), [account], Actor::read)?;
        let mut out = Out::new(10001);
        out.b(rows.len() as i64);
        for a in &rows {
            self.write_actor(&mut out, a);
        }
        Ok(out)
    }
    fn create_actor(&self, p: &mut In, account: i64) -> Result<Out> {
        let [sex, race, job] = [p.byte()?, p.byte()?, p.byte()?];
        let [i1, i2, i3] = [p.int()?, p.int()?, p.int()?];
        let name = p.str()?;
        let name = trim(&name);
        if self.actor_count(account)? >= MAX_ACTORS {
            return Ok(Out::fail(10002, "No free character slot"));
        }
        if !(2..=12).contains(&name.chars().count()) || db::number(&self.db, "SELECT COUNT(*) FROM actors WHERE name=?", [name])? > 0 {
            return Ok(Out::fail(10002, "Name is invalid or already taken"));
        }
        db::run(&self.db, "INSERT INTO actors(id,account_id,name,sex,race,job,icon1,icon2,icon3,money) VALUES((SELECT MAX(1000,COALESCE(MAX(id),0))+1 FROM actors),?,?,?,?,?,?,?,?,50)", (account, name, sex, race, job, i1, i2, i3))?;
        let a = Actor::load(&self.db, self.db.last_insert_rowid())?.ok_or_else(|| anyhow!("karakter baru hilang"))?;
        db::run(&self.db, "UPDATE actors SET armed=1 WHERE id=?", [a.id])?; // senjata pertama datang dari quest, bukan otomatis
        // paket pemain baru lewat surat (isi buatan sendiri)
        let body = "Welcome! Take these supplies for your journey.".into();
        mail::deliver(&self.db, a.id, &mail::gift(body, 500, vec![(40048, 1)]))?;
        let mut out = ok(10002);
        self.write_actor(&mut out, &a);
        Ok(out)
    }
}

/// Paket balasan berhasil: diawali byte 0.
fn ok(kind: u16) -> Out {
    let mut out = Out::new(kind);
    out.b(0);
    out
}
