//! Format kabel PVTK: [u16 panjang total][u16 tipe][payload], big-endian, string UTF-16BE dengan panjang u24.
use anyhow::{Result, anyhow, bail};

pub struct In<'a> {
    pub kind: u16,
    data: &'a [u8],
    pos: usize,
}

impl<'a> In<'a> {
    pub fn new(kind: u16, data: &'a [u8]) -> Self {
        Self { kind, data, pos: 0 }
    }
    fn take(&mut self, n: usize) -> Result<&'a [u8]> {
        let part = self.data.get(self.pos..self.pos + n).ok_or_else(|| anyhow!("Paket {} terlalu pendek", self.kind))?;
        self.pos += n;
        Ok(part)
    }
    fn uint(&mut self, n: usize) -> Result<i64> {
        Ok(self.take(n)?.iter().fold(0, |v, b| (v << 8) | *b as i64))
    }
    pub fn byte(&mut self) -> Result<i64> {
        self.uint(1)
    }
    pub fn short(&mut self) -> Result<i64> {
        self.uint(2)
    }
    pub fn int(&mut self) -> Result<i64> {
        Ok(self.uint(4)? as i32 as i64)
    }
    pub fn long(&mut self) -> Result<i64> {
        self.uint(8)
    }
    pub fn str(&mut self) -> Result<String> {
        let n = self.uint(3)? as usize;
        let units: Vec<u16> = self.take(n * 2)?.chunks(2).map(|c| u16::from_be_bytes([c[0], c[1]])).collect();
        Ok(String::from_utf16_lossy(&units))
    }
}

/// Penulis paket. Nama fungsi pendek karena dipakai berantai: b = byte, s = short, i = int, l = long, t = teks, utf = teks untuk DataInputStream.
#[derive(Clone, Default)]
pub struct Out {
    pub kind: u16,
    pub buf: Vec<u8>,
}

impl Out {
    pub fn new(kind: u16) -> Self {
        Self { kind, buf: Vec::new() }
    }
    /// Penolakan yang ditampilkan klien.
    pub fn fail(kind: u16, why: impl AsRef<str>) -> Self {
        Self::refuse(kind, -1, why)
    }
    pub fn refuse(kind: u16, code: i64, why: impl AsRef<str>) -> Self {
        let mut o = Self::new(kind);
        o.b(code).t(why.as_ref());
        o
    }
    pub fn b(&mut self, v: i64) -> &mut Self {
        self.buf.push(v as u8);
        self
    }
    pub fn s(&mut self, v: i64) -> &mut Self {
        self.buf.extend((v as u16).to_be_bytes());
        self
    }
    pub fn i(&mut self, v: i64) -> &mut Self {
        self.buf.extend((v as u32).to_be_bytes());
        self
    }
    pub fn l(&mut self, v: i64) -> &mut Self {
        self.buf.extend(v.to_be_bytes());
        self
    }
    pub fn t(&mut self, s: &str) -> &mut Self {
        let units: Vec<u16> = s.encode_utf16().collect();
        self.buf.extend(&(units.len() as u32).to_be_bytes()[1..]);
        for u in units {
            self.buf.extend(u.to_be_bytes());
        }
        self
    }
    pub fn utf(&mut self, s: &str) -> &mut Self {
        self.s(s.len() as i64);
        self.buf.extend(s.as_bytes());
        self
    }
    pub fn raw(&mut self, data: &[u8]) -> &mut Self {
        self.buf.extend(data);
        self
    }
    /// Blok byte dengan panjang u24 di depan.
    pub fn block(&mut self, data: &[u8]) -> &mut Self {
        self.buf.extend(&(data.len() as u32).to_be_bytes()[1..]);
        self.raw(data)
    }
    pub fn encode(&self) -> Result<Vec<u8>> {
        let len = self.buf.len() + 4;
        if len > 0xFFFF {
            bail!("Paket {} melebihi 65535 byte", self.kind);
        }
        let mut out = Vec::with_capacity(len);
        out.extend((len as u16).to_be_bytes());
        out.extend(self.kind.to_be_bytes());
        out.extend(&self.buf);
        Ok(out)
    }
}

pub fn gzip(data: &[u8]) -> Vec<u8> {
    use std::io::Write;
    let mut z = flate2::write::GzEncoder::new(Vec::new(), flate2::Compression::default());
    z.write_all(data).expect("menulis ke memori");
    z.finish().expect("menulis ke memori")
}
