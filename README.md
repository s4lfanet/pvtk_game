# PVTK private server

Server PHP buatan sendiri untuk main bersama teman, plus workflow build APK.
APK game **tidak** disertakan.

## Server (VPS Ubuntu 22.04+ / Debian 12+, TCP 30000)

    git clone https://github.com/s4lfanet/pvtk_game && cd pvtk_game/server
    sudo bash install.sh IP_VPS

Detail: `server/README.md`. Kalau repo sudah private, `git clone` perlu login GitHub.

## Build APK

1. Ubah repo ke **private**. Workflow menolak jalan di repo publik.
2. Unggah APK ke `apk/PVTK_English.apk`.
3. Settings > Secrets and variables > Actions: buat `KS_PASS` (min 6 karakter).
4. Actions > **Build APK private** > Run workflow > isi IP VPS.
5. Unduh artifact `PVTK_private`, ekstrak, pasang. Hapus dulu APK asli bila sudah terpasang.

Hanya untuk dipakai sendiri dan teman dekat. Jangan sebarkan APK-nya.
