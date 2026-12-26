#!/usr/bin/env bash
# VERSI LAMA (PHP), hanya untuk kembali bila server Rust bermasalah. Pakai: sudo bash install-php.sh <IP-atau-domain-VPS>
set -euo pipefail
HOST="${1:?Pakai: sudo ./install.sh <IP-atau-domain-VPS>}"
[[ $HOST =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Host tidak valid"; exit 1; }
SRC="$(cd "$(dirname "$0")" && pwd)"

apt-get update
apt-get install -y curl php-cli php-sqlite3 php-mbstring 
php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' || { echo "Butuh PHP 8.1+ (pakai Ubuntu 22.04+ atau Debian 12+)"; exit 1; }
id pvtk &>/dev/null || useradd --system --home /var/lib/pvtk --shell /usr/sbin/nologin pvtk
install -d /opt/pvtk /opt/pvtk/src /opt/pvtk/admin
install -d -o pvtk -g pvtk -m 750 /var/lib/pvtk
install -m 644 "$SRC"/{server,config,adduser,admin-password}.php /opt/pvtk/
install -m 644 "$SRC"/src/*.php /opt/pvtk/src/
rm -rf /opt/pvtk/admin/*
install -m 644 "$SRC"/admin/*.php /opt/pvtk/admin/
install -d /opt/pvtk/admin/web/assets
install -m 644 "$SRC"/admin/web/index.html /opt/pvtk/admin/web/
install -m 644 "$SRC"/admin/web/assets/* /opt/pvtk/admin/web/assets/
install -d -o pvtk -g pvtk -m 700 /var/lib/pvtk/sessions
cat > /etc/systemd/system/pvtk.service <<UNIT
[Unit]
Description=PVTK private server
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=/var/lib/pvtk/pvtk.sqlite
Environment=PVTK_PANEL_PORT=8443
Environment=PVTK_PANEL_BACKEND=38090
ExecStart=/usr/bin/php /opt/pvtk/server.php
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict
PrivateTmp=yes
ReadWritePaths=/var/lib/pvtk

[Install]
WantedBy=multi-user.target
UNIT
# Panel admin: PHP hanya di 127.0.0.1:38090. HTTPS dibuka oleh server game di port 30000 (port game) dan 8443
cat > /etc/systemd/system/pvtk-admin.service <<UNIT
[Unit]
Description=PVTK panel admin
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=/var/lib/pvtk/pvtk.sqlite
Environment=PVTK_ADMIN_TLS=1
ExecStart=/usr/bin/php -d session.save_path=/var/lib/pvtk/sessions -d session.gc_probability=1 -d post_max_size=16M -d opcache.lockfile_path=/var/lib/pvtk -d display_errors=0 -d log_errors=1 -S 127.0.0.1:38090 -t /opt/pvtk/admin /opt/pvtk/admin/index.php
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict
PrivateTmp=yes
ReadWritePaths=/var/lib/pvtk

[Install]
WantedBy=multi-user.target
UNIT
cat > /usr/local/sbin/pvtk-admin-password <<'CMD'
#!/bin/sh
exec runuser -u pvtk -- env PVTK_DB=/var/lib/pvtk/pvtk.sqlite php /opt/pvtk/admin-password.php --baru
CMD
chmod 755 /usr/local/sbin/pvtk-admin-password
# versi lama memakai socat; sekarang tidak perlu lagi
systemctl disable --now pvtk-admin-https 2>/dev/null || true
rm -f /etc/systemd/system/pvtk-admin-https.service
systemctl daemon-reload
systemctl reset-failed pvtk pvtk-admin 2>/dev/null || true
systemctl enable pvtk pvtk-admin
systemctl restart pvtk-admin
systemctl restart pvtk
if command -v ufw >/dev/null; then ufw allow 30000/tcp; ufw status | grep -q 8443 || ufw allow 8443/tcp; fi   # jangan timpa aturan panel yang sudah ada
runuser -u pvtk -- env PVTK_DB=/var/lib/pvtk/pvtk.sqlite php /opt/pvtk/admin-password.php
echo "Panel admin: https://$HOST:30000   (atau https://$HOST:8443)"
echo "Selesai. Log: journalctl -u pvtk -f"

sleep 2
CODE="$(curl -ks -o /dev/null -w '%{http_code}' --max-time 8 https://127.0.0.1:30000/api/sesi || true)"
if [ "$CODE" = 200 ]; then echo "PANEL SIAP: buka https://$HOST:30000"
elif [ -f /var/lib/pvtk/panel-ip ]; then echo "Panel dibatasi untuk IP $(cat /var/lib/pvtk/panel-ip), jadi tidak bisa diuji dari dalam VPS."
else
  echo "PANEL BELUM MENJAWAB (kode $CODE). Kirim tulisan di bawah ini:"
  systemctl --no-pager -l status pvtk pvtk-admin | head -40 || true
  journalctl -u pvtk -u pvtk-admin -n 25 --no-pager | grep -v -- '-> \|<- ' || true
fi
