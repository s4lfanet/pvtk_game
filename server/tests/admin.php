<?php
declare(strict_types=1);
// Panel admin + pengaruhnya ke server game. Butuh kedua server hidup dengan PVTK_DB yang sama:
//   php -S 127.0.0.1:38090 -t admin admin/index.php
// Pakai: PVTK_DB=... php tests/admin.php <password admin>
foreach (['Packet', 'Database', 'World', 'Stats', 'Data', 'Monsters', 'Pets', 'Gear', 'Library', 'Items', 'Quests', 'Sprites', 'Skills'] as $f) {
    require __DIR__ . "/../src/$f.php";
}
$db = new Database(getenv('PVTK_DB'));
const PAGES_TEST = ['item' => [1, 30100], 'equip' => [2101, 20400, 31000, 45301], 'monster' => [4, 7, 60], 'group' => [5, 36], 'spawn' => [1, 2, 3, 4, 5], 'npc' => [6, 18],
    'quest' => [1, 9, 21, 25, 31, 150, 172], 'skill' => [301, 304, 405, 618], 'dungeon' => [100, 101, 102], 'pet' => [1, 12], 'petskill' => [5000, 5308, 5402, 800]];
$cookie = $csrf = '';
/** Panggil API panel. Jawaban ditambah 'status' (kode HTTP). */
function web(string $path, string $method = 'GET', mixed $body = null): array
{
    global $cookie, $csrf;
    $http = ['ignore_errors' => true, 'method' => $method, 'header' => "Cookie: $cookie\r\nX-CSRF: $csrf\r\nContent-Type: application/json\r\n"];
    if ($body !== null) {
        $http['content'] = is_string($body) ? $body : json_encode($body);
    }
    $answer = file_get_contents("http://127.0.0.1:38090/api/$path", false, stream_context_create(['http' => $http]));
    foreach ($http_response_header as $line) {
        if (preg_match('/^Set-Cookie: (pvtk_admin=[^;]+)/i', $line, $m)) {
            $cookie = $m[1];
        }
    }
    $data = json_decode($answer, true) ?? [];
    $csrf = $data['csrf'] ?? $csrf;
    return $data + ['pesan' => '', 'salah' => '', 'status' => (int)explode(' ', $http_response_header[0])[1]];
}
function check(string $label, bool $ok): void
{
    echo ($ok ? 'OK   ' : 'GAGAL') . " $label\n";
    if (!$ok) exit(1);
}
/** Isian formulir dari data yang tersimpan; $change = kolom yang diganti. */
function form(string $kind, array $row, array $change = []): array
{
    if ($kind === 'spawn') {
        return ['isi' => [$row]];
    }
    $out = [];
    foreach ($row as $i => $v) {
        $out[$i] = $kind === 'quest' && $i === 8 ? array_map(static fn($h) => [$h[0], $h[2]], $v) : ($v ?? ['']);
    }
    return ['isi' => $change + $out];
}

