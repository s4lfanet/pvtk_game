//! Surat antar pemain (dengan silver, barang, atau tagihan) dan surat hadiah dari admin.
use crate::{Core, data::Data, db::{self, Actor}, items::{self, Stack}, packet::{In, Out}};
use anyhow::Result;
use rusqlite::{Connection, Row};

// Mail.MAIL_TYPE_*
const SENT: i64 = 1;
const SYSTEM: i64 = 2;
const PLAYER: i64 = 32;
const RETURNED: i64 = 64;
const RECEIPT: i64 = 128;
const MAX_MAILS: i64 = 100;

pub struct Mail {
    pub id: i64, owner: i64, kind: i64, sender: i64, name: String, pub title: String, body: String, at: String, read: bool, silver: i64, ask: i64, items: Vec<(i64, i64)>,
}
/// Isi surat baru.
#[derive(Default)]
pub struct Draft { pub kind: i64, pub sender: i64, pub name: String, pub title: String, pub body: String, pub silver: i64, pub ask: i64, pub items: Vec<(i64, i64)> }

impl Mail {
    const COLUMNS: &str = "id, actor_id, kind, sender, name, title, body, sent_at, read, silver, ask, items";
    fn parse(r: &Row) -> rusqlite::Result<Self> {
        Ok(Self { id: r.get(0)?, owner: r.get(1)?, kind: r.get(2)?, sender: r.get(3)?, name: r.get(4)?, title: r.get(5)?, body: r.get(6)?, at: r.get(7)?, read: r.get(8)?, silver: r.get(9)?,
            ask: r.get(10)?, items: serde_json::from_str(&r.get::<_, String>(11)?).unwrap_or_default() })
    }
    fn load(db: &Connection, id: i64) -> Result<Option<Self>> {
        db::one(db, &format!("SELECT {} FROM mails WHERE id=?", Self::COLUMNS), [id], Self::parse)
    }
    fn holds(&self) -> bool {
        self.silver > 0 || self.ask > 0 || !self.items.is_empty()
    }
    /// 1 teks, 2 berisi barang, 3 tagihan; +3 bila sudah dibaca.
    fn status(&self) -> i64 {
        (if self.ask > 0 { 3 } else if self.holds() { 2 } else { 1 }) + if self.read { 3 } else { 0 }
    }
    fn stack(&self, slot: i64) -> Option<Stack> {
        let (id, count) = *self.items.get(usize::try_from(slot).ok()?)?;
        Some(Stack { slot, id, count })
    }
    /// Mail.fromBytes
    fn write(&self, out: &mut Out, d: &Data) {
        out.b(0).i(self.sender).i(self.kind).b(0).t(&self.body).t(&self.at).i(0).i(0).i(self.silver).i(0).i(0).i(self.ask).b(self.items.len() as i64);
        for (slot, (id, count)) in self.items.iter().enumerate() {
            let (name, icon, grade) = d.goods.get(id).map_or(("?", 35, 0), |g| (g.name.as_str(), g.icon, g.grade));
            out.s(*id).b(*count).t(name).b(icon).b(grade).b(d.equip.get(id).map_or(items::KIND_USE, |g| g.kind)).s(slot as i64).b(0);
        }
        out.b(0); // tanpa barang pilihan
        if self.kind == SYSTEM {
            out.t(&self.title);
        }
    }
}

