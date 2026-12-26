#!/usr/bin/env bash
# Arahkan APK ke VPS. Butuh: java, apktool.jar (env APKTOOL), zipalign, apksigner.
# Pakai: APKTOOL=apktool.jar ./patch-apk.sh PVTK_English.apk <IP-atau-domain>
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