check('berkas tampilan ada', str_contains(file_get_contents('http://127.0.0.1:38090/'), 'id="root"') && is_file(__DIR__ . '/../admin/web/index.html'));
check('berkas server tidak terbuka', !str_contains((string)@file_get_contents('http://127.0.0.1:38090/fields.php', false, stream_context_create(['http' => ['ignore_errors' => true]])), 'parseForm'));
check('tanpa login ditolak', web('sesi')['masuk'] === false && web('semua')['status'] === 401 && web('data/item/1', 'DELETE')['status'] === 401 && web('gambar', 'PUT', '{}')['status'] === 401);
check('password salah', web('masuk', 'POST', ['password' => 'x'])['salah'] === 'Password salah.');
check('login', web('masuk', 'POST', ['password' => $argv[1]])['status'] === 200 && web('sesi')['masuk'] === true);
[$keep, $csrf] = [$csrf, 'palsu'];
check('CSRF ditolak', web('setelan', 'PUT', ['exp' => 5])['status'] === 419);
$csrf = $keep;
Data::load($db);
// Acuan isi bawaan adalah milik server Rust (teks bahasa Inggris), bukan server PHP lama.
foreach (json_decode(file_get_contents(__DIR__ . '/../../backend/data/bawaan.json'), true) as $kind => $rows) {
    Data::${$kind} = array_column($rows, 1, 0);
}
Data::$item = array_map(static fn($i) => array_pad($i, 10, []), Data::$item);
Data::$quest = array_map(static fn($q) => array_pad($q, 15, []), Data::$quest); // kolom hadiah pilihan boleh tidak ditulis
$all = web('semua');
foreach (array_keys(PAGES_TEST) as $kind) {                 // setiap entri bawaan bisa dibuka dan disimpan tanpa berubah
    check("daftar $kind", array_column($all['data'][$kind], 1, 0) == Data::${$kind});
    foreach (PAGES_TEST[$kind] as $id) {
        $row = Data::${$kind}[$id];
        check("simpan $kind $id", str_contains(web("data/$kind/$id", 'PUT', form($kind, $row))['pesan'], 'Tersimpan'));
        $saved = json_decode($db->run('SELECT json FROM game_data WHERE kind=? AND id=?', [$kind, $id])->fetchColumn(), true);
        check("isi $kind $id tetap", $saved === $row);
        check("kembalikan $kind $id", str_contains(web("data/$kind/$id", 'DELETE')['pesan'], 'Dikembalikan'));
    }
}
$fails = static fn(string $path, array $form, string $why) => str_contains(web($path, 'PUT', $form)['salah'], $why);
check('serangan min > maks ditolak', $fails('data/monster/4', form('monster', Data::$monster[4], [4 => 90, 5 => 10]), 'Belum ada yang disimpan'));
check('quest berputar ditolak', $fails('data/quest/1', form('quest', Data::$quest[1], [10 => 6]), 'berputar'));
check('monster di dinding ditolak', $fails('data/spawn/2', ['isi' => [[[4, 0, 0]]]], 'terhalang'));
check('isian rusak ditolak', web('data/item/1', 'PUT', '{')['status'] === 400 && $fails('data/item/1', ['isi' => 'x'], 'wajib diisi') && $fails('data/quest/1', form('quest', Data::$quest[1], [8 => 'x', 0 => ['a']]), 'wajib diisi'));
$png = base64_encode("\x89PNG\r\n\x1a\n" . str_repeat('x', 20));
check('paket gambar rusak ditolak', web('gambar', 'PUT', json_encode(['versi' => 1, 'gambar' => ['barang/1' => base64_encode('<svg onload=x>....')]]))['status'] === 422
    && web('gambar', 'PUT', json_encode(['versi' => 1, 'gambar' => ['../x' => $png]]))['status'] === 422);
check('paket gambar terpasang', web('gambar', 'PUT', json_encode(['versi' => 1, 'gambar' => ['barang/1' => $png]]))['pesan'] === '1 gambar terpasang.' && web('gambar')['barang/1'] === $png);

