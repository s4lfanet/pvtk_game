//! Atribut dan EXP. Peran tiap kelas mengikuti info World OL (CN), tetapi ANGKANYA buatan sendiri. Rumus HP/MP disalin dari klien (actor/Player.java).
use crate::{db::Actor, gear::Bonus};

pub const POINTS_PER_LEVEL: i64 = 3; // terlihat di video: naik level = poin atribut +3
pub const MAX_LEVEL: i64 = 60;

/// STR, CON, AGI, INT, WIS: dasar kelas + poin yang dibagikan.
pub fn attributes(a: &Actor) -> [i64; 5] {
    let base = match a.job {
        1 => [12, 9, 15, 7, 7],
        2 => [7, 14, 8, 9, 12],
        3 => [15, 13, 9, 6, 7],
        4 => [6, 9, 8, 16, 11],
        _ => [10; 5],
    };
    std::array::from_fn(|i| base[i] + a.added[i])
}
/// Poin atribut yang belum dibagikan.
pub fn points(a: &Actor) -> i64 {
    ((a.level - 1) * POINTS_PER_LEVEL - a.added.iter().sum::<i64>()).max(0)
}
pub fn hp_max(a: &Actor, gear: &Bonus) -> i64 {
    let [str, con, ..] = attributes(a);
    (con + gear.get(3)) * 65 / 10 + (str + gear.get(1)) * 3 + 100 + (a.level - 1) * 40 + gear.get(11)
}
pub fn mp_max(a: &Actor, gear: &Bonus) -> i64 {
    let [.., int, wis] = attributes(a);
    (int + gear.get(7)) * 75 / 10 + (wis + gear.get(9)) * 35 / 10 + 50 + (a.level - 1) * 10 + gear.get(13)
}
pub fn exp_max(level: i64) -> i64 {
    40 * level * level + 60
}
/// Hitung naik level. @return (level baru, sisa EXP, jumlah naik)
pub fn grow(mut level: i64, mut exp: i64, limit: i64) -> (i64, i64, i64) {
    let from = level;
    while level < limit && exp >= exp_max(level) {
        exp -= exp_max(level);
        level += 1;
    }
    (level, exp, level - from)
}
