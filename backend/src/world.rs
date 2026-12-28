//! Peta. Format mengikuti parser GameMap di APK; tata letaknya buatan sendiri.
use crate::{data::Data, packet::{Out, gzip}};
use std::{collections::HashSet, sync::LazyLock};

pub const VILLAGE: i64 = 1;
pub const GATE: i64 = 2;
pub const HALL: i64 = 3; // lanjutan faksi Timur (Swordsman, Taoist)
pub const SQUARE: i64 = 4; // lanjutan HALL
pub const FOREST: i64 = 5; // lanjutan GATE
const OLD_HALL: i64 = 6; // bentuk lama Guest Hall, masih dipakai dungeon bertema 3
const TOWN: i64 = 7; // tampilan desa: kota batu; dindingnya sama dengan VILLAGE (dipakai dungeon bertema 1)
pub const WIDTH: i64 = 28; // tile @24px, sama untuk semua peta
pub const HEIGHT: i64 = 35;
pub const START: (i64, i64) = (13, 11); // posisi awal di desa
pub const NAMES: [(i64, &str); 5] =
    [(VILLAGE, "World Village"), (GATE, "Village Gate"), (HALL, "Guest Hall"), (SQUARE, "Divine Sword Square"), (FOREST, "Maple Forest")];
const ENTRIES: [(i64, i64); 5] = [(13, 11), (14, 6), (20, 7), (13, 5), (13, 5)];
const RIVER_ROW: i64 = 19; // sungai di bawah jembatan batu Shenjian Guangchang
const FENCE_ROW: i64 = 21; // sungai pemisah desa dan lapangan (dua baris)