/// Simpan surat. @return nomor surat, atau None bila kotak penerima penuh
pub fn deliver(db: &Connection, to: i64, m: &Draft) -> Result<Option<i64>> {
    let count = |sql: &str| db::number(db, sql, [to]);
    if count("SELECT COUNT(*) FROM mails WHERE actor_id=?")? >= MAX_MAILS {
        // surat lama yang sudah dibaca dan kosong boleh dibuang
        db::run(db, "DELETE FROM mails WHERE id=(SELECT id FROM mails WHERE actor_id=? AND read=1 AND silver=0 AND ask=0 AND items='[]' ORDER BY id LIMIT 1)", [to])?;
        if count("SELECT COUNT(*) FROM mails WHERE actor_id=?")? >= MAX_MAILS {
            return Ok(None);
        }
    }
    db::run(db, "INSERT INTO mails(actor_id, kind, sender, name, title, body, sent_at, silver, ask, items) VALUES(?,?,?,?,?,?,strftime('%d/%m %H:%M','now','+7 hours'),?,?,?)",
        (to, m.kind, m.sender, &m.name, &m.title, &m.body, m.silver, m.ask, serde_json::to_string(&m.items)?))?;
    Ok(Some(db.last_insert_rowid()))
}
/// Surat hadiah dari admin.
pub fn gift(body: String, silver: i64, items: Vec<(i64, i64)>) -> Draft {
    Draft { kind: SYSTEM, name: "Admin".into(), title: "Hadiah dari admin".into(), body, silver, items, ..Draft::default() }
}
/// 11014: pemberitahuan surat baru.
pub fn notice(id: i64, title: &str) -> Out {
    let mut out = Out::new(11014);
    out.l(id).t(title);
    out
}
fn ok(kind: u16) -> Out {
    let mut out = Out::new(kind);
    out.b(0);
    out
}

/// Hasil kirim: balasan untuk pengirim, dan pemberitahuan untuk penerima yang sedang online.
pub type Sent = (Out, Option<(i64, Out)>);

