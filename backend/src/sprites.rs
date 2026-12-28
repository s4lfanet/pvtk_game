//! Penampilan warga. Klien meminta sprite ber-ID >= 4000 ke server (10520); server menjawab
//! susunan potongan gambar saja. Gambarnya sendiri (rambut, baju, topi) sudah ada di APK.
use crate::packet::{In, Out, gzip};
use anyhow::Result;

pub const BASE: i64 = 4000; // ID sprite = BASE + ID NPC
pub const ENEMY: i64 = 4100; // musuh manusia: ENEMY + ID monster

/// Kakek bertongkat (gambar buatan sendiri, lihat alat/buat-kakek.py): (ID NPC, ID potongan, PNG).
/// Potongan ini tidak ada di APK, jadi dikirim bersama balasan 10520.
const ELDERS: [(i64, i64, &[u8]); 2] =
    [(6, 29001, include_bytes!("../data/kakek_coklat.png")), (31, 29005, include_bytes!("../data/kakek_biru.png"))];
const ELDER_W: i64 = 34;
const ELDER_H: i64 = 58;

/// (ID NPC, perempuan?, rambut, baju, topi atau 0); celana selalu baju + 1000. ID di atas 100 = 100 + ID musuh manusia.
const LOOKS: &[(i64, bool, i64, i64, i64)] = &[
    (6, false, 73, 6105, 0),
    (7, true, 77, 6013, 0),
    (8, true, 61, 6093, 0),
    (9, false, 57, 6113, 0),
    (10, false, 49, 6065, 0),
    (11, true, 101, 6077, 0),
    (12, true, 37, 6061, 0),
    (13, false, 1, 6033, 10089),
    (14, false, 89, 6169, 0),
    (15, true, 21, 6109, 0),
    (16, false, 9, 6121, 0),
    (17, false, 33, 6177, 10101),
    (20, false, 1, 6249, 10001),
    (21, true, 45, 6237, 0),
    (22, true, 101, 6077, 0),
    (23, false, 1, 6233, 10029),
    (30, true, 89, 6085, 0),
    (37, false, 57, 6065, 0),
    (31, false, 73, 6153, 0),
    (32, false, 113, 6089, 0),
    (33, false, 17, 6025, 0),
    (34, true, 101, 6077, 0),
    (24, false, 1, 6233, 10029),
    (18, false, 1, 6249, 10029),
    (19, false, 9, 6065, 0),
    (25, true, 21, 6093, 0),
    (26, true, 37, 6109, 0),
    (27, false, 17, 6073, 0),
    (28, false, 113, 6057, 0),
    (29, false, 73, 6065, 0),
    (60, false, 1, 6249, 10029),
    (35, false, 17, 6169, 0),
    (36, false, 17, 6169, 0),
    (53, false, 17, 6169, 0),
    (40, false, 73, 6105, 0),
    (41, true, 77, 6093, 0),
    (42, true, 101, 6077, 0),
    (52, true, 101, 6077, 0),
    (43, false, 1, 6233, 10029),
    (50, false, 57, 6025, 0),
    (51, false, 89, 6153, 0),
    (107, false, 113, 6113, 0),
    (108, false, 49, 6121, 10001),
    (109, false, 57, 6121, 0),
    (133, false, 33, 6177, 10101),
    (134, false, 113, 6113, 10089),
    (140, false, 49, 6121, 10001),
    (141, false, 57, 6121, 0),
    (142, false, 113, 6113, 0),
    (143, false, 33, 6177, 0),
    (144, false, 9, 6249, 0),
    (145, false, 9, 6121, 0),
    (146, true, 29, 6085, 0),
    (147, false, 73, 6249, 10001),
    (148, false, 1, 6033, 10089),
    (149, true, 45, 6237, 0),
];

