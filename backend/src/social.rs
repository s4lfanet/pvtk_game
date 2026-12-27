//! Pemain lain di peta, gerak, dan chat.
use crate::{db::Actor, net::Link, packet::Out};
use indexmap::IndexMap;
use std::{collections::HashSet, time::Instant};

struct Player { link: Link, actor: Actor, chat_at: Option<Instant>, pet: Option<(String, i64)>, blocked: HashSet<i64> }
#[derive(Default)]
pub struct Social(IndexMap<u64, Player>); // koneksi => pemain di dunia

/// Model.fromBytes + pet, mercenary, remark, enchant, ikon pet.
fn appear(p: &Player) -> Out {
    let (a, mut out) = (&p.actor, Out::new(10501));
    out.b(0).i(a.id).t(&a.name).t("").t("").b(a.level).b(0).i(a.icon[0]).i(a.icon[1]).i(a.icon[2])
        .i(0).i(0).b(0) // setting, status, mode
        .i(-1) // tanpa negara
        .b(a.gx).b(a.gy).b(0);
    match &p.pet {
        Some((name, look)) => out.b(1).t(name).i(*look),
        None => out.b(-1),
    };
    out.b(0).t("").i(0).s(0);
    out
}
fn message(kind: u16, id: i64, name: &str, flag: i64, text: &str) -> Out {
    let mut out = Out::new(kind);
    out.b(1).i(id).t(name).s(flag).t(text).b(0).t("");
    out
}

impl Social {
    pub fn join(&mut self, link: &Link, actor: Actor, pet: Option<(String, i64)>) {
        if self.0.contains_key(&link.id) {
            return;
        }
        // karakter yang sama dari koneksi lama: keluarkan dulu
        let old: Vec<u64> = self.0.iter().filter(|(_, p)| p.actor.id == actor.id).map(|(id, _)| *id).collect();
        for id in old {
            self.leave(id);
        }
        let me = Player { link: link.clone(), actor, chat_at: None, pet, blocked: HashSet::new() };
        for other in self.0.values().filter(|o| o.actor.map == me.actor.map) {
            link.send(&appear(other));
            other.link.send(&appear(&me));
        }
        self.0.insert(link.id, me);
    }
    /// Koneksi pemain yang sedang online.
    pub fn link(&self, actor: i64) -> Option<&Link> {
        self.0.values().find(|p| p.actor.id == actor).map(|p| &p.link)
    }
    /// Semua pemain yang sedang online.
    pub fn online(&self) -> impl Iterator<Item = &Actor> {
        self.0.values().map(|p| &p.actor)
    }
    /// Pesan sistem di chat dunia; flag 8192 membuat klien menampilkannya tanpa nama. @return jumlah penerima
    pub fn announce(&self, text: &str) -> usize {
        let out = message(13510, 0, "", 8192, text);
        for p in self.0.values() {
            p.link.send(&out);
        }
        self.0.len()
    }
    /// Pemain yang chat-nya tidak diteruskan ke `actor`.
    pub fn set_blocked(&mut self, actor: i64, blocked: HashSet<i64>) {
        if let Some(p) = self.0.values_mut().find(|p| p.actor.id == actor) {
            p.blocked = blocked;
        }
    }
    pub fn leave(&mut self, id: u64) {
        let Some(me) = self.0.shift_remove(&id) else { return };
        let mut out = Out::new(10502);
        out.i(me.actor.id);
        for other in self.0.values().filter(|o| o.actor.map == me.actor.map) {
            other.link.send(&out);
        }
    }
    fn redraw(&self, id: u64) {
        let Some(me) = self.0.get(&id) else { return };
        for (_, other) in self.0.iter().filter(|(k, o)| **k != id && o.actor.map == me.actor.map) {
            other.link.send(&appear(me));
        }
    }
    /// Perlengkapan berganti: pakai kode penampilan baru.
    pub fn dressed(&mut self, id: u64, actor: Actor) {
        if let Some(me) = self.0.get_mut(&id) {
            me.actor = actor;
            self.redraw(id);
        }
    }
    /// Pet dipasang atau diistirahatkan: gambar ulang pemain ini di layar pemain lain.
    pub fn pet_changed(&mut self, id: u64, pet: Option<(String, i64)>) {
        if let Some(me) = self.0.get_mut(&id) {
            me.pet = pet;
            self.redraw(id);
        }
    }
    pub fn moved(&mut self, id: u64, x: i64, y: i64) {
        if let Some(me) = self.0.get_mut(&id) {
            (me.actor.gx, me.actor.gy) = (x, y);
        }
    }
    /// Balasan polling posisi (10505).
    pub fn positions(&self, id: u64) -> Option<Out> {
        let me = self.0.get(&id)?;
        let others: Vec<_> = self.0.iter().filter(|(k, o)| **k != id && o.actor.map == me.actor.map).map(|(_, o)| &o.actor).collect();
        if others.is_empty() {
            return None;
        }
        let mut out = Out::new(10505);
        out.s(others.len() as i64);
        for a in others {
            out.i(a.id).b(a.gx).b(a.gy).b(0);
        }
        Some(out)
    }
    /// Saluran: 1 dunia, 2 peta, 5 pribadi. Saluran negara/tim/aliansi belum ada.
    pub fn chat(&mut self, id: u64, channel: i64, text: &str, target: i64) {
        let text: String = text.trim().chars().take(80).collect();
        let Some(me) = self.0.get_mut(&id) else { return };
        if text.is_empty() || me.chat_at.is_some_and(|t| t.elapsed().as_secs_f64() < 1.0) {
            return;
        }
        me.chat_at = Some(Instant::now());
        let me = &self.0[&id];
        let flag = if me.actor.sex == 1 { 16 } else { 0 };
        match channel {
            1 | 2 => {
                let out = message(if channel == 1 { 13510 } else { 13511 }, me.actor.id, &me.actor.name, flag, &text);
                for p in self.0.values().filter(|p| (channel == 1 || p.actor.map == me.actor.map) && !p.blocked.contains(&me.actor.id)) {
                    p.link.send(&out);
                }
            }
            5 => {
                for p in self.0.values().filter(|p| p.actor.id == target && !p.blocked.contains(&me.actor.id)) {
                    p.link.send(&message(13514, me.actor.id, &me.actor.name, flag, &text));
                    me.link.send(&message(13514, target, &p.actor.name, flag | 2, &text));
                }
            }
            _ => {}
        }
    }
}
