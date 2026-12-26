//! Isi menu Bantuan game (16005).
use crate::packet::Out;

const PAGES: [(&str, &str); 7] = [
    ("Mulai bermain", "Ikuti tanda di atas kepala NPC. Tekan nama quest untuk berjalan otomatis ke tujuan. Quest awal memberi EXP, silver, dan perlengkapan."),
    ("Pertarungan", "Mendekati monster memulai pertarungan bergiliran. Kalah tidak mengurangi barang atau EXP; HP dan MP selalu pulih setelahnya."),
    ("Skill", "Guru di desa mengajar skill kelasmu. Tiap naik level memberi 20 poin skill. Skill yang dilupakan mengembalikan poinnya, tetapi silvernya tidak."),
    ("Pet", "Telur pet dijual di Pedagang Pet dan juga didapat dari quest. Buka telurnya di tas, lalu pasang petnya. Batu Pemurni dan Batu Potensi memperbaiki bakatnya."),
    ("Dungeon", "Bicara dengan Penjaga Kota di desa. EXP di dungeon lebih besar, tetapi jatah masuk per hari terbatas."),
    ("Gudang dan surat", "Penjaga Gudang di desa menyimpan sampai 30 barang. Silver dan barang bisa dikirim ke pemain lain lewat surat, juga dengan tagihan yang dibayar saat surat diambil."),
    ("Teman", "Tekan pemain lain untuk menambah teman atau memblokirnya. Chat dan surat dari pemain yang diblokir tidak sampai kepadamu."),
];

/// Hanya ada satu halaman; tiap baris membuka isinya sendiri.
pub fn page() -> Out {
    let mut out = Out::new(16005);
    out.i(0).t("Bantuan").b(PAGES.len() as i64);
    for (i, (title, text)) in PAGES.iter().enumerate() {
        out.i(i as i64 + 1).b(1).t(title).t(text);
    }
    out
}
