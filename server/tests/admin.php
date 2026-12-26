<?php
declare(strict_types=1);
// Panel admin + pengaruhnya ke server game. Butuh kedua server hidup dengan PVTK_DB yang sama:
//   php -S 127.0.0.1:8090 -t admin admin/index.php
// Pakai: PVTK_DB=... php tests/admin.php <password admin>
foreach (['Packet', 'Database', 'World', 'Stats', 'Data', 'Monsters', 'Pets', 'Gear', 'Library', 'Items', 'Quests', 'Sprites', 'Skills'] as $f) {
    require __DIR__ . "/../src/$f.php";
}
$db = new Database(getenv('PVTK_DB'));
const PAGES_TEST = ['item' => [1, 30100], 'equip' => [2101, 20400, 31000, 45301], 'monster' => [4, 7, 60], 'group' => [5, 36], 'spawn' => [1, 2, 3, 4, 5], 'npc' => [6, 18],
    'quest' => [1, 9, 21, 25, 31, 150, 172], 'skill' => [301, 304, 405, 618], 'dungeon' => [100, 101, 102], 'pet' => [1, 12], 'petskill' => [5000, 5308, 5402, 800]];
$cookie = '';
function web(string $query, ?array $post = null): string
{
    global $cookie;
    static $csrf = '';
    $http = ['ignore_errors' => true, 'follow_location' => 0, 'header' => "Cookie: $cookie\r\n"];
    if ($post !== null) {
        $http = ['method' => 'POST', 'content' => http_build_query($post + ['csrf' => $csrf]),
            'header' => "Cookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded\r\n"] + $http;
    }
    $body = file_get_contents("http://127.0.0.1:8090/?$query", false, stream_context_create(['http' => $http]));
    $next = null;
    foreach ($http_response_header as $line) {
        if (preg_match('/^Set-Cookie: (pvtk_admin=[^;]+)/i', $line, $m)) {
            $cookie = $m[1];
        }
        if (preg_match('/^Location: \?(.*)/i', $line, $m)) {
            $next = $m[1];
        }
    }
    if (preg_match('/name="csrf" value="(\w+)"/', $body, $m)) {
        $csrf = $m[1];
    }
    return $next === null ? $body : web($next);
}
function check(string $label, bool $ok): void
{
    echo ($ok ? 'OK   ' : 'GAGAL') . " $label\n";
    if (!$ok) exit(1);
}
/** Isian formulir dari data yang tersimpan. */
function form(string $kind, array $row): array
{
    $out = [];
    foreach ($row as $i => $v) {
        $out["f$i"] = $kind === 'quest' && $i === 8 ? array_map(static fn($h) => [$h[0], $h[2]], $v) : ($v ?? ['']);
    }
    return $out;
}

check('tanpa login ditolak', str_contains(web('p=item'), 'Password admin'));
check('password salah', str_contains(web('', ['password' => 'x']), 'Password salah'));
check('login', str_contains(web('', ['password' => $argv[1]]), 'Pemain'));
check('CSRF ditolak', str_contains(web('p=settings', ['csrf' => 'palsu', 'exp' => 5]), 'Sesi berakhir'));
Data::load($db);
foreach (array_keys(PAGES_TEST) as $kind) {                 // setiap entri bawaan bisa dibuka dan disimpan tanpa berubah
    check("daftar $kind", str_contains(web("p=$kind"), '<table>'));
    foreach (PAGES_TEST[$kind] as $id) {
        $row = Data::${$kind}[$id];
        $r = web("p=$kind&id=$id", $kind === 'spawn' ? ['f0' => $row] : form($kind, $row));
        check("simpan $kind $id", str_contains($r, 'Tersimpan'));
        $saved = json_decode($db->run('SELECT json FROM game_data WHERE kind=? AND id=?', [$kind, $id])->fetchColumn(), true);
        check("isi $kind $id tetap", $saved == $row);
        check("kembalikan $kind $id", str_contains(web("p=$kind&id=$id", ['do' => 'reset']), 'Dikembalikan'));
    }
}

