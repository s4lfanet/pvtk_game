# Catatan protokol (dari analisis klien sendiri)

## Bingkai
TCP 30000 (cadangan HTTP `/A?`). `[u16 panjang total][u16 tipe][payload]`, big-endian.
String = u24 jumlah karakter + UTF-16BE. Byte array = u24 panjang + isi. Penulis/pembaca: `backend/src/packet.rs`.

## Balasan
- Klien menunggu balasan bertipe sama (maks 90 detik). Tipe 5 (byte, string) menampilkan peringatan.
- Balasan generik: byte hasil; negatif diikuti string error. Sebagian layar memakai int atau short (lihat `backend/src/closed.rs`).
- `getByte` bertanda.

## Battle
Lokal: klien kirim 12501, mensimulasikan sendiri, lalu kirim 12502 (HP/MP awal dan akhir, seed, ID grup, pet, ronde).
Remote (PK, party, grup tertentu): 12503 masuk, 12505 rencana, 12506 polling tiap 5 detik. Belum dibuat.

## Cara memverifikasi format
1. Dekompilasi APK milik sendiri di luar repo (mis. jadx); parser balasan ada di `main/MsgHandler` dan kelas `core/`, `actor/`.
2. Untuk uji ujung-ke-ujung: jalankan kelas klien di JVM biasa dengan stub `android.jar` (semua metode no-op), ganti `MsgHandler.socketConn` dengan soket ke server uji, panggil fungsi `do...Msg`, lalu periksa jumlah byte yang terbaca.

Daftar opcode dan handlernya: `docs/OPCODE.md`.