/// Indeks => ID gambar di /map/1.pd (ada di dalam APK).
const IMAGES: [i64; 65] = [444, 162, 417, 380, 47, 705, 804, 1231, 1232, 87, 268, 24, 890, 1105, 1110, 72, 332, 334, 85, 23, 6, 267, 3, 4, 73, 19, 391, 392, 398, 399, 412, 413, 411, 429, 401, 402, 403, 408, 425, 549, 551, 328, 329, 420, 422, 512, 393, 395, 363, 365, 390, 36, 249, 178, 25, 62, 364, 366, 302, 304, 311, 953, 272, 489, 494];
// [ID gambar, x tengah, baris bawah, jumlah tile terhalang (lebar)]
/// Urut menurut peta 1-5.
const OBJECTS: [&[(i64, i64, i64, i64)]; 5] = [
    &[
        (47, 18, 8, 2), (1110, 20, 13, 2), (1105, 23, 16, 3), (72, 21, 16, 1), (6, 8, 7, 3), (23, 4, 13, 2), (267, 17, 19, 2), (72, 9, 7, 1),
        (87, 3, 19, 2), (429, 8, 19, 2), (429, 10, 6, 2), (429, 5, 25, 2), (268, 21, 32, 3), (363, 10, 32, 2), (429, 23, 25, 2),
    ],
    &[
        (890, 14, 5, 0), (19, 11, 24, 1), (19, 19, 27, 1), (73, 12, 29, 1), (73, 20, 29, 1), (23, 21, 24, 2), (267, 7, 27, 2), (1105, 6, 24, 3),
        (72, 9, 30, 1), (3, 5, 8, 2), (4, 22, 9, 2), (3, 24, 17, 2), (4, 4, 17, 2), (87, 9, 13, 2), (268, 20, 14, 3),
    ],
    &[
        (890, 14, 5, 0), (73, 8, 9, 1), (73, 19, 9, 1), (512, 11, 6, 1), (512, 17, 6, 1), (393, 7, 15, 2), (393, 21, 15, 2), (429, 5, 13, 2),
        (429, 23, 13, 2), (363, 9, 20, 2), (365, 18, 20, 2), (429, 4, 20, 2), (429, 23, 21, 2), (363, 8, 31, 2), (429, 20, 31, 2),
    ],
    &[
        (890, 14, 4, 0), (73, 9, 8, 1), (73, 18, 8, 1), (512, 11, 17, 1), (512, 16, 17, 1), (512, 11, 22, 1), (512, 16, 22, 1), (429, 4, 9, 2),
        (429, 23, 9, 2), (393, 5, 16, 2), (393, 22, 16, 2), (73, 7, 25, 1), (73, 20, 25, 1), (73, 7, 31, 1), (73, 20, 31, 1), (363, 4, 28, 2),
        (365, 23, 28, 2),
    ],
    &[
        (87, 6, 8, 2), (268, 21, 7, 3), (1105, 21, 12, 3), (3, 8, 13, 2), (4, 19, 17, 2), (429, 5, 18, 2), (23, 10, 20, 2), (3, 23, 22, 2),
        (4, 5, 25, 2), (429, 20, 26, 2), (267, 17, 31, 2), (72, 16, 29, 1), (4, 7, 30, 2),
    ],
];
/// Urut menurut peta 1-5.
const FLOWERS: [&[(i64, i64, i64)]; 5] = [
    &[
        (332, 10, 9), (334, 20, 9), (329, 6, 14), (334, 5, 17), (328, 23, 4), (332, 7, 28), (329, 18, 29), (551, 11, 26),
        (549, 17, 25), (420, 9, 17), (328, 10, 19), (420, 6, 27), (422, 20, 26),
    ],
    &[
        (85, 6, 12), (85, 22, 19), (334, 10, 7), (85, 15, 18),
    ],
    &[
        (332, 9, 17), (332, 18, 17), (334, 6, 26), (334, 21, 26), (329, 10, 30), (329, 17, 28), (549, 11, 19), (551, 16, 22),
        (420, 8, 27), (422, 19, 27),
    ],
    &[
        (332, 6, 12), (334, 21, 12), (329, 4, 24), (328, 23, 24), (549, 8, 14), (551, 19, 14),
    ],
    &[
        (85, 10, 10), (334, 17, 9), (85, 7, 22), (85, 18, 21), (329, 22, 30), (420, 9, 26),
    ],
];
// [ID, x tengah, baris bawah]; gambar separuh: kiri + cermin
/// Urut menurut peta 1-5.
const HUTS: [&[(i64, i64, i64)]; 5] = [
    &[
        (705, 5, 7), (804, 22, 7), (705, 5, 17), (804, 21, 19),
    ],
    &[
        (804, 8, 22), (804, 22, 22), (804, 22, 33),
    ],
    &[
        (705, 6, 5), (705, 22, 5),
    ],
    &[
        (705, 6, 6), (705, 22, 6),
    ],
    &[
        (804, 21, 30),
    ],
];
// jalan tanah: dari (x, y) ke (x, y)
/// Urut menurut peta 1-5.
const TRAILS: [&[(i64, i64, i64, i64)]; 5] = [
    &[
        (4, 11, 23, 11), (13, 8, 13, 17), (13, 24, 13, 32), (9, 9, 18, 9), (9, 13, 18, 13), (4, 31, 13, 29), (6, 25, 21, 25), (5, 19, 12, 19),
    ],
    &[
    ],
    &[
    ],
    &[
        (5, 14, 22, 14),
    ],
    &[
        (13, 3, 13, 14), (13, 14, 8, 17), (13, 14, 18, 14), (13, 14, 13, 30), (6, 28, 20, 23),
    ],
];

type Object = (i64, i64, i64, i64); // gambar, x, y, transform
struct Layout {
    objects: Vec<Object>,
    blocked: HashSet<(i64, i64)>,
}
static LAYOUTS: LazyLock<[Layout; 7]> = LazyLock::new(|| std::array::from_fn(|i| layout(i as i64 + 1)));