// perubahan terlihat di server game tanpa dimulai ulang
$s = stream_socket_client('tcp://127.0.0.1:30000');
stream_set_timeout($s, 5);
function call(Packet $p): Packet
{
    global $s;
    fwrite($s, $p->encode());
    do {
        ['len' => $len, 'type' => $type] = unpack('nlen/ntype', stream_get_contents($s, 4));
        $body = $len > 4 ? stream_get_contents($s, $len - 4) : '';
    } while ($type === 11108); // kiriman hadiah online, bukan balasan
    return new Packet($type, $body);
}
$u = 'adm' . random_int(1000, 999999);
$r = web('akun', 'POST', ['username' => $u]);
check('buat akun', strlen($r['password'] ?? '') === 8);
$r = call((new Packet(5002))->wStr($u)->wStr($r['password']));
check('akun bisa login', $r->byte() === 0);
call((new Packet(1))->wLong($r->long())->wInt($r->int()));
call((new Packet(10002))->wByte(0)->wByte(1)->wByte(3)->wInt(1)->wInt(2)->wInt(3)->wStr("N$u")->wStr('dev'));
$db->run('DELETE FROM mails');
$id = (int)$db->run('SELECT id FROM actors WHERE name=?', ["N$u"])->fetchColumn();
check('masuk dunia', call((new Packet(2))->wInt($id))->byte() === 0);
$jump = static fn(int $map) => call((new Packet(10506))->wShort($map)->wByte(0)->wByte(0)->wInt(64))->byte();
check('barang baru', web('data/item/baru', 'PUT', ['isi' => ['Ramuan Uji', 'Uji', 1, 7, 49, 50, 0, 99, 1]])['id'] === 1000);
check('EXP 300%', str_contains(web('setelan', 'PUT', ['exp' => 300, 'exp_high' => 200, 'silver' => 200, 'notice' => 'Halo', 'register' => '1'])['pesan'], 'tersimpan'));
usleep(2200000);
$shop = call((new Packet(12004))->wShort(1));
check('toko menjual barang baru', $shop->byte() === 0 && $shop->byte() === 10);
check('dungeon: level kurang ditolak', $jump(100) === 255);
check('ubah level', str_contains(web("pemain/$id/status", 'POST', ['level' => 15, 'exp' => 0, 'money' => 500, 'map' => ''])['pesan'], 'Tersimpan'));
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
check('beri barang: pemain online mendapat surat', str_contains(web("pemain/$id/barang", 'POST', ['item' => 1000, 'count' => 5])['pesan'], 'surat')
    && !in_array([1000, 5], web("pemain/$id")['barang'], true));
check('barang milik pemain tidak bisa dihapus', str_contains(web('data/item/1000', 'DELETE')['salah'], 'masih dimiliki'));
check('daftar online', in_array($id, array_column(web('online')['online'], 'id'), true));
check('pengumuman kosong ditolak', web('pengumuman', 'POST', ['pesan' => '  '])['status'] === 422);
check('pengumuman terkirim', str_contains(web('pengumuman', 'POST', ['pesan' => 'Hello'])['pesan'], 'pemain'));
check('hadiah tanpa isi ditolak', web('hadiah', 'POST', ['tujuan' => 'semua'])['status'] === 422);
check('hadiah tanpa penerima ditolak', web('hadiah', 'POST', ['tujuan' => '', 'silver' => 5])['status'] === 422);
check('hadiah ke semua', str_contains(web('hadiah', 'POST', ['tujuan' => 'semua', 'silver' => 100, 'item' => 1000, 'count' => 2, 'pesan' => 'Enjoy'])['pesan'], 'terkirim'));
check('atur ulang poin', web("pemain/$id/reset", 'POST', [])['status'] === 200 && count(web('pemain')['pemain']) >= 1);
check('ganti password: yang lama salah ditolak tanpa keluar', web('password', 'POST', ['lama' => 'x', 'baru' => 'rahasia-baru-1'])['status'] === 422 && web('semua')['status'] === 200);
check('ganti password: terlalu pendek ditolak', web('password', 'POST', ['lama' => $argv[1], 'baru' => 'pendek'])['status'] === 422);
$other = $cookie;
check('login kedua', web('masuk', 'POST', ['password' => $argv[1]])['status'] === 200);
check('ganti password', web('password', 'POST', ['lama' => $argv[1], 'baru' => 'rahasia-baru-1'])['status'] === 200 && web('semua')['status'] === 200);
[$mine, $cookie] = [$cookie, $other];
check('perangkat lain dikeluarkan', web('semua')['status'] === 401);
$cookie = $mine;
check('kembalikan password', web('password', 'POST', ['lama' => 'rahasia-baru-1', 'baru' => $argv[1]])['status'] === 200);
check('keluar', web('keluar', 'POST')['status'] === 200 && web('semua')['status'] === 401);
