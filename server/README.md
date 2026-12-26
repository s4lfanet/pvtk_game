# PVTK private server

> Server sekarang ditulis dalam Rust, lihat `../backend/README.md`. Catatan di bawah tentang isi permainan tetap berlaku; nama berkas `src/*.php` merujuk ke versi lama.

Kebutuhan VPS: Linux x86_64 dengan systemd (Ubuntu atau Debian), port TCP 30000.

    PVTK_IP=192.168.1.10 php server.php
    php tests/smoke.php
    php tests/multi.php

## Pasang di VPS
    sudo ./install.sh <IP-atau-domain-VPS>
    sudo pvtk-akun namateman

Buka juga TCP 30000 di firewall penyedia VPS. Registrasi dari game ditutup secara default.

## APK untuk kamu dan teman
Lihat `../README.md` (build lewat GitHub Actions) atau jalankan `../patch-apk.sh`.

## Uji lokal
    PVTK_OPEN_REGISTER=1 PVTK_IP=127.0.0.1 php server.php
    php tests/smoke.php
    php tests/multi.php

## Status
Sudah: cek versi + pengumuman (PVTK_NOTICE), registrasi, login, mode tamu (bila registrasi dibuka),
daftar server, daftar/buat/hapus/pulihkan karakter, masuk peta contoh, simpan posisi.
Pemain lain terlihat dan bergerak; chat World, Area, dan pribadi.
Reset/cari password dari game dijawab "lewat admin" (pakai adduser.php untuk ganti password).
Monster di desa: Kucing Liar (Lv1), Rubah Hutan (Lv3), Roh Api (Lv5). Sentuh untuk bertarung.
Menang: EXP + uang, level naik (HP/MP ikut naik). Kalah: HP/MP dipulihkan. HP/MP penuh saat masuk dunia.
Atribut awal per kelas (Swordsman, Taoist, Warrior, Mage). Angka monster, EXP, dan atribut buatan sendiri.
Battle dihitung di HP, server hanya cek dasar, jadi bisa dicurangi: hanya untuk teman yang dipercaya.

Semua karakter mulai di Làng Diệu Kỳ (7 quest, urutan mengikuti video TWOL Cina), lalu lewat
NPC Hiên Tỷ (barat daya desa): Swordsman/Taoist ke Điện Đón Khách (6 quest), Warrior/Mage ke
Cổng Làng (5 quest). Tombol Auto-Track jalan.
NPC toko menjual ramuan HP kecil/besar dan MP. Karakter baru mulai dengan 50 silver.

Tata peta, urutan persis quest, kalimat, dan angka monster buatan sendiri (nama NPC dan peta mengikuti teks di APK).
Hanya di server Rust: surat (silver, barang, tagihan), teman dan blokir, lihat pemain lain, peringkat, gudang 30 slot (NPC Penjaga Gudang), lupakan skill, bantuan.
Belum: chat negara/tim/aliansi, party, evolusi dan gabungan pet, set/permata/peningkatan perlengkapan.
Opcode yang belum ditangani tercatat di `journalctl -u pvtk` sebagai [belum diimplementasi].

Untuk pribadi dan teman dekat. Lalu lintas game tidak terenkripsi: pakai password khusus.

## Guru skill, penampilan warga, dan peta awal

- `src/Skills.php`: guru skill di alun-alun desa (Barat: Chiến Sĩ dan Pháp Sư; Timur: Hiệp Khách dan Tu Chân). Naik level = 20 poin skill. Nama skill dari kamus APK; angka daya, MP, dan biaya buatan sendiri.
- `src/Sprites.php`: susunan rambut, baju, dan topi tiap warga (opcode 10520). Gambarnya sudah ada di APK.
- Peta desa dan Điện Đón Khách meniru gaya video TWOL Cina (tebing, air, jembatan); tata letaknya perkiraan karena data peta asli hanya ada di server resmi.

## Peta lanjutan dan pet

- Barat: Fengshu Lin (枫树林) lewat Penjaga Hutan di selatan Cunkou, quest 20-25. Timur: Shenjian Guangchang (神剑广场)
  lewat Murid Shushan di selatan Yingke Dian, quest 26-33.
- Dari teks APK: nama tokoh, jenis dan jumlah buruan, EXP/silver quest 21-23 dan 25-33, posisi Leien Zhanglao dan Xieling Tufu,
  serta telur elang (ID 30100) sebagai hadiah quest 21 dan 28. Buatan sendiri: tata peta, kekuatan monster, kalimat, urutan persis.
- Pet: lihat bagian Pet.