fn is_water(map: i64, x: i64, y: i64) -> bool {
    match map {
        VILLAGE => x >= 26 - (y % 7 < 3) as i64 && y >= 9 || ((y == FENCE_ROW || y == FENCE_ROW - 1) && !(12..=15).contains(&x) && x >= 2),
        SQUARE => (y == RIVER_ROW || y == RIVER_ROW + 1) && !(12..=15).contains(&x),
        HALL => !hall_walk(x, y),
        TOWN => x >= 26 - (y % 7 < 3) as i64 && y >= 9,
        OLD_HALL => y >= 15 && (x <= 2 || x >= 25),
        _ => false,
    }
}
/// Lantai batu: pelataran, dan jembatan di atas sungai desa.
fn is_stone(map: i64, x: i64, y: i64) -> bool {
    let (path, within) = ((12..=15).contains(&x), |x0, x1, y0, y1| (x0..=x1).contains(&x) && (y0..=y1).contains(&y));
    match map {
        // pelataran, jalan lurus ke selatan, dan cabang ke dua murid
        HALL => HALL_STONE.iter().any(|&(x0, x1, y0, y1)| within(x0, x1, y0, y1)),
        // alun-alun utara, celah pagar, dan jalan ke ladang
        TOWN => within(2, 25, 2, 19) || within(12, 15, 20, 27),
        OLD_HALL => within(9, 18, 7, 14) || within(12, 15, 3, HEIGHT - 2) || within(6, 21, 23, 24),
        SQUARE => path || within(8, 19, 9, 13) || within(6, 21, 23, 32),
        FOREST => false,
        GATE => path || within(10, 19, 23, 30),
        _ => (y == FENCE_ROW || y == FENCE_ROW - 1) && path,
    }
}

