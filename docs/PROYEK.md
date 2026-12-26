# Proyek PVTK private server

## Tujuan
Memainkan PVTK di server buatan sendiri (VPS Ubuntu, x86_64) bersama teman dekat, semirip mungkin dengan aslinya, dengan isi (quest, item, skill, dungeon, dll.) yang bisa diatur dari panel web berikon sesuai APK.

## Asal game
- Klien yang dipakai: PVTK English v35.2 (terjemahan dari versi Vietnam), MIDlet J2ME di atas emulasi Android.
- Game aslinya dari Tiongkok: 世界OL / TWOL. Pemilik ingin alur awal (pembuatan karakter, tutorial) mengikuti versi Tiongkok.
- APK Tiongkok sudah dilihat, tetapi proteksinya tidak dibongkar; server ini melayani protokol klien Vietnam/Inggris.

## Status (server 1.5.0)

- 1.5.0: tampilan panel baru (lihat `docs/DESIGN.md`).


- 1.4.0: tunggangan, perlengkapan, dan pet tambahan; daftar database di panel dirancang ulang; login admin bertahan 30 hari; ganti password dari panel. Barang dan pet baru belum dicoba di HP.

- 1.3.4: misi awal memberi senjata, wajib dipakai, dan wajib belajar 1 skill. Belum dicoba di HP.

- 1.3.3: NPC pembantu hanya di quest tertentu dan di bawah level 10.

- 1.3.2: perbaikan NPC pembantu (lihat AGENTS.md). Belum dikonfirmasi di HP apakah pembantu tampil di battle.

- 1.3.1: awal faksi dipisah. Timur mulai di Shushan, Barat di desa. Karakter lama tidak dipindahkan.

- 1.3.0: CP (rumus buatan sendiri), jalan otomatis ke NPC penerima saat quest buruan terpenuhi, quest 222-247 (buatan sendiri). Lolos uji otomatis, belum dicoba di HP.
Sudah ada:
- Akun, karakter, mode tamu; peta, gerak, pemain lain, chat
- Battle lokal, EXP, level, barang jatuhan, dungeon dengan jatah harian
- Quest dan auto-jalan, toko beli/jual, perlengkapan, skill (belajar, turunkan, lupakan)
- Pet: telur, pasang, ganti nama, tiket EXP, batu potensi/pemurni, skill pet
- Surat (silver, barang, tagihan), teman/blokir, lihat pemain, peringkat, gudang, bantuan
- Panel admin HTTPS: data game, pemain, setelan, gambar
- Isi dan pesan dalam game berbahasa Inggris
- Potret pet: server mengirim nomor potret; gambarnya ditanam ke APK oleh `patch-apk.sh` (`alat/buat-potret.py`, `potret/`), karena klien tidak pernah mengunduhnya

Belum ada (dijawab "belum tersedia"):
- Party, PK dan battle remote (perlu simulasi battle di server)
- Evolusi dan gabung pet
- Upgrade, permata, dan set perlengkapan
- Negara/aliansi, arena, escort, mercenary, achievement, aktivitas harian, kios pemain

## Kekurangan yang diketahui
- Battle dihitung di HP pemain; server hanya memeriksa dasar, jadi bisa dicurangi.
- Lalu lintas game tidak terenkripsi: pakai password khusus.
- Tata peta, urutan quest, kalimat, dan angka monster sebagian besar buatan sendiri. Nama NPC/peta dan sebagian hadiah quest dari teks APK.
- `README.md` di akar masih menyebut server PHP; yang aktif adalah Rust.
- Build APK menolak jalan di repo publik. Keystore disimpan di repo pada build pertama, jadi repo harus private dulu.

## Ide lanjutan
1. Coba fitur 1.1.0 di HP, perbaiki dari `journalctl -u pvtk -n 50`.
2. Upgrade/permata perlengkapan.
3. Evolusi dan gabung pet.
4. Party, lalu battle remote.
