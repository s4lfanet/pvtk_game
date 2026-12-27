//! Monster, NPC, dan portal tiap peta. Sprite 500-547 ada di dalam APK; sprite negatif = musuh manusia.
use crate::{data::Data, gear, items, packet::{Out, gzip}, pets, skills, sprites, world::{self, FOREST, GATE, HALL, SQUARE, START, VILLAGE}};
use indexmap::IndexMap;
use std::collections::{HashMap, HashSet, VecDeque};

/// Musuh manusia: jenis => sprite battle (golok, tombak, tongkat, busur). Penampilan di peta ada di sprites.rs.
pub const HUMANS: [(i64, i64); 15] = [(7, 223), (8, 220), (9, 215), (33, 219), (34, 213), (40, 220), (41, 215), (42, 223), (43, 219), (44, 216), (45, 215),
    (46, 415), (47, 214), (48, 214), (49, 413)];
/// Pembantu pemain: ID, nama, sprite battle, level, HP, serangan; angka buatan sendiri.
/// Teks quest asli di APK: Zhenni ikut melawan 4 Prajurit Xieling.
pub const FIGHTERS: [(i64, &str, i64, i64, i64, i64, i64); 4] = [
    (22, "Jenny", 416, 11, 520, 34, 48), // versi lebih kuat untuk peta lanjutan
    (23, "Ziyan", 419, 11, 480, 32, 45),
    (21, "Ziyan", 419, 6, 260, 14, 22),
    (20, "Jenny", 416, 8, 320, 20, 30),
];
pub const CHIEF: i64 = 6;
pub const ELDER: i64 = 31;
const GUARD: i64 = 18; // Penjaga Kota (menu dungeon)
const EXIT: i64 = 60; // penjaga pintu keluar dungeon
const PET_TRAINER: i64 = 27;

/// NPC => toko skill (= kelas)
pub fn teaches(npc: i64) -> i64 {
    match npc {
        14 | 54 => 1, // 54/55: guru yang sama di Shushan (faksi Timur)
        15 | 55 => 2,
        16 => 3,
        17 => 4,
        PET_TRAINER => pets::SKILL_SHOP,
        _ => 0,
    }
}
fn sells(npc: i64) -> (i64, &'static str) {
    match npc {
        19 => (gear::WEAPON_SHOP, "Buy weapons"),
        25 => (gear::ARMOR_SHOP, "Buy armor and rings"),
        26 => (items::PET_SHOP, "Buy pet eggs and stones"),
        29 => (10008, "Open warehouse"), // nomor khusus: klien membuka layar gudang
        _ => (items::GENERAL_SHOP, "Buy potions"),
    }
}
/// Tempat musuh di arena (barisan depan).
fn positions(count: i64) -> &'static [i64] {
    match count {
        1 => &[4],
        2 => &[2, 6],
        3 => &[2, 4, 6],
        4 => &[0, 2, 6, 8],
        _ => &[0, 2, 4, 6, 8],
    }
}

const PORTALS: [i64; 7] = [12, 23, 24, 35, 36, 43, 53];
/// Tujuan portal: peta, x, y, teks; Xuan Jie mengantar faksi Timur ke Yingke Dian.
fn destination(npc: i64, east: bool) -> (i64, i64, i64, &'static str) {
    match npc {
        12 if east => (HALL, START.0, START.1, "Go to the Guest Hall"),
        12 => (GATE, 14, 6, "Go to the Village Gate"),
        24 => (FOREST, 13, 5, "Go to Maple Forest"),
        35 => (SQUARE, 13, 5, "Go to Divine Sword Square"),
        43 => (GATE, 17, 31, "Back to the Village Gate"),
        53 => (HALL, 16, 31, "Back to the Guest Hall"),
        _ => (VILLAGE, 5, 31, "Back to World Village"),
    }
}

/// Satu langkah lewat portal: letak portal, lalu peta dan titik tiba.
#[derive(Clone, Copy, Debug, PartialEq)]
pub struct Hop { pub gx: i64, pub gy: i64, pub map: i64, pub x: i64, pub y: i64 }