fn layout(map: i64) -> Layout {
    if map == HALL {
        return hall_layout();
    }
    if map == TOWN {
        return town_layout();
    }
    let m = if map == OLD_HALL { HALL as usize - 1 } else { map as usize - 1 };
    let (mut objects, mut blocked) = (Vec::new(), HashSet::new());
    let mut block = |x0: i64, x1: i64, y0: i64, y1: i64| {
        for y in y0.max(0)..=y1.min(HEIGHT - 1) {
            for x in x0.max(0)..=x1.min(WIDTH - 1) {
                blocked.insert((x, y));
            }
        }
    };
    for &(img, x, row, wide) in OBJECTS[m] {
        objects.push((img, x * 24, row * 24 + 23, 0));
        if wide > 0 {
            block(x - wide / 2, x - wide / 2 + wide - 1, row, row);
        }
    }
    for &(img, x, row) in HUTS[m] {
        let half = if img == 705 { 37 } else { 44 };
        objects.push((img, x * 24 - half, row * 24 + 23, 0));
        objects.push((img, x * 24 + half, row * 24 + 23, 2));
        block(x - 3, x + 2, row - 2, row);
    }
    for &(img, x, row) in FLOWERS[m] {
        objects.push((img, x * 24, row * 24 + 12, 0));
    }
    if map == GATE || map == FOREST { forest(&mut objects) } else { cliffs(map, &mut objects) }
    for y in 0..HEIGHT {
        for x in 0..WIDTH {
            if is_water(map, x, y) {
                block(x, x, y, y);
            }
        }
    }
    block(0, WIDTH - 1, 0, 1);
    block(0, WIDTH - 1, HEIGHT - 1, HEIGHT - 1);
    block(0, 1, 0, HEIGHT - 1);
    block(WIDTH - 2, WIDTH - 1, 0, HEIGHT - 1);
    Layout { objects, blocked }
}
/// Desa sebagai kota batu seperti di versi web: pagar tiang, ladang di selatan, patung singa.
/// Kotak terhalang disalin dari VILLAGE, jadi NPC, monster, dan auto-track tidak berubah.
fn town_layout() -> Layout {
    let (mut objects, mut blocked) = (Vec::new(), layout(VILLAGE).blocked);
    for &(img, x, row, _) in OBJECTS[0] {
        objects.push((img, x * 24, row * 24 + 23, 0));
    }
    for &(_, x, row) in HUTS[0] { // pondok jerami di keempat tempat
        objects.push((705, x * 24 - 37, row * 24 + 23, 0));
        objects.push((705, x * 24 + 37, row * 24 + 23, 2));
    }
    for &(img, x, row) in FLOWERS[0] {
        objects.push((img, x * 24, row * 24 + 12, 0));
    }
    for (x, row) in [(10, 6), (16, 6)] { // sepasang singa batu menghadap gerbang utara
        objects.push((512, x * 24 + 12, row * 24 + 23, if x > 13 { 2 } else { 0 }));
        blocked.insert((x, row));
    }
    for x in (1..WIDTH - 1).step_by(3) { // tembok dan semak di sisi utara
        objects.push((if x % 2 == 0 { 268 } else { 87 }, x * 24 + 12, 34, 0));
        objects.push((272, x * 24 + 12, 49, 0));
    }
    for y in (4..HEIGHT).step_by(2) { // tepi barat: tiang dan daun; tepi timur: daun atau batu tepi kolam
        objects.push((if y % 4 == 0 { 953 } else { 489 }, 24, y * 24 + 23, 0));
        let east = if is_water(TOWN, WIDTH - 1, y) { if y % 6 == 0 { 391 } else { 401 } } else { 494 };
        objects.push((east, (WIDTH - 1) * 24, y * 24 + 23, 0));
    }
    for x in (2..26).filter(|x| !(12..=15).contains(x)) { // pagar pemisah alun-alun dan ladang
        if x % 3 == 0 {
            objects.push((if x % 2 == 0 { 489 } else { 494 }, x * 24 + 12, FENCE_ROW * 24, 0));
        }
        objects.push((953, x * 24 + 12, FENCE_ROW * 24 + 23, 0));
    }
    for x in [12, 16] { // tiang gerbang ladang
        objects.push((249, x * 24, FENCE_ROW * 24 + 23, 0));
    }
    for (i, x) in (1..WIDTH).step_by(3).enumerate() {
        objects.push((if i % 2 == 1 { 429 } else { 489 }, x * 24 + 12, HEIGHT * 24 - 1, 0));
    }
    Layout { objects, blocked }
}
/// Gambar rata di desa: rumput yang tumbuh di sela batu dan petak ladang.
fn town_ground() -> Vec<Object> {
    let mut out = Vec::new();
    for (x, y) in [(8, 4), (19, 7), (3, 12), (23, 12), (17, 16), (6, 17), (15, 19)] {
        out.push((304, x * 24, y * 24 + 24, if x % 2 == 0 { 0 } else { 2 }));
    }
    for y in [25, 29, 32] {
        for x in [4, 8, 19, 23] {
            out.push((311, x * 24, y * 24 + 24, 0));
        }
    }
    out
}
/// Pohon keliling Cunkou dan Fengshu Lin.
fn forest(objects: &mut Vec<Object>) {
    for x in (1..WIDTH).step_by(3) {
        objects.push((if x % 2 == 1 { 1231 } else { 1232 }, x * 24 + 12, 47, 0));
        objects.push((if x % 2 == 1 { 87 } else { 268 }, x * 24 + 12, HEIGHT * 24 - 1, 0)); // semak, agar tidak menutupi NPC
    }
    for y in (5..HEIGHT - 2).step_by(4) {
        objects.push((1231, 30, y * 24 + 23, 0));
        objects.push((1232, WIDTH * 24 - 30, y * 24 + 23, 0));
    }
}
/// Tebing, tepi air, dan teratai seperti peta awal di video TWOL Cina.
fn cliffs(map: i64, objects: &mut Vec<Object>) {
    let rock = [398, 412, 399, 413];
    for (i, x) in (0..WIDTH).step_by(2).enumerate() { // tebing di sisi utara
        objects.push((rock[i % 4], x * 24 + 24, 40 + (i as i64 % 3) * 4, if i % 2 == 1 { 2 } else { 0 }));
    }
    for (i, y) in (4..HEIGHT).step_by(2).enumerate() {
        for (x, mirror) in [(0, 0), (WIDTH - 1, 2)] {
            if !is_water(map, x, y) {
                objects.push((rock[(i + 1) % 4], x * 24 + if mirror > 0 { 6 } else { 18 }, y * 24 + 20, mirror));
            } else if i % 3 == 0 {
                objects.push((if i % 2 == 1 { 402 } else { 401 }, x * 24 + if mirror > 0 { 4 } else { 20 }, y * 24 + 20, 0));
            }
        }
    }
    for (i, x) in (1..WIDTH).step_by(3).enumerate() {
        objects.push((if i % 2 == 1 { 429 } else { 411 }, x * 24 + 12, HEIGHT * 24 - 1, 0));
    }
    if map == VILLAGE {
        for (i, y) in (11..HEIGHT).step_by(4).enumerate() { // batu di tepi danau
            objects.push((if i % 2 == 1 { 391 } else { 425 }, 25 * 24, y * 24 + 22, 0));
        }
        let river = FENCE_ROW * 24;
        for (img, x) in [(391, 70), (402, 130), (425, 180), (403, 225), (392, 440), (401, 520), (425, 570)] {
            objects.push((img, x, river + if img < 410 && img > 400 { 10 } else { 22 }, 0));
        }
        for x in [268, 404] { // batu di mulut jembatan
            objects.push((411, x, river - 18, 0));
            objects.push((411, x, river + 30, 0));
        }
    } else if map == OLD_HALL {
        for (i, y) in [17, 23, 29].into_iter().enumerate() {
            objects.push((if i % 2 == 1 { 391 } else { 425 }, 3 * 24 - 8, y * 24 + 20, 0));
            objects.push((if i % 2 == 1 { 425 } else { 391 }, 25 * 24 + 8, y * 24 + 20, 2));
            objects.push((408, 30, y * 24 + 60, 0));
        }
        objects.push((395, 26 * 24, 20 * 24, 2)); // bangau
    }
}
// Guest Hall disusun meniru video server asli: serambi batu di timur laut, kolam teratai,
// tangga lumut turun ke padang, jembatan kayu, lalu pelataran batu. Selain area ini adalah air.
/// Kotak yang bisa diinjak: (x0, x1, y0, y1).
const HALL_WALK: [(i64, i64, i64, i64); 8] = [
    (18, 24, 4, 9),    // serambi penyambut
    (14, 17, 7, 8),    // jalan batu di atas kolam
    (8, 13, 6, 10),    // tempat Ziyan
    (10, 13, 11, 15),  // tangga
    (3, 23, 16, 21),   // padang
    (8, 11, 22, 25),   // jembatan kayu
    (4, 13, 26, 30),   // pelataran pedupaan
    (10, 19, 27, 33),  // jalan ke Divine Sword Square
];
const HALL_STONE: [(i64, i64, i64, i64); 3] = [(18, 24, 4, 9), (14, 17, 7, 8), (4, 13, 26, 29)];

