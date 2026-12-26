<?php
declare(strict_types=1);

/**
 * API panel admin PVTK (JSON) dan berkas tampilannya. Tampilan: ../panel (React), hasil jadinya di admin/web.
 * Dijalankan hanya di 127.0.0.1 (php -S); HTTPS ditangani server.php (src/Panel.php). Lihat install.sh.
 */
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
$path = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!str_starts_with($path, '/api/')) {
    $types = ['js' => 'text/javascript', 'css' => 'text/css'];
    if (preg_match('~^/assets/([\w-]+)\.(js|css)$~', $path, $m) && is_file($file = __DIR__ . "/web/assets/$m[1].$m[2]")) {
        header('Content-Type: ' . $types[$m[2]] . '; charset=utf-8');
        header('Cache-Control: public, max-age=31536000, immutable');
    } else {
        $file = __DIR__ . '/web/index.html';
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code($path === '/' ? 200 : 404);
    }
    ob_start('ob_gzhandler');
    readfile($file);
    exit;
}

foreach (['Packet', 'Database', 'World', 'Stats', 'Data', 'Monsters', 'Pets', 'Gear', 'Library', 'Items', 'Quests', 'Sprites', 'Skills'] as $file) {
    require_once __DIR__ . "/../src/$file.php";
}
require __DIR__ . '/fields.php';
header('Cache-Control: no-store');
session_name('pvtk_admin');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'cookie_secure' => getenv('PVTK_ADMIN_TLS') === '1',
    'use_strict_mode' => true, 'gc_maxlifetime' => 28800, 'cache_limiter' => '']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function send(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    ob_start('ob_gzhandler');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}
function done(string $message, array $more = []): never
{
    send(['pesan' => $message] + $more);
}
function fail(string $message, int $status = 422): never
{
    send(['salah' => $message], $status);
}
/** Pilihan sebagai daftar [nilai, tulisan]; objek JSON berkunci angka diurutkan ulang oleh browser. */
function choices(array $options): array
{
    return array_map(static fn($k, $v) => [$k, $v], array_keys($options), $options);
}

$method = $_SERVER['REQUEST_METHOD'];
$part = explode('/', substr($path, 5));
$raw = $method === 'GET' ? '' : (string)file_get_contents('php://input');
if ($method !== 'GET' && !hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) {
    fail('Sesi berakhir, muat ulang halaman lalu coba lagi.', 419);
}
$admin = ($_SESSION['admin'] ?? 0) > time() - 28800;
if ($part[0] === 'sesi') {
    send(['masuk' => $admin, 'csrf' => $_SESSION['csrf']]);
}
$body = [];
if ($raw !== '' && $part[0] !== 'gambar') {
    $body = json_decode($raw, true, 16);
    if (!is_array($body)) {
        fail('Isian tidak terbaca.', 400);
    }
    array_walk_recursive($body, static function (&$v): void {         // pemeriksa di fields.php menerima teks, seperti isian formulir
        $v = is_scalar($v) ? (string)$v : '';
    });
}
$text = static fn(string $k): string => is_string($body[$k] ?? null) ? $body[$k] : '';
$config = require __DIR__ . '/../config.php';
$db = new Database($config['db']);
Data::load($db);

if ($part[0] === 'masuk' && $method === 'POST') {
    [$fails, $since] = array_map('intval', explode(',', Data::$settings['admin_fails'] ?? '0,0'));
    if ($since < time() - 600) {
        [$fails, $since] = [0, time()];
    }
    if ($fails >= 10) {
        fail('Terlalu banyak percobaan, coba lagi 10 menit.', 429);
    }
    if (!password_verify($text('password'), Data::$settings['admin_hash'] ?? '')) {
        Data::set($db, 'admin_fails', ($fails + 1) . ",$since");
        fail('Password salah.', 401);
    }
    Data::set($db, 'admin_fails', '0,0');
    session_regenerate_id(true);
    $_SESSION['admin'] = time();
    done('Selamat datang.');
}
if (!$admin) {
    unset($_SESSION['admin']);
    fail('Silakan masuk dulu.', 401);
}
if ($part[0] === 'keluar' && $method === 'POST') {
    session_destroy();
    done('Sudah keluar.');
}
session_write_close();

