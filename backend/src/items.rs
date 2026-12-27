//! Barang dan tas. Aturan slot meniru klien (core/PlayerBag.java): tumpuk dulu, lalu slot kosong terkecil.
use crate::{Core, data::{Data, Item}, db, gear, packet::Out};
use anyhow::Result;
use std::{collections::HashSet, ops::Range};

pub const GENERAL_SHOP: i64 = 1; // toko: 1 ramuan, 2 senjata, 3 baju, 4 pet
pub const PET_SHOP: i64 = 4;
pub const FIRST_SLOT: i64 = 30; // PlayerBag.BAG_START
const SLOTS: i64 = 60; // 2 tas x 30, sama dengan klien
pub const BAG: Range<i64> = FIRST_SLOT..FIRST_SLOT + SLOTS;
pub const STORE_SIZE: i64 = 30;
const STORE: Range<i64> = 90..90 + STORE_SIZE; // gudang pribadi
pub const KIND_USE: i64 = 27; // ITEM_TYPE_ANYTIME_USE
pub const CHEST: i64 = 100; // Item.isChestItem di klien: dipakai dengan waitType 4
pub const PET_EGG: i64 = 109; // power telur pet; nilainya = jenis pet
pub const EXP_TICKET: i64 = 118;
pub const PURIFY_STONE: i64 = 40004; // ID yang dikenal klien
pub const POTENTIAL_STONE: i64 = 40020;

#[derive(Clone, Copy)]
pub struct Stack { pub slot: i64, pub id: i64, pub count: i64 }

/// Item.fromBytesAtts2 untuk barang pakai (kelas 4) atau perlengkapan.
pub fn write_attributes(p: &mut Out, d: &Data, id: i64) {
    if let Some(g) = d.equip.get(&id) {
        return gear::write_attributes(p, id, g);
    }
    let unknown = Item { name: "?".into(), info: String::new(), icon: 35, price: 0, power: 0, value: 0, grade: 0, stack: 1, shop: 0, contents: vec![] };
    let i = d.item.get(&id).unwrap_or(&unknown);
    p.b(KIND_USE).s(id).t(&i.name).b(i.icon).t(&i.info)
        .b(i.grade).b(0).b(i.stack) // kualitas, ikat, tumpukan
        .b(1).s(0).b(0) // level minimum, masa berlaku, daya tahan
        .i(i.price / 4).b(0).b(0) // harga jual, ronde, area
        .b(i.power).s(i.value).b(0).s(0).b(0); // syarat VIP
}
/// Item.fromBytes.
pub fn write_item(p: &mut Out, d: &Data, item: Stack) {
    p.s(item.count).s(if d.equip.contains_key(&item.id) { 200 } else { 0 }).b(0).b(0).s(0).s(item.slot).b(0);
    write_attributes(p, d, item.id);
}
/// Barang hadiah di balasan battle dan quest: baru, jumlah, slot (dihitung klien).
pub fn write_gift(p: &mut Out, d: &Data, id: i64) {
    p.b(1).b(1).b(0);
    write_item(p, d, Stack { slot: 0, id, count: 1 });
}
/// Barang di sebuah toko; perlengkapan hanya yang cocok untuk kelas ini, diurutkan menurut level.
pub fn sold(d: &Data, shop: i64, job: i64) -> Vec<(i64, &Item)> {
    let mut list: Vec<_> = d.goods.iter().filter(|(id, i)| i.shop == shop && d.equip.get(*id).is_none_or(|g| gear::fits(g, job))).map(|(id, i)| (*id, i)).collect();
    list.sort_by_key(|(id, i)| (d.equip.get(id).map_or(0, |g| g.level), i.power, i.price));
    list
}
pub fn write_shop(p: &mut Out, d: &Data, shop: i64, job: i64) {
    let sold = sold(d, shop, job);
    p.b(0).b(sold.len() as i64); // hasil, jumlah
    for (id, item) in sold {
        write_attributes(p, d, id);
        p.i(0).i(0).i(item.price) // harga: hanya silver
            .b(0).s(0).s(0).b(0); // status, maxBuy, allCount, label
    }
}

