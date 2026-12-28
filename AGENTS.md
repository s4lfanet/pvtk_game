# AGENTS.md

Panduan untuk agent AI (dan orang) yang melanjutkan proyek ini. Baca juga `docs/PROYEK.md` (latar dan status) dan `docs/PROTOKOL.md`.

## Ringkas
Server private game MIDlet "PVTK" (WorldOL, klien APK Vietnam berteks Inggris) untuk dipakai pemilik dan teman dekat. Server aktif ditulis dalam **Rust** (`backend/`), panel admin **React** (`panel/`).

## Komunikasi
- Balas dalam **bahasa Indonesia**, ringkas (pemilik sering membaca di HP).
- Komentar kode, pesan commit, panel admin, dan log server: bahasa Indonesia.
- **Teks yang tampil di dalam game: bahasa Inggris** (klien APK berbahasa Inggris), termasuk isi `backend/data/bawaan.json` dan pesan balasan server.
- Nama monster di daftar `hunts` quest harus sama persis dengan nama monsternya (diuji `cargo test`).
- Preferensi pemilik untuk pemrograman di luar proyek ini: PHP. Untuk backend proyek ini dipilih Rust.

## Peta repo
| Folder | Isi |
|---|---|
| `backend/` | server game + API panel (Rust). Detail: `backend/README.md` |
| `panel/` | sumber panel React/Vite; hasil build masuk `server/admin/web` (ditanam ke binary) |
| `server/` | `install.sh`, skrip bantu, server PHP lama (`src/`), uji (`tests/`) |
| `alat/` | pembuat paket gambar panel dari APK, pembaca rekaman |
| `musik/`, `potret/`, `patch-apk.sh`, `.github/workflows/build-apk.yml` | patch dan build APK (hanya repo private) |

## Perintah
```bash
cd backend && cargo test && cargo build --release
cd panel && npm ci && npm run build          # hanya bila panel diubah; commit hasilnya di server/admin/web

# server uji (folder data terpisah)
export PVTK_DB=/tmp/uji/t.sqlite PVTK_IP=127.0.0.1 PVTK_PANEL_PORT=31443 PVTK_PANEL_LOCAL=38090
PVTK_OPEN_REGISTER=1 backend/target/release/pvtk-server &
cd server && php tests/smoke.php && php tests/multi.php && php tests/fitur.php
# uji panel: database kosong, buat password, jalankan ulang server, lalu
#   backend/target/release/pvtk-server password-panel      (mencetak password)
#   php tests/admin.php <password>
```
`smoke`/`multi`/`fitur` memakai port 30000 dan `fitur.php` menulis langsung ke database `PVTK_DB`. Jangan jalankan uji terhadap database pemain.

## Rilis
1. Naikkan `version` di `backend/Cargo.toml` (dan `Cargo.lock`). Tanpa ini tidak ada rilis baru.
2. Push ke `main`. `.github/workflows/server.yml` menguji, membangun binary musl, membuat rilis `server-v<versi>`.
3. Di VPS: `cd ~/pvtk_game && git pull && cd server && sudo bash install.sh <IP-VPS>` (database dicadangkan otomatis).

Perubahan harus berlaku lewat update itu saja, tanpa langkah manual tambahan di VPS (migrasi tabel ada di `backend/src/db.rs`).

## Aturan yang wajib dijaga
- Setiap opcode yang **ditunggu** klien harus dijawab. Tanpa jawaban, layar game beku sampai 90 detik, dan setelah 3 kali koneksi ditutup. Fitur baru: keluarkan opcode-nya dari `backend/src/closed.rs`, lalu tambahkan di `game.rs` (daftar `IN_WORLD` + `match`).
- Balasan harus persis seperti yang dibaca klien. Cek parser klien (hasil dekompilasi APK milik sendiri) sebelum menulis format.
- Data karakter lama tidak boleh hilang saat update. Nomor karakter harus >= 1001.
- Jumlah per daftar dibaca klien sebagai byte bertanda (maksimal 127).
- Angka dan cerita buatan sendiri harus ditandai begitu; jangan diklaim asli.

## Batasan
- **Jangan** masukkan ke repo (repo publik): APK, aset/gambar/musik game, `gambar-pvtk.json`, keystore, rekaman `.pcap`/`.jsonl`, password, database, kode dekompilasi.
- Jangan meminta password lewat chat.
- Jangan membobol proteksi bot situs, proteksi APK (NetEase), atau enkripsi aset.
- Jangan unduh APK dari mirror pihak ketiga yang tidak tepercaya; pemilik yang mengunduh dan mengirim.
- Rekaman server asli hanya pasif, hanya permainan pemilik sendiri.
- Jangan minta data akun pemain atau berkas internal perusahaan dari pihak lain.