impl Core<'_> {
    fn my_mail(self, a: &Actor, id: i64) -> Result<Option<Mail>> {
        Ok(Mail::load(self.db, id)?.filter(|m| m.owner == a.id))
    }
    /// Surat terbaru yang belum dibaca, untuk pemberitahuan saat masuk.
    pub fn unread_mail(self, actor: i64) -> Result<Option<Out>> {
        let mail = db::one(self.db, &format!("SELECT {} FROM mails WHERE actor_id=? AND read=0 ORDER BY id DESC LIMIT 1", Mail::COLUMNS), [actor], Mail::parse)?;
        Ok(mail.map(|m| notice(m.id, if m.title.is_empty() { &m.name } else { &m.title })))
    }
    /// 11007: daftar surat; jenis 1 = kiriman sendiri yang belum diambil penerimanya.
    pub fn mail_list(self, a: &Actor, p: &mut In) -> Result<Out> {
        let (kind, size, page) = (p.byte()?, p.byte()?.clamp(1, 20), p.short()?.max(1));
        let filter = if kind == SENT { "sender=?1 AND kind=32 AND (silver>0 OR ask>0 OR items!='[]') AND ?2" } else { "actor_id=?1 AND (kind & ?2)!=0" };
        let total = db::number(self.db, &format!("SELECT COUNT(*) FROM mails WHERE {filter}"), [a.id, kind])?;
        let list = db::list(self.db, &format!("SELECT {} FROM mails WHERE {filter} ORDER BY id DESC LIMIT ?3 OFFSET ?4", Mail::COLUMNS), [a.id, kind, size, (page - 1) * size], Mail::parse)?;
        let mut out = Out::new(11007);
        out.s(total).b(list.len() as i64);
        for m in list {
            let name = if kind == SENT { self.actor_name(m.owner)? } else { m.name.clone() };
            out.l(m.id).t(&name).b(m.status()).b(!m.title.is_empty() as i64);
            if !m.title.is_empty() {
                out.t(&m.title);
            }
            out.b(0); // tanpa kunci pengaman
        }
        Ok(out)
    }
    pub fn actor_name(self, id: i64) -> Result<String> {
        Ok(db::one(self.db, "SELECT name FROM actors WHERE id=?", [id], |r| r.get(0))?.unwrap_or_else(|| "?".into()))
    }
    /// 11031: jumlah surat belum dibaca: pemain, tugas, uang, sistem, kembalian.
    pub fn mail_counts(self, a: &Actor) -> Result<Out> {
        let mut out = ok(11031);
        for kind in [PLAYER, 8, 4, SYSTEM | 16, RETURNED | RECEIPT] {
            out.b(db::number(self.db, "SELECT COUNT(*) FROM mails WHERE actor_id=? AND read=0 AND (kind & ?)!=0", [a.id, kind])?);
        }
        Ok(out)
    }
    /// 11008
    pub fn mail_detail(self, a: &Actor, id: i64) -> Result<Out> {
        let Some(m) = Mail::load(self.db, id)?.filter(|m| m.owner == a.id || m.sender == a.id) else { return Ok(Out::fail(11008, "Surat tidak ada")) };
        if m.owner == a.id {
            db::run(self.db, "UPDATE mails SET read=1 WHERE id=?", [id])?;
        }
        let mut out = Out::new(11008);
        m.write(&mut out, self.data);
        Ok(out)
    }
    /// 11034: rincian barang di dalam surat.
    pub fn mail_item(self, a: &Actor, id: i64, slot: i64) -> Result<Out> {
        let item = Mail::load(self.db, id)?.filter(|m| m.owner == a.id || m.sender == a.id).and_then(|m| m.stack(slot));
        let Some(item) = item else { return Ok(Out::fail(11034, "Barang tidak ada")) };
        let mut out = ok(11034);
        items::write_item(&mut out, self.data, item);
        out.b(0); // tanpa set
        Ok(out)
    }
    /// 11009. Klien mengurangi silver dan barangnya sendiri setelah berhasil.
    pub fn send_mail(self, a: &Actor, p: &mut In) -> Result<Sent> {
        let fail = |why: &str| Ok((Out::fail(11009, why), None));
        let body: String = p.str()?.trim().chars().take(300).collect();
        let [gold, leaf, silver, ask_gold, ask_leaf, ask] = [p.int()?, p.int()?, p.int()?, p.int()?, p.int()?, p.int()?];
        let mut slots = Vec::new();
        for _ in 0..p.byte()? {
            slots.push(Stack { slot: p.short()?, id: p.int()?, count: p.byte()? });
        }
        let to = if p.byte()? == 1 {
            Actor::load(self.db, p.int()?)?
        } else {
            let id = db::number(self.db, "SELECT id FROM actors WHERE name=?", [p.str()?.trim()])?;
            Actor::load(self.db, id)?
        };
        let Some(to) = to.filter(|t| t.delete_at == 0) else { return fail("Pemain tujuan tidak ditemukan") };
        if to.id == a.id {
            return fail("Tidak bisa mengirim surat ke diri sendiri");
        }
        if gold != 0 || leaf != 0 || ask_gold != 0 || ask_leaf != 0 {
            return fail("Hanya silver yang bisa dikirim");
        }
        if silver < 0 || silver > a.money || !(0..=1_000_000_000).contains(&ask) {
            return fail("Silver tidak cukup");
        }
        if slots.len() > 3 || body.is_empty() && silver == 0 && slots.is_empty() {
            return fail("Isi surat dulu");
        }
        if ask > 0 && silver == 0 && slots.is_empty() {
            return fail("Tagihan harus disertai barang");
        }
        if self.blocks(to.id, a.id)? {
            return fail("Pemain ini tidak menerima suratmu");
        }
        let change = self.db.unchecked_transaction()?;
        for s in &slots {
            let mine = items::BAG.contains(&s.slot) && self.stack(a.id, s.slot)?.is_some_and(|have| have.id == s.id);
            if !mine || !self.remove(a.id, s.slot, s.count)? {
                return fail("Barang ini tidak bisa dikirim"); // termasuk pet; transaksi dibatalkan
            }
        }
        db::run(self.db, "UPDATE actors SET money=money-? WHERE id=?", [silver, a.id])?;
        let draft = Draft { kind: PLAYER, sender: a.id, name: a.name.clone(), title: String::new(), body, silver, ask, items: slots.iter().map(|s| (s.id, s.count)).collect() };
        let Some(id) = deliver(self.db, to.id, &draft)? else { return fail("Kotak surat penerima penuh") };
        change.commit()?;
        Ok((ok(11009), Some((to.id, notice(id, &a.name)))))
    }
    /// 11011: ambil isi surat; suratnya lalu terhapus. Tagihan dibayar ke pengirim lewat surat.
    pub fn claim_mail(self, a: &Actor, id: i64) -> Result<Sent> {
        let fail = |why: &str| Ok((Out::fail(11011, why), None));
        let Some(m) = self.my_mail(a, id)? else { return fail("Surat tidak ada") };
        let money = a.money + m.silver - m.ask;
        if money < 0 {
            return fail("Silver tidak cukup untuk membayar tagihan");
        }
        let change = self.db.unchecked_transaction()?;
        for (item, count) in &m.items {
            if !self.add(a.id, *item, *count)? {
                return fail("Tas penuh"); // transaksi dibatalkan
            }
        }
        db::run(self.db, "UPDATE actors SET money=? WHERE id=?", [money, a.id])?;
        db::run(self.db, "DELETE FROM mails WHERE id=?", [id])?;
        let mut news = None;
        if m.ask > 0 && Actor::load(self.db, m.sender)?.is_some() {
            let paid = Draft { kind: RECEIPT, sender: a.id, name: a.name.clone(), title: format!("Pembayaran dari {}", a.name), body: "Tagihanmu sudah dibayar.".into(), silver: m.ask, ..Draft::default() };
            // kotak penuh: silver langsung diberikan supaya tidak hilang
            match deliver(self.db, m.sender, &paid)? {
                Some(id) => news = Some((m.sender, notice(id, &paid.title))),
                None => { db::run(self.db, "UPDATE actors SET money=money+? WHERE id=?", [m.ask, m.sender])?; }
            }
        }
        change.commit()?;
        let mut out = ok(11011);
        out.i(0).i(0).i(money).b(m.items.len() as i64);
        for (item, count) in &m.items {
            out.b(1).b(*count).b(0);
            items::write_item(&mut out, self.data, Stack { slot: 0, id: *item, count: *count });
        }
        Ok((out, news))
    }
    /// 11012: penerima mengembalikan, atau pengirim menarik kembali kirimannya.
    pub fn return_mail(self, a: &Actor, id: i64) -> Result<Sent> {
        let fail = |why: &str| Ok((Out::fail(11012, why), None));
        let Some(m) = Mail::load(self.db, id)?.filter(|m| m.kind == PLAYER && (m.owner == a.id || m.sender == a.id) && m.holds()) else { return fail("Surat ini tidak bisa dikembalikan") };
        if Actor::load(self.db, m.sender)?.is_none() {
            return fail("Pengirimnya sudah tidak ada");
        }
        let change = self.db.unchecked_transaction()?;
        db::run(self.db, "DELETE FROM mails WHERE id=?", [id])?;
        let name = self.actor_name(m.owner)?;
        let back = Draft { kind: RETURNED, sender: m.owner, title: format!("Kembalian dari {name}"), name, body: m.body, silver: m.silver, ask: 0, items: m.items };
        let Some(new) = deliver(self.db, m.sender, &back)? else { return fail("Kotak surat pengirim penuh") };
        change.commit()?;
        Ok((ok(11012), Some((m.sender, notice(new, &back.title)))))
    }
    /// 11013
    pub fn delete_mail(self, a: &Actor, id: i64) -> Result<Out> {
        let Some(m) = self.my_mail(a, id)? else { return Ok(Out::fail(11013, "Surat tidak ada")) };
        if m.holds() {
            return Ok(Out::fail(11013, "Ambil atau kembalikan isinya dulu"));
        }
        db::run(self.db, "DELETE FROM mails WHERE id=?", [id])?;
        Ok(ok(11013))
    }
}