impl Core<'_> {
    pub fn stacks(self, actor: i64) -> Result<Vec<Stack>> {
        db::list(self.db, "SELECT slot, item_id, qty FROM items WHERE actor_id=? ORDER BY slot", [actor], |r| Ok(Stack { slot: r.get(0)?, id: r.get(1)?, count: r.get(2)? }))
    }
    pub fn stack(self, actor: i64, slot: i64) -> Result<Option<Stack>> {
        db::one(self.db, "SELECT slot, item_id, qty FROM items WHERE actor_id=? AND slot=?", [actor, slot], |r| Ok(Stack { slot: r.get(0)?, id: r.get(1)?, count: r.get(2)? }))
    }
    /// Daftar isi tas untuk blok data 16.
    pub fn write_bag(self, p: &mut Out, actor: i64) -> Result<()> {
        let (mut stacks, mut pets) = (self.stacks(actor)?, self.pets(actor)?);
        stacks.retain(|s| s.slot < STORE.start); // isi gudang dikirim terpisah
        pets.retain(|p| p.slot < STORE.start);
        p.s((stacks.len() + pets.len()) as i64);
        for s in stacks {
            write_item(p, self.data, s);
        }
        for pet in pets {
            pet.write_item(p, self.data);
        }
        Ok(())
    }
    /// Slot tas kosong terkecil (urutan klien); None bila penuh.
    pub fn free_slot(self, actor: i64) -> Result<Option<i64>> {
        self.free_in(actor, BAG)
    }
    fn free_in(self, actor: i64, mut place: Range<i64>) -> Result<Option<i64>> {
        let used: HashSet<i64> = db::list(self.db, "SELECT slot FROM items WHERE actor_id=?1 UNION SELECT slot FROM pets WHERE actor_id=?1", [actor], |r| r.get(0))?.into_iter().collect();
        Ok(place.find(|s| !used.contains(s)))
    }
    pub fn free_count(self, actor: i64) -> Result<i64> {
        Ok(SLOTS - db::number(self.db, "SELECT (SELECT COUNT(*) FROM items WHERE actor_id=?1 AND slot BETWEEN 30 AND 89) + (SELECT COUNT(*) FROM pets WHERE actor_id=?1 AND slot BETWEEN 30 AND 89)", [actor])?)
    }
    /// Barang sejenis ditumpuk, lalu semua barang dirapatkan ke depan.
    pub fn tidy(self, actor: i64) -> Result<()> {
        let change = self.db.unchecked_transaction()?;
        let rows: Vec<(i64, i64)> = db::list(self.db, "SELECT item_id, SUM(qty) FROM items WHERE actor_id=? AND slot BETWEEN 30 AND 89 GROUP BY item_id ORDER BY MIN(slot)", [actor], |r| Ok((r.get(0)?, r.get(1)?)))?;
        db::run(self.db, "DELETE FROM items WHERE actor_id=? AND slot BETWEEN 30 AND 89", [actor])?;
        for (id, mut left) in rows {
            let stack = self.data.goods.get(&id).map_or(1, |g| g.stack).max(1);
            while left > 0 {
                let Some(free) = self.free_slot(actor)? else { return Ok(()) }; // transaksi dibatalkan, isi tas tetap
                db::run(self.db, "INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)", [actor, free, id, left.min(stack)])?;
                left -= stack;
            }
        }
        Ok(change.commit()?)
    }
    /// Pisahkan tumpukan yang melebihi batas ke slot kosong; versi PHP lama bisa menumpuk perlengkapan.
    pub fn split_stacks(self, actor: i64) -> Result<()> {
        for s in self.stacks(actor)? {
            let limit = self.data.goods.get(&s.id).map_or(s.count, |g| g.stack).max(1);
            let mut left = s.count - limit;
            while left > 0 && let Some(free) = self.free_slot(actor)? {
                let part = left.min(limit);
                db::run(self.db, "INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)", [actor, free, s.id, part])?;
                db::run(self.db, "UPDATE items SET qty=qty-? WHERE actor_id=? AND slot=?", [part, actor, s.slot])?;
                left -= part;
            }
        }
        Ok(())
    }
    /// @return false bila tas penuh
    pub fn add(self, actor: i64, id: i64, count: i64) -> Result<bool> {
        self.add_in(actor, id, count, BAG)
    }
    fn add_in(self, actor: i64, id: i64, count: i64, place: Range<i64>) -> Result<bool> {
        let Some(good) = self.data.goods.get(&id) else { return Ok(false) };
        let same = db::one(self.db, "SELECT slot FROM items WHERE actor_id=? AND item_id=? AND qty+?<=? AND slot>=? AND slot<? ORDER BY slot LIMIT 1", [actor, id, count, good.stack, place.start, place.end], |r| r.get::<_, i64>(0))?;
        if let Some(slot) = same {
            db::run(self.db, "UPDATE items SET qty=qty+? WHERE actor_id=? AND slot=?", [count, actor, slot])?;
            return Ok(true);
        }
        let Some(free) = self.free_in(actor, place)? else { return Ok(false) };
        db::run(self.db, "INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)", [actor, free, id, count])?;
        Ok(true)
    }
    /// 12017: isi gudang pribadi.
    pub fn store_list(self, actor: i64) -> Result<Out> {
        let (stacks, pets) = (self.stacks(actor)?, self.pets(actor)?);
        let (stacks, pets): (Vec<_>, Vec<_>) = (stacks.into_iter().filter(|s| STORE.contains(&s.slot)).collect(), pets.into_iter().filter(|p| STORE.contains(&p.slot)).collect());
        let mut out = Out::new(12017);
        out.b(0).b((stacks.len() + pets.len()) as i64);
        for s in stacks {
            write_item(&mut out, self.data, s);
        }
        for pet in pets {
            pet.write_item(&mut out, self.data);
        }
        Ok(out)
    }
    /// 12018: 0 ambil dari gudang, 1 simpan ke gudang. Pilihan slot tujuan sama dengan klien.
    pub fn store_move(self, actor: i64, put: bool, slot: i64) -> Result<bool> {
        let (from, to) = if put { (BAG, STORE) } else { (STORE, BAG) };
        if !from.contains(&slot) {
            return Ok(false);
        }
        if self.pet(actor, slot)?.is_some() {
            let Some(free) = self.free_in(actor, to)? else { return Ok(false) };
            return Ok(db::run(self.db, "UPDATE pets SET slot=? WHERE actor_id=? AND slot=?", [free, actor, slot])? > 0);
        }
        let Some(s) = self.stack(actor, slot)? else { return Ok(false) };
        let change = self.db.unchecked_transaction()?;
        let done = self.remove(actor, slot, s.count)? && self.add_in(actor, s.id, s.count, to)?;
        if done {
            change.commit()?;
        }
        Ok(done)
    }
    pub fn remove(self, actor: i64, slot: i64, count: i64) -> Result<bool> {
        let Some(s) = self.stack(actor, slot)?.filter(|s| (1..=s.count).contains(&count)) else { return Ok(false) };
        if count == s.count {
            db::run(self.db, "DELETE FROM items WHERE actor_id=? AND slot=?", [actor, slot])?;
        } else {
            db::run(self.db, "UPDATE items SET qty=qty-? WHERE actor_id=? AND slot=?", [count, actor, slot])?;
        }
        Ok(true)
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    #[test]
    fn stacks_respect_their_limit() {
        let db = db::open(":memory:").unwrap();
        let data = Data::load(&db).unwrap();
        let core = Core { db: &db, data: &data };
        db::run(&db, "INSERT INTO items VALUES(1,8,45101,3)", []).unwrap(); // tumpukan salah dari versi lama
        core.split_stacks(1).unwrap();
        assert!(core.add(1, 45101, 1).unwrap() && core.add(1, 1, 98).unwrap() && core.add(1, 1, 1).unwrap() && core.add(1, 1, 5).unwrap());
        let list: Vec<_> = core.stacks(1).unwrap().iter().map(|s| (s.slot, s.id, s.count)).collect();
        assert_eq!(list, [(8, 45101, 1), (30, 45101, 1), (31, 45101, 1), (32, 45101, 1), (33, 1, 99), (34, 1, 5)]);
    }
}