// --- paket gambar dari APK (dibuat alat/buat-gambar.py, tidak disimpan di repo) ---
if ($part[0] === 'gambar') {
    $file = dirname($config['db']) . '/gambar-pvtk.json';
    if ($method === 'PUT') {
        $pack = strlen($raw) <= 12_000_000 ? json_decode($raw, true, 8) : null;
        $list = is_array($pack) && ($pack['versi'] ?? 0) === 1 && is_array($pack['gambar'] ?? null) ? $pack['gambar'] : [];
        foreach ($list as $key => $data) {
            $head = is_string($data) ? base64_decode(substr($data, 0, 16), true) : false;
            if (!preg_match('~^[a-z]{3,10}/\d{1,5}$~', (string)$key) || !$head || !preg_match('~^[A-Za-z0-9+/]+=*$~D', $data)
                || (!str_starts_with($head, "\x89PNG") && !str_starts_with($head, 'RIFF'))) {
                fail('Berkas ini bukan paket gambar PVTK yang benar.');
            }
        }
        if (!$list) {
            fail('Berkas ini bukan paket gambar PVTK yang benar.');
        }
        if (@file_put_contents("$file.baru", json_encode($list, JSON_UNESCAPED_SLASHES)) === false || !rename("$file.baru", $file)) {
            fail('Gambar tidak bisa disimpan di server.', 500);
        }
        done(count($list) . ' gambar terpasang.');
    }
    header('Content-Type: application/json');
    if (is_file($file)) {
        header('Cache-Control: private, max-age=31536000, immutable');     // alamatnya membawa ?v= yang berganti tiap unggahan
        readfile($file);
    } else {
        echo '{}';
    }
    exit;
}

// --- semua data permainan beserta bentuk formulirnya ---
if ($part[0] === 'semua') {
    $out = ['halaman' => [], 'data' => [], 'diubah' => [], 'bawaan' => [], 'peta' => [],
        'pilihan' => ['serangan' => choices(ATTACKS), 'sasaran' => choices(TARGETS), 'efek' => choices(ANIMATIONS)],
        'gambar' => (int)@filemtime(dirname($config['db']) . '/gambar-pvtk.json'), 'level_atas' => Data::HIGH_LEVEL];
    $builtin = Data::defaults();
    Data::load($db);
    foreach (PAGES as $kind => [$title, $about, $range]) {
        $columns = [];
        foreach (fields($kind) as $i => $f) {
            [$label, $type] = $f;
            $options = is_array($f[2] ?? null) ? choices($f[2]) : null;
            $columns[] = ['nama' => $label, 'tipe' => $type, 'pilihan' => $options, 'gambar' => PICTURES[$kind][$i] ?? null,
                'min' => $type === 'int' ? $f[2] : null, 'maks' => match ($type) { 'int' => $f[3], 'text', 'long' => $f[2], 'gears' => $f[3] ?? 5, default => null },
                'petunjuk' => count($f) > 3 && is_string($f[count($f) - 1]) ? $f[count($f) - 1] : null];
        }
        $out['halaman'][] = ['jenis' => $kind, 'judul' => $title, 'tentang' => $about, 'tambah' => $range !== null, 'kolom' => $columns];
        $out['data'][$kind] = choices(Data::${$kind});
        $out['bawaan'][$kind] = array_keys($builtin[$kind]);
        $out['diubah'][$kind] = array_map('intval', $db->run('SELECT id FROM game_data WHERE kind=?', [$kind])->fetchAll(PDO::FETCH_COLUMN));
    }
    foreach (World::NAMES as $map => $name) {
        $walls = [];
        for ($y = 0; $y < World::HEIGHT; $y++) {
            for ($x = 0, $line = ''; $x < World::WIDTH; $x++) {
                $line .= World::blocked($map, $x, $y) ? '#' : '.';
            }
            $walls[] = $line;
        }
        $out['peta'][] = ['id' => $map, 'nama' => $name, 'dinding' => $walls];
    }
    send($out);
}

