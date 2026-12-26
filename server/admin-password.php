<?php
declare(strict_types=1);
// Membuat password panel admin. --baru = ganti walau sudah ada. Pakai: sudo pvtk-admin-password
require __DIR__ . '/src/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database($config['db']);
if (($argv[1] ?? '') !== '--baru' && $db->run("SELECT 1 FROM settings WHERE k='admin_hash'")->fetch()) {
    exit("Password panel admin tetap yang lama. Ganti dengan: sudo pvtk-admin-password\n");
}
$password = bin2hex(random_bytes(8));
$db->run("INSERT INTO settings(k,v) VALUES('admin_hash',?) ON CONFLICT(k) DO UPDATE SET v=excluded.v", [password_hash($password, PASSWORD_DEFAULT)]);
echo "Password panel admin: $password\nSimpan sekarang, tidak ditampilkan lagi.\n";