const SHADOW: usize = 0;
const SHOES: usize = 1;
const HANDS: usize = 2;
const TROUSERS: usize = 3;
const SHIRT: usize = 4;
const FACE: usize = 5;
const HAIR: usize = 6;
const HAT: usize = 7;
// potongan: (jenis, nomor potongan, x, y); urutan = urutan gambar
const MALE: [(usize, i64, i64, i64); 10] = [(SHADOW, 0, 0, -6), (SHOES, 1, -6, -13), (SHOES, 2, 4, -12), (HANDS, 4, -9, -30), (TROUSERS, 0, -3, -24),
    (SHIRT, 0, -2, -36), (HANDS, 3, 7, -28), (FACE, 0, -2, -50), (HAIR, 0, -2, -51), (HAT, 0, -1, -57)];
const FEMALE: [(usize, i64, i64, i64); 10] = [(SHADOW, 0, -1, -7), (HANDS, 4, -8, -26), (SHOES, 0, -5, -16), (SHOES, 1, 2, -12), (TROUSERS, 0, -1, -23),
    (SHIRT, 0, -3, -33), (FACE, 0, -1, -47), (HAIR, 0, 0, -47), (HANDS, 3, 6, -27), (HAT, 0, 0, -53)];

/// Format GameSprite.fromBytes: daftar gambar, 2 frame, animasi 0 (diam) dan 2 (jalan).
pub fn data(npc: i64) -> Option<Vec<u8>> {
    if let Some(&(_, piece, _)) = ELDERS.iter().find(|e| e.0 == npc) {
        let mut b = Out::default();
        b.b(1).b(0).s(piece); // satu gambar utuh
        b.b(2);
        for breath in [0, 1] {
            b.b(1).b(0).b(0).b(-ELDER_W / 2).b(breath - 55).b(0);
        }
        animations(&mut b);
        return Some(b.buf);
    }
    let &(_, female, hair, shirt, hat) = LOOKS.iter().find(|l| l.0 == npc)?;
    let sex = |male: i64, woman: i64| if female { woman } else { male };
    let mut images = vec![11001, sex(3001, 3005), sex(2001, 2005), shirt + 1000, shirt, sex(1001, 1005), hair];
    if hat > 0 {
        images.push(hat);
    }
    let mut b = Out::default();
    b.b(images.len() as i64);
    for (i, id) in images.iter().enumerate() {
        b.b(i as i64).s(*id);
    }
    let parts: Vec<_> = (if female { FEMALE } else { MALE }).into_iter().filter(|p| p.0 < images.len()).collect();
    b.b(2);
    for breath in [0, 1] {
        b.b(parts.len() as i64);
        for &(kind, piece, x, y) in &parts {
            let still = matches!(kind, SHADOW | SHOES | TROUSERS); // tidak ikut bergerak saat bernapas
            b.b(kind as i64).b(piece).b(x).b(y + if still { 0 } else { breath }).b(0);
        }
    }
    animations(&mut b);
    Some(b.buf)
}

fn animations(b: &mut Out) {
    b.b(2);
    for animation in [0, 2] {
        b.b(2).b(0).b(animation).b(0xFF).b(0).b(5).b(1).b(5);
    }
}

/// Balasan 10520.
pub fn reply(p: &mut In) -> Result<Out> {
    let mut found: Vec<(i64, Vec<u8>)> = Vec::new();
    for _ in 0..p.byte()? {
        let id = p.short()?;
        if let Some(data) = data(id - BASE).filter(|_| !found.iter().any(|f| f.0 == id)) {
            found.push((id, data));
        }
    }
    let mut b = Out::default();
    b.b(found.len() as i64);
    for (id, data) in &found {
        b.s(*id).s(data.len() as i64).raw(data);
    }
    // gambar tambahan: ID, lalu susunan potongan (.fr) dan PNG-nya
    let extra: Vec<_> = ELDERS.iter().filter(|e| found.iter().any(|f| f.0 == BASE + e.0)).collect();
    b.b(extra.len() as i64);
    for (_, piece, png) in extra {
        let mut fr = Out::default();
        fr.b(1).b(0).b(0).b(0).b(ELDER_W).b(ELDER_H);
        b.s(*piece).s(fr.buf.len() as i64).raw(&fr.buf).s(png.len() as i64).raw(png);
    }
    let mut out = Out::new(10520);
    out.b(0).block(&gzip(&b.buf)); // 0 = format biasa
    Ok(out)
}