fn hall_walk(x: i64, y: i64) -> bool {
    HALL_WALK.iter().any(|&(x0, x1, y0, y1)| (x0..=x1).contains(&x) && (y0..=y1).contains(&y))
}
/// Gambar rata di atas tanah: pelataran bundar, tangga, dan papan jembatan.
fn hall_ground() -> Vec<Object> {
    let mut out = Vec::new();
    for (x, y) in [(516, 156), (216, 668)] { // lingkaran batu berukir: seperempat gambar, dicerminkan
        for (dx, dy, turn) in [(35, 0, 0), (-35, 0, 2), (35, 37, 1), (-35, 37, 3)] {
            out.push((178, x + dx, y + dy, turn));
        }
    }
    for y in [320, 355, 390] {
        out.push((390, 288, y, 0)); // tangga
    }
    for y in [552, 570, 588, 606, 624, 642] {
        out.push((25, 240, y, 0)); // papan jembatan
    }
    out
}
fn hall_layout() -> Layout {
    let mut objects = Vec::new();
    let mut blocked = HashSet::new();
    let walk = hall_walk;
    // angka acak tetap: peta harus sama setiap kali dibuat
    let noise = |x: i64, y: i64, salt: i64| (x * 73 + y * 151 + salt * 37 + x * y * 11).rem_euclid(101);
    const ROCKS: [i64; 7] = [412, 413, 399, 363, 364, 398, 366];
    let rock = |x: i64, y: i64| ROCKS[(noise(x, y, 1) % ROCKS.len() as i64) as usize];
    for y in 0..HEIGHT {
        for x in 0..WIDTH {
            if walk(x, y) {
                continue;
            }
            blocked.insert((x, y));
            let (px, turn) = (x * 24 + 12 + noise(x, y, 2) % 9 - 4, noise(x, y, 3) % 2 * 2);
            // ada jalan di atasnya: batu tinggi di sini akan menutupi pemain
            let below = (1..=3).any(|d| walk(x, y - d));
            if walk(x, y + 1) {
                // tepi utara: gugusan batu tak rata, dasarnya pas di batas jalan
                let img = if below { if x % 2 == 0 { 366 } else { 411 } } else { rock(x, y) };
                objects.push((img, px, y * 24 + 23 - noise(x, y, 4) % 7, turn));
                if noise(x, y, 5) % 4 == 0 {
                    objects.push((429, px, y * 24 + 30, turn));
                }
            } else if walk(x, y - 1) {
                // tepi selatan: batu rendah, diturunkan supaya tidak menutupi kaki pemain
                if x % 2 == 0 {
                    objects.push((if noise(x, y, 6) % 2 == 0 { 391 } else { 411 }, px, y * 24 + 46 + noise(x, y, 4) % 8, turn));
                }
            } else if walk(x + 1, y) || walk(x - 1, y) {
                // tepi samping: tebing digeser keluar dari jalan
                let edge = if walk(x + 1, y) { (x + 1) * 24 - 30 } else { x * 24 + 30 };
                objects.push((rock(x, y), edge, y * 24 + 30 + noise(x, y, 4) % 9, turn));
            } else if !below && (-2..=2).any(|d| walk(x + d, y) || walk(x, y + d)) {
                // lapisan kedua tebing
                if noise(x, y, 7) % 3 == 0 {
                    objects.push((rock(x, y), px, y * 24 + 23, turn));
                }
            } else if noise(x, y, 8) % 13 == 0 {
                objects.push((if x % 2 == 0 { 401 } else { 402 }, px, y * 24 + 23, 0)); // teratai di air terbuka
            }
        }
    }
    // tiang jembatan, pedupaan, bangau, dan tanaman
    for (img, x, y) in [
        (62, 194, 552), (62, 286, 552), (62, 194, 600), (62, 286, 600), (62, 194, 648), (62, 286, 648), (393, 132, 660),
        (395, 610, 330), (429, 96, 440), (429, 576, 440), (408, 420, 120), (408, 120, 330),
    ] {
        objects.push((img, x, y, 0));
    }
    for (img, x, y) in [
        (332, 6, 18), (334, 20, 19), (328, 16, 16), (329, 5, 20), (549, 9, 9), (551, 12, 17), (420, 15, 19), (422, 11, 31),
        (332, 17, 29), (334, 9, 7), (420, 6, 17), (422, 21, 17), (549, 4, 28), (551, 19, 30), (420, 22, 5), (422, 13, 8),
    ] {
        objects.push((img, x * 24, y * 24 + 12, 0));
    }
    Layout { objects, blocked }
}
/// Jalan tanah: digambar dengan bercak tanah bertepi lembut.
fn trail(map: i64) -> Vec<Object> {
    let mut out = Vec::new();
    let paths = match map {
        HALL | OLD_HALL | TOWN => &[][..],
        _ => TRAILS[map as usize - 1],
    };
    for &(x0, y0, x1, y1) in paths {
        let steps = ((x1 - x0).abs().max((y1 - y0).abs()) as f64 / 2.6).ceil() as i64;
        let at = |a: i64, b: i64, i: i64| ((a as f64 + ((b - a) * i) as f64 / steps as f64) * 24.0) as i64;
        for i in 0..=steps {
            let (x, y) = (at(x0, x1, i) + 12 - 36, at(y0, y1, i) + 12);
            out.push((380, x, y - 48, if i % 2 == 1 { 2 } else { 0 }));
            out.push((380, x, y, if i % 2 == 1 { 3 } else { 1 }));
        }
    }
    out
}