## Panel admin

`https://<IP>:30000` (port yang sama dengan game) atau `https://<IP>:8443`, dipasang oleh install.sh. Server game mengenali browser dari byte pertama (`src/Panel.php`), membuka HTTPS sendiri, lalu meneruskan ke PHP panel di 127.0.0.1:38090. Password ditampilkan sekali saat pemasangan pertama; ganti dengan `sudo pvtk-admin-password`.
Sertifikatnya buatan sendiri, jadi browser memberi peringatan. Isi: pemain dan akun, barang, monster, kelompok, letak monster,
dungeon, quest, skill, NPC, pengali EXP/silver, pengumuman, dan pendaftaran.

- Nilai bawaan tetap di kode (src/); perubahan disimpan di tabel `game_data` dan `settings`, dan tetap ada setelah update.
- Server memuat ulang data dalam 2 detik tanpa dimulai ulang. Data yang tidak konsisten ditolak (`Data::problem`).
- Dungeon memakai bentuk peta yang ada (ID 100-139) dan dimasuki lewat Penjaga Kota di desa. Nama dan level bawaan mengikuti versi Cina;
  monster dan angkanya buatan sendiri.
- Uji: `tests/admin.php`.

Port panel tidak terbuka: `sudo bash buka-port-panel.sh`, atau `sudo bash buka-port-panel.sh <IP>` supaya panel hanya bisa dibuka dari satu IP.

## Perlengkapan

- `src/Gear.php`: 110 senjata, baju, cincin, dan Serigala Putih. Nama dan ikon dari APK; ID asli bila ada di kamus, sisanya 45001-45301.
  Dua puluhan barang memakai angka kartu asli; sisanya dihitung dengan pola yang sama (pertahanan sebanding level). Harga, gambar, dan sebagian
  pembagian level/kelas adalah perkiraan.
- Senjata pertama diberikan otomatis, karena klien mengambil akurasi serangan fisik dari senjata.
- Aturan tempat pakai dan kode penampilan (icon1-3) disalin dari klien, sebab klien tidak menunggu balasan server saat memasang barang.
- Dijual Pandai Besi (senjata, tunggangan) dan Penjahit (baju, cincin) di desa; juga hadiah quest dan jatuhan monster.

## Pet

- `src/Pets.php`: 14 jenis dan 33 skill; keduanya bisa diubah atau ditambah di panel (Jenis pet, Skill pet). Pet baru perlu telur di halaman Barang.
- Skill khas naik sendiri bersama level pet; skill latihan dibeli di Pelatih Pet dengan poin skill pet (10 per level); dua bakat acak dari Batu Potensi.
- Skill menyerang dan menyembuhkan dipakai otomatis tiap ronde, dan bisa dimatikan pemain. Level pet tidak melewati level pemilik.
- Batu Pemurni mengundi ulang pertumbuhan dan bakat lalu mengembalikan pet ke level 1. ID batu (40004, 40020) dan ID telur 30100/30015 asli dari APK.
- Nama telur, peran, dan sebagian nama skill mengikuti teks APK; angka, harga, dan pasangan gambar perkiraan.

## Paket data lanjutan

`src/Library.php`: monster, 11 dungeon (Lv 9-50), 55 quest, set zirah sampai Lv 50, skill lengkap, dan skill pelatih pet per sifat. Isi yang berasal dari teks APK
dan yang buatan sendiri dijelaskan di awal berkas. Quest dungeon diberikan Kapten Tentara Bayaran di desa; sambungan cerita faksi oleh Zhenni (Barat) dan Yan Renying (Timur).
Nomor untuk data baru dari panel: quest 40-149, monster dan kelompok 200-899, skill 1000-1499, perlengkapan 46000-46999.

Pengaturan **EXP mulai level 30** (bawaan 300%) mengalikan EXP pertarungan dan quest untuk karakter level 30 ke atas.

## Tampilan panel dan gambar

- Tampilan panel: React di `panel/`. Hasil jadinya ada di `server/admin/web`, jadi VPS tidak perlu Node. Setelah mengubahnya: `cd panel && npm ci && npm run build`.
- API panel: `server/admin/index.php` (JSON di `/api/...`), pemeriksa isian: `server/admin/fields.php`.
- Gambar item, monster, NPC, efek, dan peta diambil dari APK sendiri: `python3 alat/buat-gambar.py PVTK_English.apk`, lalu unggah `gambar-pvtk.json` lewat **Pengaturan > Gambar dari APK**.
  Berkas itu tidak disimpan di repo.
