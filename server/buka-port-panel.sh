#!/usr/bin/env bash
# Buka port panel admin (8443) dan game (30000) di firewall VPS, lalu periksa hasilnya.
# Pakai: sudo bash buka-port-panel.sh            buka untuk semua
#        sudo bash buka-port-panel.sh 1.2.3.4    panel hanya untuk satu IP (game tetap terbuka)
set -uo pipefail
[ "$(id -u)" = 0 ] || { echo "Jalankan dengan sudo."; exit 1; }
FROM="${1:-}"
if [ -n "$FROM" ] && ! [[ $FROM =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}(/[0-9]{1,2})?$ ]]; then echo "IP tidak valid: $FROM"; exit 1; fi
PANEL=8443; GAME=30000; FOUND=0

for S in pvtk pvtk-admin pvtk-admin-https; do
  if systemctl is-active --quiet "$S"; then echo "[ok] layanan $S hidup"
  elif systemctl cat "$S" >/dev/null 2>&1; then echo "[..] menyalakan $S"; systemctl enable --now "$S" || echo "[!!] $S gagal hidup, lihat: journalctl -u $S -n 30"
  else echo "[!!] $S belum terpasang. Jalankan dulu: sudo bash install.sh <IP-VPS>"; fi
done

if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
  FOUND=1; ufw allow $GAME/tcp >/dev/null
  if [ -n "$FROM" ]; then ufw --force delete allow $PANEL/tcp >/dev/null 2>&1; ufw allow from "$FROM" to any port $PANEL proto tcp >/dev/null
  else ufw allow $PANEL/tcp >/dev/null; fi
  echo "[ok] ufw diatur"
fi
if command -v firewall-cmd >/dev/null && firewall-cmd --state >/dev/null 2>&1; then
  FOUND=1; firewall-cmd --quiet --permanent --add-port=$GAME/tcp
  if [ -n "$FROM" ]; then firewall-cmd --quiet --permanent --remove-port=$PANEL/tcp
    firewall-cmd --quiet --permanent --add-rich-rule="rule family=ipv4 source address=$FROM port port=$PANEL protocol=tcp accept"
  else firewall-cmd --quiet --permanent --add-port=$PANEL/tcp; fi
  firewall-cmd --quiet --reload; echo "[ok] firewalld diatur"
fi
# iptables langsung (misalnya image Oracle Cloud): hanya bila tidak ada pengelola lain dan INPUT memang menolak
if [ $FOUND = 0 ] && command -v iptables >/dev/null && iptables -S INPUT 2>/dev/null | grep -qE '^-P INPUT DROP|-j (REJECT|DROP)'; then
  FOUND=1
  open() { iptables -C INPUT "$@" -j ACCEPT 2>/dev/null || iptables -I INPUT 1 "$@" -j ACCEPT; }
  open -p tcp --dport $GAME
  if [ -n "$FROM" ]; then open -p tcp -s "$FROM" --dport $PANEL; else open -p tcp --dport $PANEL; fi
  if command -v netfilter-persistent >/dev/null; then netfilter-persistent save >/dev/null 2>&1 && echo "[ok] iptables diatur dan disimpan"
  else echo "[ok] iptables diatur (hilang setelah reboot; simpan dengan: apt install iptables-persistent)"; fi
fi
[ $FOUND = 1 ] || echo "[ok] tidak ada firewall aktif di dalam VPS"

for P in $GAME $PANEL; do
  if ss -ltnH "sport = :$P" | grep -q .; then echo "[ok] port $P didengarkan: $(ss -ltnpH "sport = :$P" | sed -n 's/.*users:((\"\([^\"]*\)\".*/\1/p' | head -1)"
  else echo "[!!] tidak ada program di port $P"; fi
done
CODE="$(curl -ks -o /dev/null -w '%{http_code}' --max-time 5 https://127.0.0.1:$PANEL/ 2>/dev/null)"
if [ "$CODE" = 200 ]; then echo "[ok] panel menjawab dari dalam VPS"; else echo "[!!] panel belum menjawab (kode ${CODE:-kosong})"; fi
echo
echo "Coba buka dari HP: https://<IP-VPS>:$PANEL"
echo "Kalau semua [ok] tetapi tetap tidak terbuka, port $PANEL ditutup di luar VPS: izinkan TCP $PANEL dan $GAME"
echo "di menu Firewall / Security Group pada situs penyedia VPS (script ini tidak bisa mengubahnya)."
