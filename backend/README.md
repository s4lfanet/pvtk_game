# Server PVTK (Rust)

Satu program berisi server game (port 30000) dan panel admin (HTTPS di port yang sama, dan 8443). Database SQLite-nya sama dengan versi PHP lama.

    sudo bash server/install.sh <IP-VPS>     # pasang atau perbarui; database dicadangkan dulu ke /var/lib/pvtk/cadangan
    sudo pvtk-akun <username>                # buat akun atau ganti password pemain
    sudo pvtk-admin-password                 # password panel baru
    journalctl -u pvtk -f                    # log

`install.sh` mengunduh program yang dibangun GitHub Actions (rilis `server-v<versi>`). Setelah mengubah kode, **naikkan `version` di Cargo.toml**, lalu push.

## Isi

| Berkas | Isi |
|---|---|
| `data/bawaan.json` | data bawaan: barang, monster, quest, skill, pet, dungeon, NPC. Perubahan dari panel menimpanya lewat tabel `game_data` |
| `data/formulir.json` | bentuk formulir panel untuk tiap jenis data; urutan kolom = urutan isi baris data |
| `src/net.rs` | koneksi, pengenalan game/HTTPS, batas IP panel |
| `src/game.rs` | penerima semua paket; aturan tiap bagian ada di modulnya (`quests.rs`, `pets.rs`, `gear.rs`, ...) |
| `src/closed.rs` | jawaban untuk fitur yang belum dibuat. Klien membeku sampai 90 detik bila permintaannya tidak dijawab, jadi fitur baru harus dikeluarkan dari daftar ini |
| `src/panel.rs` | API panel dan berkas tampilannya (dari `server/admin/web`) |

## Uji

    cargo test
    PVTK_OPEN_REGISTER=1 PVTK_IP=127.0.0.1 PVTK_DB=/tmp/uji/t.sqlite cargo run     # lalu di folder server: php tests/smoke.php; php tests/multi.php; php tests/fitur.php
    PVTK_PANEL_LOCAL=38090 ...                                                      # panel lewat HTTP di 127.0.0.1, untuk php tests/admin.php dan npm run dev

Setelan lain: `PVTK_PORT`, `PVTK_PANEL_PORT`, `PVTK_NOTICE`, `PVTK_NAME`.

## Versi PHP lama

Kode di `server/src` dan `server/admin/*.php` adalah versi sebelumnya. Masih dipakai oleh skrip uji dan alat gambar, dan sebagai jalan kembali:
`sudo bash server/install-php.sh <IP-VPS>`. Data bawaannya tidak lagi diperbarui; sumber utamanya sekarang `backend/data/bawaan.json`.