// --- simpan, kembalikan, atau hapus satu data ---
if ($part[0] === 'data' && isset(PAGES[$part[1] ?? '']) && isset($part[2])) {
    $kind = $part[1];
    $range = PAGES[$kind][2];
    $list = Data::${$kind};
    $new = $part[2] === 'baru' && $range && $method === 'PUT';
    $id = (int)$part[2];
    if (!$new && !isset($list[$id])) {
        fail('Data tidak ditemukan.', 404);
    }
    $db->pdo->beginTransaction();
    try {
        if ($method === 'DELETE') {
            $db->run('DELETE FROM game_data WHERE kind=? AND id=?', [$kind, $id]);
            $builtin = isset(Data::defaults()[$kind][$id]);
            $done = $builtin ? 'Dikembalikan ke bawaan.' : 'Dihapus.';
            if ($kind === 'dungeon' && !$builtin) {
                $db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE map=?', [World::VILLAGE, ...World::START, $id]);
            }
        } elseif ($method === 'PUT') {
            $form = [];
            foreach (is_array($body['isi'] ?? null) ? $body['isi'] : [] as $i => $v) {
                $form["f$i"] = $v;
            }
            $row = parseForm($kind, $new ? [] : $list[$id], $form);
            if ($new) {
                for ($id = $range[0]; isset($list[$id]) && $id <= $range[1]; $id++);
                if ($id > $range[1]) {
                    throw new InvalidArgumentException('Tempat untuk data baru sudah habis.');
                }
            }
            $db->run('INSERT OR REPLACE INTO game_data(kind,id,json) VALUES(?,?,?)', [$kind, $id, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $done = 'Tersimpan. Berlaku saat pemain membuka peta, toko, atau quest berikutnya.';
        } else {
            throw new InvalidArgumentException('Perintah tidak dikenal.');
        }
        Data::load($db);
        if ($problem = Data::problem($db)) {
            throw new InvalidArgumentException($problem);
        }
        Data::touch($db);
        $db->pdo->commit();
    } catch (InvalidArgumentException $e) {
        $db->pdo->rollBack();
        fail($e->getMessage() . ' Belum ada yang disimpan.');
    }
    done($done, ['id' => $id]);
}

// --- pengaturan umum ---
if ($part[0] === 'setelan') {
    if ($method === 'PUT') {
        $values = [];
        foreach (['exp' => 'EXP', 'exp_high' => 'EXP level atas', 'silver' => 'Silver'] as $k => $label) {
            $v = filter_var($text($k), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
            if ($v === false) {
                fail("$label harus angka 0 sampai 10000.");
            }
            $values[$k] = (string)$v;
        }
        $values['notice'] = mb_substr(trim($text('notice')), 0, 500);
        $values['register'] = in_array($text('register'), ['0', '1'], true) ? $text('register') : '';
        foreach ($values as $k => $v) {
            Data::set($db, $k, $v);
        }
        Data::touch($db);
        done('Pengaturan tersimpan.');
    }
    send(array_intersect_key(Data::$settings, array_flip(['exp', 'exp_high', 'silver', 'notice', 'register'])));
}

// --- akun dan pemain ---
if ($part[0] === 'akun' && $method === 'POST') {
    $user = trim($text('username'));
    if (!preg_match('/^\w{4,20}$/u', $user)) {
        fail('Username harus 4-20 huruf atau angka.');
    }
    $pass = bin2hex(random_bytes(4));
    $db->run('INSERT INTO accounts(username,password) VALUES(?,?) ON CONFLICT(username) DO UPDATE SET password=excluded.password',
        [$user, password_hash($pass, PASSWORD_DEFAULT)]);
    done("Akun $user siap.", ['username' => $user, 'password' => $pass]);
}
if ($part[0] === 'pemain') {
    if (!isset($part[1])) {
        send(['pemain' => $db->run('SELECT a.id, a.name, a.level, a.money, a.job, a.map, c.username FROM actors a JOIN accounts c ON c.id=a.account_id ORDER BY a.level DESC, a.id')->fetchAll()]);
    }
    $id = (int)$part[1];
    $pets = new Pets($db);
    $a = $db->run('SELECT * FROM actors WHERE id=?', [$id])->fetch() ?: fail('Karakter tidak ditemukan.', 404);
    $maps = array_filter(World::NAMES, static fn($m) => World::allowed($m, World::isEastern((int)$a['job'])), ARRAY_FILTER_USE_KEY);
    if ($method === 'GET') {
        send(['id' => $id, 'name' => $a['name'], 'level' => (int)$a['level'], 'exp' => (int)$a['exp'], 'money' => (int)$a['money'], 'job' => (int)$a['job'],
            'expMax' => Stats::expMax((int)$a['level']), 'peta' => World::name((int)$a['map']), 'pilihanPeta' => choices($maps),
            'barang' => array_map(static fn($r) => [(int)$r['item_id'], (int)$r['qty']], $db->run('SELECT item_id, qty FROM items WHERE actor_id=? ORDER BY slot', [$id])->fetchAll()),
            'pet' => array_map(static fn($r) => ['nama' => $r['name'], 'level' => (int)$r['level'], 'jenis' => (int)$r['species'], 'aktif' => (int)$r['slot'] === Pets::ACTIVE], $pets->all($id))]);
    }
    $saved = 'Pemain perlu keluar lalu masuk lagi untuk melihatnya.';
    switch ($part[2] ?? '') {
        case 'status':
            foreach (['level' => ['Level', 60], 'exp' => ['EXP', 1000000], 'money' => ['Silver', 2000000000]] as $k => [$label, $max]) {
                $v[$k] = filter_var($text($k), FILTER_VALIDATE_INT, ['options' => ['min_range' => $k === 'level' ? 1 : 0, 'max_range' => $max]]);
                if ($v[$k] === false) {
                    fail("$label tidak sah, maksimum " . number_format($max, 0, ',', '.') . '.');
                }
            }
            $v['exp'] = min($v['exp'], Stats::expMax($v['level']) - 1);
            $db->run('UPDATE actors SET level=?, exp=?, money=? WHERE id=?', [$v['level'], $v['exp'], $v['money'], $id]);
            $db->run('UPDATE pets SET level=MIN(level,?) WHERE actor_id=?', [$v['level'], $id]);
            $map = (int)$text('map');
            if ($map && isset($maps[$map])) {
                $db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE id=?', [$map, ...World::entry($map), $id]);
            }
            done("Tersimpan. $saved");
        case 'barang':
            $item = (int)$text('item');
            if (!isset(Data::$goods[$item])) {
                fail('Barang tidak dikenal.');
            }
            $count = min(max(1, min(99, (int)$text('count'))), Data::$goods[$item][7]);
            if (!(new Items($db, $pets, new Gear($db)))->add($id, $item, $count)) {
                fail('Tas pemain penuh.');
            }
            done("Barang masuk ke tas. $saved");
        case 'reset':
            $db->run('UPDATE actors SET add_str=0, add_con=0, add_agi=0, add_int=0, add_wis=0 WHERE id=?', [$id]);
            $db->run('DELETE FROM skills WHERE actor_id=?', [$id]);
            done("Poin dikembalikan. $saved");
    }
}
fail('Alamat tidak dikenal.', 404);
