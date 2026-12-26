#!/usr/bin/env bash
# Installer Ubuntu/Debian. Pakai: sudo ./install.sh <IP-atau-domain-VPS>
set -euo pipefail
HOST="${1:?Pakai: sudo ./install.sh <IP-atau-domain-VPS>}"
[[ $HOST =~ ^[A-Za-z0-9.-]+$ ]] || { echo "Host tidak valid"; exit 1; }
SRC="$(cd "$(dirname "$0")" && pwd)"

apt-get update
apt-get install -y php-cli php-sqlite3 php-mbstring
php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' || { echo "Butuh PHP 8.1+ (pakai Ubuntu 22.04+ atau Debian 12+)"; exit 1; }
id pvtk &>/dev/null || useradd --system --home /var/lib/pvtk --shell /usr/sbin/nologin pvtk
install -d /opt/pvtk /opt/pvtk/src
install -d -o pvtk -g pvtk -m 750 /var/lib/pvtk
install -m 644 "$SRC"/{server,config,adduser}.php /opt/pvtk/
install -m 644 "$SRC"/src/*.php /opt/pvtk/src/

cat > /etc/systemd/system/pvtk.service <<UNIT
[Unit]
Description=PVTK private server
After=network.target

[Service]
User=pvtk
Environment=PVTK_IP=$HOST
Environment=PVTK_DB=/var/lib/pvtk/pvtk.sqlite
ExecStart=/usr/bin/php /opt/pvtk/server.php
Restart=on-failure
NoNewPrivileges=yes
ProtectSystem=strict
ReadWritePaths=/var/lib/pvtk

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable pvtk
systemctl restart pvtk
if command -v ufw >/dev/null; then ufw allow 30000/tcp; fi
echo "Selesai. Log: journalctl -u pvtk -f"