/// Peta di luar desa milik satu faksi saja.
pub fn allowed(map: i64, east: bool) -> bool {
    if east { map != GATE && map != FOREST } else { map != HALL && map != SQUARE }
}
/// Peta asli yang bentuknya dipakai: dungeon meminjam bentuk peta lain.
pub fn theme(d: &Data, map: i64) -> i64 {
    d.dungeon.get(&map).map_or(if map == VILLAGE { TOWN } else { map }, |d| shape(d.theme))
}
/// Nomor tema dungeon -> bentuk peta.
pub fn shape(theme: i64) -> i64 {
    if theme == HALL { OLD_HALL } else { theme }
}
pub fn name(d: &Data, map: i64) -> &str {
    NAMES.iter().find(|n| n.0 == map).map(|n| n.1).or_else(|| d.dungeon.get(&map).map(|d| d.name.as_str())).unwrap_or("?")
}
/// Titik masuk dungeon.
pub fn entry(d: &Data, map: i64) -> (i64, i64) {
    let like = d.dungeon.get(&map).map_or(map, |d| d.theme);
    ENTRIES.get(like as usize - 1).copied().unwrap_or(START)
}
/// Tempat penjaga pintu keluar dungeon.
pub fn exit(d: &Data, map: i64) -> (i64, i64) {
    let (x, y) = entry(d, map);
    (x + 2, y)
}
/// Peta asli (1-5) terhalang di titik ini?
pub fn blocked(map: i64, x: i64, y: i64) -> bool {
    !(0..WIDTH).contains(&x) || !(0..HEIGHT).contains(&y) || LAYOUTS.get(map as usize - 1).is_none_or(|l| l.blocked.contains(&(x, y)))
}
pub fn can_walk(d: &Data, map: i64, x: i64, y: i64) -> bool {
    (NAMES.iter().any(|n| n.0 == map) || d.open_dungeon(map).is_some()) && !blocked(theme(d, map), x, y)
}

