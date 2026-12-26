#!/usr/bin/env bash
# Installer Ubuntu/Debian. Pakai: sudo ./install.sh <IP-atau-domain-VPS>
set -euo pipefail
HOST="${1:?Pakai: sudo ./install.sh <IP-atau-domain-VPS>}"
[[ $HOST =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Host tidak valid"; exit 1; }
SRC="$(cd "$(dirname "$0")" && pwd)"

apt-get update
apt-get install -y curl php-cli php-sqlite3 php-mbstring socat openssl
php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' || { echo "Butuh PHP 8.1+ (pakai Ubuntu 22.04+ atau Debian 12+)"; exit 1; }
id pvtk &>/dev/null || useradd --system --home /var/lib/pvtk --shell /usr/sbin/nologin pvtk
install -d /opt/pvtk /opt/pvtk/src /opt/pvtk/admin
install -d -o pvtk -g pvtk -m 750 /var/lib/pvtk
install -m 644 "$SRC"/{server,config,adduser,admin-password}.php /opt/pvtk/
install -m 644 "$SRC"/src/*.php /opt/pvtk/src/
install -m 644 "$SRC"/admin/* /opt/pvtk/admin/
install -d -o pvtk -g pvtk -m 700 /var/lib/pvtk/sessions
# sertifikat buatan sendiri untuk panel admin (browser akan memberi peringatan sekali)
if [ ! -f /var/lib/pvtk/panel.pem ]; then
  T="$(mktemp -d)"
  if [[ $HOST =~ ^[0-9.]+$ ]]; then SAN="IP:$HOST"; else SAN="DNS:$HOST"; fi
  openssl req -x509 -newkey rsa:2048 -nodes -days 3650 -subj "/CN=PVTK Admin" -addext "subjectAltName=$SAN" \
    -keyout "$T/key.pem" -out "$T/cert.pem" 2>/dev/null
  cat "$T/key.pem" "$T/cert.pem" > "$T/panel.pem"
  install -o pvtk -g pvtk -m 600 "$T/panel.pem" /var/lib/pvtk/panel.pem
  rm -rf "$T"
fi

cat > /etc/systemd/system/pvtk.service <<UNIT
[Unit]
Description=PVTK private server
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=/var/lib/pvtk/pvtk.sqlite
Environment=PVTK_PANEL_PORT=8443
Environment=PVTK_PANEL_TLS=8444
ExecStart=/usr/bin/php /opt/pvtk/server.php
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict
ReadWritePaths=/var/lib/pvtk

[Install]
WantedBy=multi-user.target
UNIT
# Panel admin: PHP (8090) dan HTTPS (8444) hanya di 127.0.0.1. Dari luar lewat server game: port 8443, atau port 30000 yang sama dengan game
cat > /etc/systemd/system/pvtk-admin.service <<UNIT
[Unit]
Description=PVTK panel admin
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=/var/lib/pvtk/pvtk.sqlite
Environment=PVTK_ADMIN_TLS=1
ExecStart=/usr/bin/php -d session.save_path=/var/lib/pvtk/sessions -d session.gc_probability=1 -d display_errors=0 -d log_errors=1 -S 127.0.0.1:8090 -t /opt/pvtk/admin /opt/pvtk/admin/index.php
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict
ReadWritePaths=/var/lib/pvtk

[Install]
WantedBy=multi-user.target
UNIT
cat > /etc/systemd/system/pvtk-admin-https.service <<UNIT
[Unit]
Description=PVTK panel admin (HTTPS)
After=pvtk-admin.service
Requires=pvtk-admin.service

[Service]
User=pvtk
ExecStart=/usr/bin/socat OPENSSL-LISTEN:8444,bind=127.0.0.1,reuseaddr,fork,max-children=30,verify=0,cert=/var/lib/pvtk/panel.pem TCP:127.0.0.1:8090
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict

[Install]
WantedBy=multi-user.target
UNIT
cat > /usr/local/sbin/pvtk-admin-password <<'CMD'
#!/bin/sh
exec runuser -u pvtk -- env PVTK_DB=/var/lib/pvtk/pvtk.sqlite php /opt/pvtk/admin-password.php --baru
CMD
chmod 755 /usr/local/sbin/pvtk-admin-password
systemctl daemon-reload
systemctl enable pvtk pvtk-admin pvtk-admin-https
systemctl restart pvtk-admin pvtk-admin-https   # lebih dulu, sebab versi lama memakai port 8443
systemctl restart pvtk
if command -v ufw >/dev/null; then ufw allow 30000/tcp; ufw status | grep -q 8443 || ufw allow 8443/tcp; fi   # jangan timpa aturan panel yang sudah ada
runuser -u pvtk -- env PVTK_DB=/var/lib/pvtk/pvtk.sqlite php /opt/pvtk/admin-password.php
echo "Panel admin: https://$HOST:30000   (atau https://$HOST:8443)"
echo "Selesai. Log: journalctl -u pvtk -f"
