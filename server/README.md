# PVTK private server (tahap 5)

Kebutuhan VPS: Ubuntu 22.04+ atau Debian 12+, port TCP 30000.
Kebutuhan: PHP 8.1+ CLI dengan `mbstring` dan `pdo_sqlite`.

    PVTK_IP=192.168.1.10 php server.php
    php tests/smoke.php
    php tests/multi.php

## Pasang di VPS
    sudo ./install.sh <IP-atau-domain-VPS>
    cd /opt/pvtk && sudo -u pvtk PVTK_DB=/var/lib/pvtk/pvtk.sqlite php adduser.php namateman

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
Monster di Desa Awal: Kucing Liar (Lv1), Rubah Hutan (Lv3), Roh Api (Lv5). Sentuh untuk bertarung.
Menang: EXP + uang, level naik (HP/MP ikut naik). Kalah: HP/MP dipulihkan. HP/MP penuh saat masuk dunia.
Atribut awal per kelas (Swordsman, Taoist, Warrior, Mage). Angka monster, EXP, dan atribut buatan sendiri.
Battle dihitung di HP, server hanya cek dasar, jadi bisa dicurangi: hanya untuk teman yang dipercaya.

NPC: Tetua Desa (bicara) dan Pedagang (toko). Ramuan HP kecil/besar dan MP: beli, pakai, jual, buang.
Pemakaian ramuan di battle ikut mengurangi tas. Karakter baru mulai dengan 50 silver.

Parser asli APK sudah membaca data dunia, NPC, toko, tas, dan monster tanpa sisa byte.
Layar hadiah battle dan tampilan sprite belum bisa diuji di sini. Belum dicoba di HP sama sekali.
Belum: chat negara/tim/aliansi, skill, perlengkapan, quest, party, pembagian poin atribut.
Opcode yang belum ditangani tercatat di `journalctl -u pvtk` sebagai [belum diimplementasi].

Untuk pribadi dan teman dekat. Lalu lintas game tidak terenkripsi: pakai password khusus.