pub fn portal(d: &Data, from: i64, to: i64, east: bool) -> Option<Hop> {
    if from == VILLAGE && d.open_dungeon(to).is_some() {
        let (guard, (x, y)) = (d.npc.get(&GUARD)?, world::entry(d, to));
        return Some(Hop { gx: guard.x, gy: guard.y, map: to, x, y });
    }
    if d.dungeon.contains_key(&from) { // keluar dari dungeon
        let (gx, gy) = world::exit(d, from);
        return (to == VILLAGE).then_some(Hop { gx, gy, map: VILLAGE, x: START.0, y: START.1 });
    }
    PORTALS.iter().find_map(|id| {
        let ((map, x, y, _), npc) = (destination(*id, east), d.npc.get(id)?);
        (npc.map == from && map == to && world::allowed(map, east)).then_some(Hop { gx: npc.x, gy: npc.y, map, x, y })
    })
}
/// Urutan portal dari `from` ke `to`; kosong = sudah di sana.
pub fn path(d: &Data, from: i64, to: i64, east: bool) -> Option<Vec<Hop>> {
    let (mut queue, mut seen) = (VecDeque::from([(from, Vec::new())]), HashSet::from([from]));
    while let Some((map, hops)) = queue.pop_front() {
        if map == to {
            return Some(hops);
        }
        for next in world::NAMES.iter().map(|n| n.0).chain(d.open_dungeons().map(|x| x.0)) {
            if !seen.contains(&next) && let Some(hop) = portal(d, map, next, east) {
                seen.insert(next);
                queue.push_back((next, hops.iter().copied().chain([hop]).collect()));
            }
        }
    }
    None
}
/// Letak salah satu monster jenis ini di peta.
pub fn spawn_of(d: &Data, map: i64, monster: i64) -> Option<(i64, i64)> {
    d.spawns(map).iter().find(|s| d.group.get(&s.group).is_some_and(|g| g.monster == monster)).map(|s| (s.x, s.y))
}

/// Data NPC untuk NPC.parseNPCData, sebelum di-gzip; tipe 1 = monster di peta.
pub fn npc_bytes(d: &Data, map: i64, signs: &HashMap<i64, i64>, newbie: bool, east: bool) -> Vec<u8> {
    let mut people: Vec<(i64, crate::data::Npc)> =
        d.npc.iter().filter(|(id, n)| n.map == map && (n.kind != 7 || skills::taught(teaches(**id), east))).map(|(id, n)| (*id, n.clone())).collect();
    if d.open_dungeon(map).is_some() {
        let (x, y) = world::exit(d, map);
        people.push((EXIT, crate::data::Npc { map, name: "City Guard".into(), x, y, kind: 3, talk: "Leave the dungeon?".into() }));
    }
    let spawns: Vec<_> = d.spawns(map).iter().filter_map(|s| Some((s, d.monster.get(&d.group.get(&s.group)?.monster)?))).collect();
    let mut b = Out::default();
    b.b((spawns.len() + people.len()) as i64);
    for (i, (s, m)) in spawns.iter().enumerate() {
        b.b(0).b(i as i64 + 1).b(0).b(1) // sign, id, missionGroup, tipe
            .s(if m.sprite < 0 { sprites::ENEMY - m.sprite } else { m.sprite }).s(0) // icon, businessIcon
            .utf(&m.name).utf("").utf("")
            .b(3).b(0).b(s.x).b(s.y).b(1).b(1) // tampil+aktif, arah, posisi, jangkauan
            .s(s.group).b(30); // battleID, jeda muncul
    }
    for (id, n) in &people {
        let guide = newbie && (*id == CHIEF || *id == ELDER);
        b.b(signs.get(id).copied().unwrap_or(0)).b(*id).b(0).b(n.kind).s(sprites::BASE + id).s(0).utf(&n.name).utf(&n.talk).utf(&n.talk)
            .b(3 | if guide { 128 } else { 0 }).b(0).b(n.x).b(n.y).b(0).b(0); // 128 = NPC pemandu
        match n.kind {
            2 => {
                let (shop, offer) = sells(*id);
                b.utf(offer).s(shop);
            }
            7 => {
                b.utf(if *id == PET_TRAINER { "Train pet skills" } else { "Learn skills" }).s(teaches(*id));
            }
            3 => {
                let (to, x, y, label) = if *id == EXIT { (VILLAGE, START.0, START.1, "Exit to village") } else { destination(*id, east) };
                b.utf(label).s(to).b(x).b(y);
            }
            5 => {
                b.b(d.open_dungeons().count() as i64);
                for (to, dungeon) in d.open_dungeons() {
                    let (x, y) = world::entry(d, to);
                    b.utf(&format!("{} (Lv {})", dungeon.name, dungeon.level)).s(to).b(x).b(y).s(0xFFFF).b(0); // tanpa syarat quest
                }
                b.b(0).b(0).b(0); // tanpa menu battle, toko, guru
            }
            _ => {}
        }
    }
    b.buf
}
pub fn write_npcs(out: &mut Out, d: &Data, map: i64, signs: &HashMap<i64, i64>, newbie: bool, east: bool) {
    out.block(&gzip(&npc_bytes(d, map, signs, newbie, east)));
}

