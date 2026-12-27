//! Hadiah waktu online harian (11108 kiriman server, 11109 ambil). Hadiahnya peti, isinya diatur di panel.
//! Tahapan dan waktunya buatan sendiri.
use crate::{Core, db::{self, Actor}, items, packet::Out};
use anyhow::Result;
use std::time::{SystemTime, UNIX_EPOCH};

/// (menit, peti)
pub const STAGES: [(i64, i64); 4] = [(10, 40106), (20, 40107), (30, 40108), (60, 40109)];
const TODAY: &str = "date('now','+7 hours')";

fn now() -> i64 {
    SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |d| d.as_millis() as i64)
}

impl Core<'_> {
    /// (tahap berikutnya, waktu siap dalam milidetik).
    fn online_state(self, actor: i64) -> Result<(usize, i64)> {
        let row = db::one(self.db, &format!("SELECT stage, since FROM online_gifts WHERE actor_id=? AND day={TODAY}"), [actor], |r| Ok((r.get::<_, i64>(0)?, r.get::<_, i64>(1)?)))?;
        let (stage, since) = match row {
            Some(row) => row,
            None => {
                self.restart_online(actor, 0)?;
                (0, now())
            }
        };
        Ok((stage as usize, since + STAGES.get(stage as usize).map_or(0, |s| s.0 * 60_000)))
    }
    fn restart_online(self, actor: i64, stage: i64) -> Result<()> {
        db::run(self.db, &format!("INSERT OR REPLACE INTO online_gifts(actor_id, stage, since, day) VALUES(?,?,?,{TODAY})"), [actor, stage, now()])?;
        Ok(())
    }
    /// Hitungan diulang tiap masuk dunia: waktunya harus online terus. Tahap yang sudah diambil tetap.
    pub fn enter_online(self, actor: i64) -> Result<Out> {
        let (stage, _) = self.online_state(actor)?;
        self.restart_online(actor, stage as i64)?;
        let mut out = Out::new(11108);
        match STAGES.get(stage).filter(|s| self.data.goods.contains_key(&s.1)) {
            Some(&(minutes, chest)) => {
                out.b(1).l(minutes * 60_000).b(1).i(1);
                items::write_attributes(&mut out, self.data, chest);
            }
            None => {
                out.b(0);
            }
        }
        Ok(out)
    }
    pub fn claim_online(self, a: &Actor) -> Result<Out> {
        let (stage, ready) = self.online_state(a.id)?;
        let Some(&(_, chest)) = STAGES.get(stage).filter(|s| self.data.goods.contains_key(&s.1)) else {
            return Ok(Out::fail(11109, "No more online gifts today"));
        };
        let mut out = Out::new(11109);
        if ready > now() {
            out.b(1).l(ready - now());
            return Ok(out);
        }
        if !self.add(a.id, chest, 1)? {
            return Ok(Out::fail(11109, "Your bag is full"));
        }
        self.restart_online(a.id, stage as i64 + 1)?;
        out.b(0).b(1);
        items::write_gift(&mut out, self.data, chest);
        match STAGES.get(stage + 1).filter(|s| self.data.goods.contains_key(&s.1)) {
            Some(&(minutes, next)) => {
                out.i((STAGES.len() - stage - 1) as i64).l(minutes * 60_000).b(1).i(1);
                items::write_attributes(&mut out, self.data, next);
            }
            None => {
                out.i(0);
            }
        }
        Ok(out)
    }
}
