#!/usr/bin/env bash
# Arahkan APK ke VPS. Butuh: python3 + Pillow, java, apktool.jar (env APKTOOL), zipalign, apksigner.
# Pakai: APKTOOL=apktool.jar ./patch-apk.sh PVTK_English.apk <IP-atau-domain>
# Musik latar (opsional): MUSIK=<folder berisi main.mp3, city.mp3, wild.mp3, att.mp3>
set -euo pipefail
APK="${1:?apk}"; HOST="${2:?IP atau domain VPS}"
[[ $HOST =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Host tidak valid"; exit 1; }
W="$(mktemp -d)"; trap 'rm -rf "$W"' EXIT

java -jar "${APKTOOL:?set APKTOOL}" d -q -f -o "$W/app" "$APK"
mapfile -t FILES < <(grep -rlF '"123.30.142.219"' "$W"/app/smali*)
[ "${#FILES[@]}" -gt 0 ] || { echo "IP asli tidak ditemukan"; exit 1; }
sed -i "s/\"123\.30\.142\.219\"/\"$HOST\"/g" "${FILES[@]}"
: > "$W/app/assets/report_url.txt"   # matikan kirim teks ke pihak ketiga
: > "$W/app/assets/ota_url.txt"      # matikan OTA pihak ketiga
sed -i 's/ android:debuggable="true"//' "$W/app/AndroidManifest.xml"
PIP="$W/app/smali/com/lori/app/PipActivity.smali"
# pasang panggilan di awal PipActivity.onCreate
kait() { sed -i '/^\.method protected onCreate(Landroid\/os\/Bundle;)V/,/^\.end method/ s|^    \.prologue$|&\n    invoke-static/range {p0 .. p0}, '"$1"'\n|' "$PIP"; grep -qF "$1" "$PIP" || { echo "Titik pasang tidak ditemukan: $1"; exit 1; }; }

# Lengkapi teks yang belum berbahasa Inggris.
python3 "$(dirname "$0")/alat/terjemah.py" "$W/app/assets/dict_en.txt"

# Potret pet: dibuat dari sprite APK itu sendiri (butuh python3 + Pillow).
python3 "$(dirname "$0")/alat/buat-potret.py" "$APK" "$W/app/assets/potret"
mkdir -p "$W/app/smali/pvtk"
cp "$(dirname "$0")/potret/Potret.smali" "$W/app/smali/pvtk/"
kait 'Lpvtk/Potret;->pasang(Landroid/content/Context;)V'

if [ -n "${MUSIK:-}" ]; then
  mkdir -p "$W/app/assets/music" "$W/app/smali/pvtk"
  cp "$MUSIK"/{main,city,wild,att}.mp3 "$W/app/assets/music/"
  cp "$(dirname "$0")/musik/Musik.smali" "$W/app/smali/pvtk/"
  kait 'Lpvtk/Musik;->mulai(Landroid/app/Activity;)V'
  sed -i 's/^doNotCompress:$/&\n- mp3/' "$W/app/apktool.yml"   # openFd butuh file tanpa kompresi
fi
# Versi offline (opsional): OFFLINE=<hasil offline/bangun-server.sh>, host diisi 127.0.0.1.
# Server ikut di dalam APK; nama paket dibuat lain agar bisa terpasang bersama versi online.
if [ -n "${OFFLINE:-}" ]; then
  [ "$HOST" = 127.0.0.1 ] || { echo "Versi offline harus memakai host 127.0.0.1"; exit 1; }
  for abi in arm64-v8a armeabi-v7a; do
    mkdir -p "$W/app/lib/$abi"; cp "$OFFLINE/$abi/libpvtk.so" "$W/app/lib/$abi/"
  done
  mkdir -p "$W/app/smali/pvtk"; cp "$(dirname "$0")"/offline/*.smali "$W/app/smali/pvtk/"
  kait 'Lpvtk/Server;->mulai(Landroid/app/Activity;)V'
  sed -i 's/renameManifestPackage: null/renameManifestPackage: cmn.phongvan.truyenky.offline/' "$W/app/apktool.yml"
  grep -rlF 'cmn.phongvan.truyenky.en.fileprovider' "$W/app/AndroidManifest.xml" "$W"/app/smali* |
    xargs sed -i 's/cmn\.phongvan\.truyenky\.en\.fileprovider/cmn.phongvan.truyenky.offline.fileprovider/g'
  sed -i 's|<string name="app_name">[^<]*</string>|<string name="app_name">PVTK Offline</string>|' "$W/app/res/values/strings.xml"
fi
java -jar "$APKTOOL" b -q -o "$W/unsigned.apk" "$W/app"
zipalign -f 4 "$W/unsigned.apk" "$W/aligned.apk"

# Simpan keystore ini: update APK harus ditandatangani kunci yang sama.
# Password dari env KS_PASS (dipakai CI), atau ditanyakan.
if [ -z "${KS_PASS:-}" ]; then read -rsp "Password keystore (min 6): " KS_PASS; echo; fi
export KS_PASS
if [ ! -f pvtk.keystore ]; then
  keytool -genkeypair -keystore pvtk.keystore -alias pvtk -keyalg RSA -keysize 2048 \
    -validity 10000 -storepass:env KS_PASS -keypass:env KS_PASS -dname "CN=PVTK Private"
fi
apksigner sign --ks pvtk.keystore --ks-pass env:KS_PASS --key-pass env:KS_PASS \
  --out PVTK_private.apk "$W/aligned.apk"
apksigner verify PVTK_private.apk && echo "Jadi: PVTK_private.apk"
