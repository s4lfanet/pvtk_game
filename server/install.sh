#!/usr/bin/env bash
# Pasang atau perbarui server PVTK (Rust: game dan panel admin dalam satu program).
# Pakai: sudo bash install.sh <IP-atau-domain-VPS>
set -euo pipefail
HOST="${1:?Pakai: sudo bash install.sh <IP-atau-domain-VPS>}"
[[ $HOST =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Host tidak valid"; exit 1; }
[ "$(id -u)" = 0 ] || { echo "Jalankan dengan sudo."; exit 1; }
SRC="$(cd "$(dirname "$0")/../backend" && pwd)"
REPO="${PVTK_REPO:-s4lfanet/pvtk_game}"
VERSION="$(sed -n 's/^version = "\(.*\)"/\1/p' "$SRC/Cargo.toml" | head -1)"
DATA=/var/lib/pvtk
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT

command -v curl >/dev/null || { apt-get update; apt-get install -y curl ca-certificates; }

# 1. ambil program yang sudah dibangun GitHub; bila tidak ada, bangun di sini
if [ -n "${PVTK_BINARY:-}" ]; then
  cp "$PVTK_BINARY" "$TMP/pvtk-server"
elif [ "$(uname -m)" = x86_64 ] && URL="https://github.com/$REPO/releases/download/server-v$VERSION" \
  && curl -fsSL --retry 3 -o "$TMP/pvtk-server" "$URL/pvtk-server" && curl -fsSL --retry 3 -o "$TMP/sha" "$URL/pvtk-server.sha256"; then
  (cd "$TMP" && sha256sum -c sha >/dev/null) || { echo "Unduhan rusak, coba lagi."; exit 1; }
  echo "Server $VERSION diunduh."
elif [ "${2:-}" = --bangun ]; then
  apt-get update; apt-get install -y build-essential
  command -v cargo >/dev/null || [ -x "$HOME/.cargo/bin/cargo" ] || curl -fsSL https://sh.rustup.rs | sh -s -- -y --profile minimal
  PATH="$HOME/.cargo/bin:$PATH" cargo build --release --locked --manifest-path "$SRC/Cargo.toml"
  cp "$SRC/target/release/pvtk-server" "$TMP/pvtk-server"
else
  echo "Server versi $VERSION belum tersedia di GitHub. Kalau baru saja diperbarui, tunggu sekitar 5 menit lalu ulangi."
  echo "Atau bangun sendiri di VPS ini (lama, butuh RAM 2 GB): sudo bash install.sh $HOST --bangun"
  exit 1
fi
chmod 755 "$TMP/pvtk-server"
[ "$("$TMP/pvtk-server" versi)" = "$VERSION" ] || { echo "Program tidak cocok dengan versi $VERSION. Yang lama tidak diubah."; exit 1; }

# 2. hentikan yang lama, simpan cadangan database
id pvtk &>/dev/null || useradd --system --home $DATA --shell /usr/sbin/nologin pvtk
install -d -o pvtk -g pvtk -m 750 $DATA
systemctl stop pvtk pvtk-admin 2>/dev/null || true
if [ -f $DATA/pvtk.sqlite ]; then
  install -d -o pvtk -g pvtk -m 700 $DATA/cadangan
  STAMP="$(date +%Y%m%d-%H%M%S)"
  for F in pvtk.sqlite pvtk.sqlite-wal pvtk.sqlite-shm; do [ -f "$DATA/$F" ] && cp -p "$DATA/$F" "$DATA/cadangan/$STAMP-$F"; done
  ls -1t $DATA/cadangan/*-pvtk.sqlite | tail -n +8 | while read -r OLD; do rm -f "$OLD" "$OLD-wal" "$OLD-shm"; done   # simpan 7 terakhir
  echo "Cadangan database: $DATA/cadangan/$STAMP-pvtk.sqlite"
fi

# 3. pasang yang baru; sisa versi PHP dibuang (data pemain ada di $DATA, tidak disentuh)
systemctl disable pvtk-admin pvtk-admin-https 2>/dev/null || true
rm -f /etc/systemd/system/pvtk-admin.service /etc/systemd/system/pvtk-admin-https.service
rm -rf /opt/pvtk $DATA/sessions
install -d /opt/pvtk
install -m 755 "$TMP/pvtk-server" /opt/pvtk/pvtk-server
cat > /etc/systemd/system/pvtk.service <<UNIT
[Unit]
Description=PVTK private server
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=$DATA/pvtk.sqlite
Environment=PVTK_PANEL_PORT=8443
ExecStart=/opt/pvtk/pvtk-server
Restart=on-failure
RestartSec=2
NoNewPrivileges=yes
ProtectSystem=strict
ProtectHome=yes
PrivateTmp=yes
ReadWritePaths=$DATA

[Install]
WantedBy=multi-user.target
UNIT
helper() { printf '#!/bin/sh\nexec runuser -u pvtk -- env PVTK_DB=%s/pvtk.sqlite /opt/pvtk/pvtk-server %s\n' $DATA "$2" > "/usr/local/sbin/$1"; chmod 755 "/usr/local/sbin/$1"; }
helper pvtk-admin-password 'password-panel --baru'
helper pvtk-akun 'akun "$@"'
runuser -u pvtk -- env PVTK_DB=$DATA/pvtk.sqlite /opt/pvtk/pvtk-server password-panel
systemctl daemon-reload
systemctl reset-failed pvtk 2>/dev/null || true
systemctl enable pvtk
systemctl restart pvtk
if command -v ufw >/dev/null; then ufw allow 30000/tcp; ufw status | grep -q 8443 || ufw allow 8443/tcp; fi   # jangan timpa aturan panel yang sudah ada

# 4. periksa
sleep 2
CODE="$(curl -ks -o /dev/null -w '%{http_code}' --max-time 8 https://127.0.0.1:30000/api/sesi || true)"
if [ "$CODE" = 200 ]; then echo "SERVER SIAP (Rust $VERSION). Panel: https://$HOST:30000"
elif [ -f $DATA/panel-ip ] && systemctl is-active --quiet pvtk; then echo "SERVER SIAP (Rust $VERSION). Panel dibatasi untuk IP $(cat $DATA/panel-ip), jadi tidak bisa diuji dari dalam VPS."
else
  echo "SERVER BELUM MENJAWAB (kode $CODE). Kirim tulisan di bawah ini:"
  systemctl --no-pager -l status pvtk | head -20 || true
  journalctl -u pvtk -n 25 --no-pager | grep -v -- '-> \|<- ' || true
fi