$bad = form('monster', Data::$monster[4]);
check('serangan min > maks ditolak', str_contains(web('p=monster&id=4', ['f4' => 90, 'f5' => 10] + $bad), 'Belum ada yang disimpan'));
check('quest berputar ditolak', str_contains(web('p=quest&id=1', ['f10' => 6] + form('quest', Data::$quest[1])), 'berputar'));
check('monster di dinding ditolak', str_contains(web('p=spawn&id=2', ['f0' => [[4, 0, 0]]]), 'terhalang'));
check('teks diloloskan aman', !str_contains(web('p=item&id=1', ['f0' => '<script>x</script>'] + form('item', Data::$item[1])) . web('p=item'), '<script>x'));
web('p=item&id=1', ['do' => 'reset']);

// perubahan terlihat di server game tanpa dimulai ulang
$s = stream_socket_client('tcp://127.0.0.1:30000');
stream_set_timeout($s, 5);
function call(Packet $p): Packet
{
    global $s;
    fwrite($s, $p->encode());
    ['len' => $len, 'type' => $type] = unpack('nlen/ntype', stream_get_contents($s, 4));
    return new Packet($type, $len > 4 ? stream_get_contents($s, $len - 4) : '');
}
$u = 'adm' . random_int(1000, 999999);
$r = web('p=players', ['username' => $u]);
check('buat akun', preg_match('/Password baru: (\w+)/', $r, $m) === 1);
$r = call((new Packet(5002))->wStr($u)->wStr($m[1]));
check('akun bisa login', $r->byte() === 0);
call((new Packet(1))->wLong($r->long())->wInt($r->int()));
call((new Packet(10002))->wByte(0)->wByte(1)->wByte(3)->wInt(1)->wInt(2)->wInt(3)->wStr("N$u")->wStr('dev'));
$id = (int)$db->run('SELECT id FROM actors WHERE name=?', ["N$u"])->fetchColumn();
check('masuk dunia', call((new Packet(2))->wInt($id))->byte() === 0);
$jump = static fn(int $map) => call((new Packet(10506))->wShort($map)->wByte(0)->wByte(0)->wInt(64))->byte();
check('barang baru', str_contains(web('p=item&id=new', ['f0' => 'Ramuan Uji', 'f1' => 'Uji', 'f2' => 1, 'f3' => 7, 'f4' => 49, 'f5' => 50, 'f6' => 0, 'f7' => 99, 'f8' => 1]), 'Tersimpan'));
check('EXP 300%', str_contains(web('p=settings', ['exp' => 300, 'exp_high' => 200, 'silver' => 200, 'notice' => 'Halo', 'register' => '1']), 'tersimpan'));
usleep(2200000);
$shop = call((new Packet(12004))->wShort(1));
check('toko menjual barang baru', $shop->byte() === 0 && $shop->byte() === 10);
check('dungeon: level kurang ditolak', $jump(100) === 255);
check('ubah level', str_contains(web("p=players&id=$id", ['do' => 'stats', 'level' => 15, 'exp' => 0, 'money' => 500, 'map' => '']), 'Tersimpan'));
check('dungeon: masuk', $jump(100) === 0);
$d = call((new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_dungeon.bin', $d->encode());
fwrite($s, (new Packet(12501))->encode());
usleep(1100000);
$r = call((new Packet(12502))->wInt(150)->wInt(100)->wInt(100)->wInt(100)->wShort(1)->wShort(60)->wByte(0)->wByte(0));
check('EXP dan silver berlipat', $r->byte() === 2 && $r->int() === 60 * 2 * 2 && $r->int() === 300 * 2 * 3);
check('dungeon: keluar', $jump(1) === 0);
$d = call((new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_world.bin', $d->encode());
check('dungeon: jatah habis', $jump(100) === 255);
check('beri barang', str_contains(web("p=players&id=$id", ['do' => 'item', 'item' => 1000, 'count' => 5]), 'Ramuan Uji x5'));
check('barang milik pemain tidak bisa dihapus', str_contains(web('p=item&id=1000', ['do' => 'reset']), 'masih dimiliki'));