/// Kelompok yang ada di peta; klien hanya sanggup menerima 127 sekali kirim.
fn groups_at(d: &Data, map: i64) -> impl Iterator<Item = (i64, &crate::data::Group)> {
    let here: HashSet<i64> = d.spawns(map).iter().map(|s| s.group).collect();
    d.group.iter().filter(move |(id, _)| here.contains(id)).map(|(id, g)| (*id, g))
}
/// `helped`: monster yang saat ini boleh ditemani pembantu (lihat Quests::helped_monsters).
pub fn write_groups(p: &mut Out, d: &Data, map: i64, helped: &HashSet<i64>) {
    p.b(groups_at(d, map).count() as i64);
    for (id, g) in groups_at(d, map) {
        let helper = if helped.contains(&g.monster) { g.helper } else { 0 };
        p.s(id).b(0).s(0).b(if helper != 0 { 2 } else { 0 }); // tipe, grup lanjutan, flag (2 = ada NPC)
        for pos in 0..10 {
            p.s(if positions(g.count).contains(&pos) { g.monster } else { 0 });
        }
        if helper != 0 {
            p.s(helper).s(0).s(0).s(0);
        }
    }
}
pub fn write_types(p: &mut Out, d: &Data, map: i64) {
    let mut all: IndexMap<i64, (&str, i64, i64, i64, i64, i64)> = FIGHTERS.iter().map(|&(id, n, s, l, hp, a, b)| (id, (n, s, l, hp, a, b))).collect();
    let here: HashSet<i64> = groups_at(d, map).map(|(_, g)| g.monster).collect();
    for (id, m) in d.monster.iter().filter(|(id, _)| here.contains(id)) {
        let battle = HUMANS.iter().find(|h| h.0 == -m.sprite).map_or(m.sprite + 100, |h| h.1); // 600-an = versi battle dari sprite 500-an
        all.insert(*id, (&m.name, battle, m.level, m.hp, m.atk[0], m.atk[1]));
    }
    p.b(all.len() as i64);
    for (id, (name, sprite, level, hp, min, max)) in all {
        p.i(id).t(name).i(sprite).b(level).b(0).i(hp).i(0) // hpMax, mpMax
            .s(10 + level).b(0) // speed, tipe serang
            .s(min).s(max).b(1).s(0); // atk, kali, dodge
        for _ in 0..6 {
            p.s(level * 2); // atk/def str, agi, magic
        }
        p.s(100).s(100); // hitrate, hitMagic
        for _ in 0..12 {
            p.s(0); // critical .. magic_penetration
        }
        p.i(0); // bornStatus
    }
    p.b(0).b(0); // tanpa skill dan AI
}