## Status verifikasi
Uji otomatis lolos di 1.5.1. **Belum dikonfirmasi di HP** untuk CP, jalan otomatis ke NPC penerima (10527), dan quest 222-247 (1.3.0). Ikon pet dan teks Inggris 1.2.0 sudah dikonfirmasi.
CP, quest 222-247 (isi celah Lv 10-14 dan antar dungeon) dan semua angkanya buatan sendiri. APK China tidak berisi database item/quest (data game ada di server), jadi tidak ada yang bisa disalin dari sana.
1.3.1: karakter Timur (Swordsman, Taoist) mulai di Shushan (map 3, quest 14 dari Elder); Barat (Warrior, Mage) tetap di desa (quest 1). Dasar: panduan lama menyebut desa pemula kedua faksi berbeda; pembagian desa mana milik siapa adalah kesimpulan dari teks asli, belum pasti.
1.3.2: audit NPC pembantu. Quest 9 (5 Little Imp) tanpa pembantu (teks asli: tidak bisa membantu); grup quest 164 (Timur) dibantu Ziyan, bukan Jenny. Pembantu menempel pada kelompok monster, bukan pada quest.
1.3.3 (menggantikan catatan 1.3.2): pembantu hanya untuk quest 10, 22, 25 (Barat) dan 15, 19 (Timur), hanya di bawah level 10, sampai quest diserahkan (`HELPED_QUESTS` di `quests.rs`). Pemilik mengonfirmasi di HP bahwa pembantu memang tampil di battle.
1.3.4: tutorial perlengkapan dan skill (buatan sendiri): quest 2/14 memberi senjata kelas (karakter baru tidak lagi otomatis memegang senjata), quest 3/15 wajib memakainya (CONDITION_EQUIP_ITEM = 8), quest 13/16 wajib punya 1 skill (diperiksa server). Catatan: ulasan Tencent atas World OL asli menyebut tidak ada panduan skill/pakai perlengkapan; ini permintaan pemilik.
1.4.0: +37 tunggangan (gambar sudah ada di APK; nama & angka buatan sendiri kecuali "Mysterious Mount", "Fierce Tiger Mount", "Adorable Sheep Mount" dari kamus), +28 perlengkapan dari `assets/dict_en.txt` APK (angka diturunkan dari barang sejenis), +16 jenis pet & telur (buatan sendiri). Tampilan di game belum dicoba di HP. Sesi admin disimpan di tabel `admin_sessions` (30 hari), password panel bisa diganti dari Pengaturan.
1.5.0: tampilan panel disusun ulang mengikuti video panel GM kiriman pemilik; aturan desain di `docs/DESIGN.md` (ikuti saat mengubah panel). Ganti password punya halaman sendiri.
1.5.1: peta Guest Hall dirapikan (jalan batu menggantikan bercak tanah, NPC portal tidak tertutup gapura). Belum dicek di HP.
1.5.2: auto-track quest 13/16 mengarah ke guru skill sekelas selagi karakter belum punya skill. Belum dicek di HP.
1.5.3: daftar skill guru mengirim kelas skill (reqJob); sebelumnya 0 sehingga semua skill berlabel "(Overstep rank)". Penyebabnya terbukti dari kode klien (`UIHandler`), tampilannya belum dicek di HP.
1.6.0: halaman panel "Alat GM" (daftar online, pesan sistem di chat lewat 13510 dengan flag 8192, surat hadiah silver/barang ke satu atau semua karakter). Tampilan pesan dan surat di game belum dicek di HP.
1.7.0: quest awal Timur disamakan dengan video kiriman pemilik (menurut pemilik quest awal di video itu asli): musuh 2 ekor (quest 15, 17, 18, 27, 28), hadiah pilihan (kolom baru quest, dikirim sebagai `selectItems`; klien membalas pilihannya di 14503) di quest 15, 18, 19, 27, Husky 400 silver, surat sambutan karakter baru (isi buatan sendiri; peti di tas pada video adalah modifikasi dan tidak ditiru). Dialog ditulis sendiri. Belum dicek di HP. Belum disamakan: faksi Barat di video lanjut ke Shushan setelah desa.
1.8.0: peti hadiah memakai mekanisme asli klien (power 100 = `isChestItem`, waitType 4). Isi peti = kolom baru barang (diatur di panel, maksimal 6). Nama "Newbie Gift Pack" (40048) dan "Novice Gift Pack" (40067) dari kamus APK; isi dan quest pemberinya (surat sambutan, quest 13 dan 19) buatan sendiri, APK tidak memuat isi peti. Belum dicek di HP. Menara = dungeon "Demon Pagoda" 1F-5F (111-115) dengan quest 35-39 dari Sad Guy dan peti 40101-40105. Hadiah online (11108/11109) 10/20/30/60 menit, peti 40106-40109, hitungan diulang tiap masuk dunia. Ikon peti dari APK: 7 kotak kado, 28 peti harta. Semua angka buatan sendiri. Belum ada: Sky Arena (12509-12514, pertarungannya dijalankan server), hadiah keaktifan (14551-14554), event berjadwal.
1.9.0: Guest Hall (map 3) disusun ulang meniru video server asli (serambi bundar, kolam, tangga lumut, jembatan, pelataran); perkiraan dari video, bukan data asli. NPC 31 jadi "Greeter Taoist", posisi NPC dan monster dipindah. Dungeon bertema 3 tetap memakai bentuk lama. Ubin map/1.pd di APK China 2026-08 identik dengan APK English; gambar lainnya terenkripsi NetEase (jangan dibobol). Belum dicek di HP. Desa (map 1) belum diubah.
1.9.1: dari foto HP, peta 1.9.0 berantakan (buih persegi, batu menutupi pemain); tepi peta disederhanakan. NPC 6 (Village Chief) dan 31 (Greeter Taoist) memakai sprite kakek bertongkat buatan sendiri (`alat/buat-kakek.py`), dikirim lewat bagian gambar tambahan balasan 10520 (ID potongan 29001/29005). Ziyan berambut hitam. Belum dicek di HP.
1.10.0 (menggantikan 1.3.1, sebagian 1.7.0 dan 1.8.0): karakter Timur baru lahir di Desa (map 1), menjalani quest desa seperti Barat, lalu ke Guest Hall lewat portal Sister Xuan. Alur disamakan dengan pengamatan agent di versi web pihak ketiga (server modifikasi, karakter langsung level 100; bukan server asli): quest 248 dan 252 (NPC 37) di Desa; Guest Hall 14, 249, 15, 16 (tanpa syarat skill), 18, 250, 251, 19 (quest 17 Yanfeng dihapus, peti di quest 19 dihapus). Dialog ditulis sendiri. Belum ditiru: quest "masuk ke dunia" di portal, quest setelah duel. Jalur Barat belum diamati. Lulus uji, belum dicek di HP.
1.11.0: quest 253 "Into the World" (Village Chief -> Greeter Taoist, faksi Timur) menyambung Desa ke Guest Hall; menerima quest yang penerimanya di peta lain (tanpa buruan) langsung menjalankan karakter (10527 setelah 14502). Guest Hall didekorasi ulang (gugusan batu, pelataran bundar, jembatan papan) meniru pengamatan versi web. Belum dicek di HP.
1.12.0: desa (map 1) didekorasi ulang jadi kota batu seperti yang diamati di versi web (lantai ubin abu-abu, pagar tiang, petak ladang, singa batu, kolam). Kotak terhalang disalin dari bentuk lama (tambah dua kotak singa di (10,6) dan (16,6)); dungeon bertema 1 tetap memakai tampilan lama. Belum dicek di HP.
1.13.0: penampilan NPC dirapikan: gaun pengantin di Taoist Mentor dan Pet Merchant diganti, NPC 54/55 yang belum punya penampilan diisi, penjaga/pedagang/pandai besi/penjaga gudang/penjual pet memakai properti buatan sendiri (`alat/buat-properti.py`). Klien menaruh potongan menurut titik tengahnya (dari kode klien); posisi sprite kakek diperbaiki karena sebelumnya melayang. Gambar baru di APK China terenkripsi NetEase, jadi tidak disalin. Belum dicek di HP.
Versi offline (opsional, `offline/`): server Rust dikompilasi statis untuk ARM (`offline/bangun-server.sh`) lalu ditanam ke APK lewat `OFFLINE=<folder> ./patch-apk.sh <apk> 127.0.0.1` (paket `cmn.phongvan.truyenky.offline`, server hanya mendengarkan 127.0.0.1 lewat `PVTK_BIND`). Uji smoke/multi/fitur lolos di emulasi arm64 dan armv7. Belum dicoba di HP. APK dan binary tidak disimpan di repo.