/// Byte peta untuk GameMap.fromBytes, sebelum di-gzip.
pub fn bytes(d: &Data, map: i64) -> Vec<u8> {
    let mut b = Out::default();
    b.utf(name(d, map));
    let map = theme(d, map);
    let layout = &LAYOUTS[(map as usize - 1).min(6)];
    b.b(WIDTH).b(HEIGHT).b(IMAGES.len() as i64);
    for id in IMAGES {
        b.s(id).b(0);
    }
    b.b(9).b(3); // 9 tile, 3 tileset
    let image = |img: i64| IMAGES.iter().position(|i| *i == img).unwrap_or(0) as i64;
    let paving = if map == TOWN { image(302) } else { 1 };
    b.raw(&[0, 0, 2, 2, paving as u8, 0, 2, 2, 2, 0, 1, 1]); // gambar, transform, kolom, baris
    let mut bits = vec![0u32; (WIDTH * HEIGHT + 31) as usize / 32];
    for (x, y) in &layout.blocked {
        let i = (y * WIDTH + x) as usize;
        bits[i >> 5] |= 1 << (i & 31);
    }
    b.b(bits.len() as i64);
    for word in bits {
        b.i(word as i64);
    }
    b.b(3).b(2); // 3 layer, pertama: tile
    for y in 0..HEIGHT {
        for x in 0..WIDTH {
            b.b(if is_water(map, x, y) { 8 } else { is_stone(map, x, y) as i64 * 4 + y % 2 * 2 + x % 2 });
        }
    }
    let mut trail = trail(map);
    if map == HALL {
        trail.extend(hall_ground());
    }
    if map == TOWN {
        trail.extend(town_ground());
    }
    b.b(3).s(trail.len() as i64); // layer piksel: jalan tanah
    for (img, x, y, turn) in trail {
        b.s(x).s(y).b(image(img)).b(turn);
    }
    b.b(4).b(0).s(layout.objects.len() as i64); // layer objek + pemain
    for &(img, x, y, turn) in &layout.objects {
        b.s(x).s(y).b(image(img)).b(turn);
    }
    b.buf
}
/// Blok 256: peta, nama, tip, cuaca.
pub fn write(out: &mut Out, d: &Data, map: i64) {
    out.block(&gzip(&bytes(d, map))).t(name(d, map)).t("").b(0);
}
/// Dinding tiap peta untuk panel: '#' = terhalang.
pub fn walls(map: i64) -> Vec<String> {
    (0..HEIGHT).map(|y| (0..WIDTH).map(|x| if blocked(map, x, y) { '#' } else { '.' }).collect()).collect()
}
