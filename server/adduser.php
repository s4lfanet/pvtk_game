<?php
declare(strict_types=1);
// Pakai: sudo -u pvtk PVTK_DB=/var/lib/pvtk/pvtk.sqlite php adduser.php <username>
require __DIR__ . '/src/Database.php';
$config = require __DIR__ . '/config.php';

$user = $argv[1] ?? '';
if (!preg_match('/^\w{4,20}$/u', $user)) {
    exit("Pakai: php adduser.php <username 4-20 huruf/angka>\n");
}
$pass = bin2hex(random_bytes(5));
$db = new Database($config['db']);
$db->run('INSERT INTO accounts(username,password) VALUES(?,?)
          ON CONFLICT(username) DO UPDATE SET password=excluded.password',
    [$user, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Akun: $user\nPassword: $pass\n";
