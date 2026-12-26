//! Isi menu Bantuan game (16005).
use crate::packet::Out;

const PAGES: [(&str, &str); 7] = [
    ("Getting started", "Follow the marks above NPCs. Tap a quest name to walk there automatically. Early quests give EXP, silver and gear."),
    ("Battles", "Walking into a monster starts a turn-based battle. Losing costs no items or EXP, and HP and MP are restored afterwards."),
    ("Skill", "Mentors in the village teach your class skills. Each level gives 20 skill points. Forgetting a skill returns its points but not the silver."),
    ("Pet", "Pet eggs are sold by the Pet Merchant and given by quests. Open the egg in your bag, then equip the pet. Purify and Potential Stones improve its talents."),
    ("Dungeon", "Talk to the City Guard in the village. Dungeons give more EXP but have a daily entry limit."),
    ("Warehouse and mail", "The Warehouse Keeper stores up to 30 items. Send silver and items to players by mail, optionally with a charge paid on collection."),
    ("Friends", "Tap another player to add or block them. Chat and mail from blocked players will not reach you."),
];

/// Hanya ada satu halaman; tiap baris membuka isinya sendiri.
pub fn page() -> Out {
    let mut out = Out::new(16005);
    out.i(0).t("Help").b(PAGES.len() as i64);
    for (i, (title, text)) in PAGES.iter().enumerate() {
        out.i(i as i64 + 1).b(1).t(title).t(text);
    }
    out
}
