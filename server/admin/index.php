<?php
declare(strict_types=1);

/** Panel admin PVTK. Dijalankan hanya di 127.0.0.1 (php -S); HTTPS ditangani server.php (src/Panel.php). Lihat install.sh. */
foreach (['Packet', 'Database', 'World', 'Stats', 'Data', 'Monsters', 'Pets', 'Gear', 'Library', 'Items', 'Quests', 'Sprites', 'Skills'] as $file) {
    require_once __DIR__ . "/../src/$file.php";
}
require __DIR__ . '/fields.php';
$config = require __DIR__ . '/../config.php';
$db = new Database($config['db']);
Data::load($db);

$nonce = base64_encode(random_bytes(12));
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
session_name('pvtk_admin');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'cookie_secure' => getenv('PVTK_ADMIN_TLS') === '1',
    'use_strict_mode' => true, 'gc_maxlifetime' => 28800]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function h(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES);
}
function go(string $to, string $message = '', bool $ok = true): never
{
    if ($message !== '') {
        $_SESSION['flash'] = [$message, $ok];
    }
    header("Location: $to", true, 303);
    exit;
}
function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}
function select(string $name, array $options, mixed $value, string $label, ?string $empty = null): string
{
    $o = $empty === null ? '' : '<option value="">' . h($empty) . '</option>';
    foreach ($options as $k => $text) {
        $o .= '<option value="' . h($k) . '"' . ($value !== null && (string)$k === (string)$value ? ' selected' : '') . '>' . h($text) . '</option>';
    }
    return '<select name="' . h($name) . '" aria-label="' . h($label) . "\">$o</select>";
}
function page(string $title, string $body, string $here = ''): never
{
    global $nonce;
    $menu = '';
    if (!empty($_SESSION['admin'])) {
        foreach (['players' => 'Pemain'] + array_map(static fn($p) => $p[0], PAGES) + ['settings' => 'Pengaturan'] as $id => $label) {
            $menu .= '<a href="?p=' . $id . '"' . ($id === $here ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
        }
        $menu = "<nav>$menu</nav>";
    }
    $flash = '';
    if (isset($_SESSION['flash'])) {
        [$text, $ok] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $flash = '<p role="status" class="' . ($ok ? 'ok' : 'bad') . '">' . h($text) . '</p>';
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . h($title) . ' - Admin PVTK</title><style nonce="' . $nonce . '">' . file_get_contents(__DIR__ . '/style.css') . '</style></head><body><header><b>Admin PVTK</b>'
        . "$menu</header><main><h1>" . h($title) . "</h1>$flash$body</main><script nonce=\"$nonce\">" . file_get_contents(__DIR__ . '/map.js') . '</script></body></html>';
    exit;
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    go('?', 'Sesi berakhir, silakan ulangi.', false);
}
$here = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'players';

// --- masuk dan keluar ---
if (empty($_SESSION['admin']) || $_SESSION['admin'] < time() - 28800) {
    unset($_SESSION['admin']);
    if ($post) {
        [$fails, $since] = array_map('intval', explode(',', Data::$settings['admin_fails'] ?? '0,0'));
        if ($since < time() - 600) {
            [$fails, $since] = [0, time()];
        }
        if ($fails >= 10) {
            go('?', 'Terlalu banyak percobaan, coba lagi 10 menit.', false);
        }
        if (!password_verify((string)($_POST['password'] ?? ''), Data::$settings['admin_hash'] ?? '')) {
            Data::set($db, 'admin_fails', ($fails + 1) . ",$since");
            go('?', 'Password salah.', false);
        }
        Data::set($db, 'admin_fails', '0,0');
        session_regenerate_id(true);
        $_SESSION['admin'] = time();
        go('?p=players');
    }
    page('Masuk', '<form method="post" class="card">' . csrf() . '<label>Password admin<input type="password" name="password" autocomplete="current-password" required autofocus></label><button>Masuk</button></form>');
}
if ($post && $here === 'logout') {
    session_destroy();
    header('Location: ?', true, 303);
    exit;
}

// --- pemain dan akun ---
if ($here === 'players') {
    $id = (int)($_GET['id'] ?? 0);
    $pets = new Pets($db);
    $items = new Items($db, $pets, new Gear($db));
    if ($post && $id === 0) {
        $user = trim((string)($_POST['username'] ?? ''));
        if (!preg_match('/^\w{4,20}$/u', $user)) {
            go('?p=players', 'Username harus 4-20 huruf atau angka.', false);
        }
        $pass = bin2hex(random_bytes(4));
        $db->run('INSERT INTO accounts(username,password) VALUES(?,?) ON CONFLICT(username) DO UPDATE SET password=excluded.password',
            [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        go('?p=players', "Akun $user siap. Password baru: $pass (catat sekarang).");
    }
    if ($id === 0) {
        $rows = '';
        foreach ($db->run('SELECT a.*, c.username FROM actors a JOIN accounts c ON c.id=a.account_id ORDER BY a.level DESC, a.id')->fetchAll() as $a) {
            $rows .= '<tr><td><a href="?p=players&amp;id=' . $a['id'] . '">' . h($a['name']) . '</a></td><td>' . h($a['username']) . '</td><td>' . $a['level']
                . '</td><td>' . number_format((int)$a['money'], 0, ',', '.') . '</td></tr>';
        }
        page('Pemain', ($rows ? "<div class=\"scroll\"><table><thead><tr><th>Karakter</th><th>Akun</th><th>Level</th><th>Silver</th></tr></thead><tbody>$rows</tbody></table></div>"
            : '<p>Belum ada karakter.</p>') . '<form method="post" class="card">' . csrf()
            . '<h2>Buat akun atau ganti password</h2><label>Username<input name="username" required></label><button>Buat password baru</button></form>', $here);
    }
    $a = $db->run('SELECT * FROM actors WHERE id=?', [$id])->fetch() ?: go('?p=players', 'Karakter tidak ditemukan.', false);
    $maps = array_filter(World::NAMES, static fn($m) => World::allowed($m, World::isEastern((int)$a['job'])), ARRAY_FILTER_USE_KEY);
    if ($post) {
        $do = $_POST['do'] ?? '';
        if ($do === 'stats') {
            foreach (['level' => 60, 'exp' => 1000000, 'money' => 2000000000] as $k => $max) {
                $v[$k] = filter_var($_POST[$k] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => $k === 'level' ? 1 : 0, 'max_range' => $max]]);
                if ($v[$k] === false) {
                    go("?p=players&id=$id", "Isian $k tidak sah (maksimum $max).", false);
                }
            }
            $v['exp'] = min($v['exp'], Stats::expMax($v['level']) - 1);
            $db->run('UPDATE actors SET level=?, exp=?, money=? WHERE id=?', [$v['level'], $v['exp'], $v['money'], $id]);
            $db->run('UPDATE pets SET level=MIN(level,?) WHERE actor_id=?', [$v['level'], $id]);
            $map = (int)($_POST['map'] ?? 0);
            if ($map && isset($maps[$map])) {
                $db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE id=?', [$map, ...World::entry($map), $id]);
            }
        } elseif ($do === 'item') {
            $item = (int)($_POST['item'] ?? 0);
            $count = max(1, min(99, (int)($_POST['count'] ?? 1)));
            if (!isset(Data::$goods[$item])) {
                go("?p=players&id=$id", 'Barang tidak dikenal.', false);
            }
            $count = min($count, Data::$goods[$item][7]);
            if (!$items->add($id, $item, $count)) {
                go("?p=players&id=$id", 'Tas pemain penuh.', false);
            }
        } elseif ($do === 'reset') {
            $db->run('UPDATE actors SET add_str=0, add_con=0, add_agi=0, add_int=0, add_wis=0 WHERE id=?', [$id]);
            $db->run('DELETE FROM skills WHERE actor_id=?', [$id]);
        }
        go("?p=players&id=$id", 'Tersimpan. Pemain perlu keluar lalu masuk lagi untuk melihatnya.');
    }
    $num = static fn(string $l, string $n) => "<label>$l<input type=\"number\" name=\"$n\" min=\"0\" value=\"" . h($a[$n]) . '" required></label>';
    $have = '';
    foreach ($db->run('SELECT * FROM items WHERE actor_id=? ORDER BY slot', [$id])->fetchAll() as $r) {
        $have .= '<li>' . h((Data::$goods[$r['item_id']][0] ?? $r['item_id']) . " x$r[qty]") . '</li>';
    }
    foreach ($pets->all($id) as $r) {
        $have .= '<li>Pet: ' . h("$r[name], level $r[level]") . ((int)$r['slot'] === Pets::ACTIVE ? ' (aktif)' : '') . '</li>';
    }
    page($a['name'], '<p>Minta pemain keluar dulu sebelum datanya diubah.</p><form method="post" class="card">' . csrf() . '<input type="hidden" name="do" value="stats">'
        . $num('Level', 'level') . $num('EXP', 'exp') . $num('Silver', 'money') . '<label>Pindahkan ke peta' . select('map', $maps, null, 'Peta', 'Jangan pindahkan')
        . '</label><button>Simpan</button></form><form method="post" class="card">' . csrf() . '<input type="hidden" name="do" value="item"><h2>Isi tas</h2><ul>'
        . ($have ?: '<li>Kosong</li>') . '</ul><label>Beri barang' . select('item', names(Data::$goods), null, 'Barang')
        . '</label><label>Jumlah<input type="number" name="count" min="1" max="99" value="1"></label><button>Beri</button></form><form method="post" class="card">' . csrf()
        . '<input type="hidden" name="do" value="reset"><h2>Atur ulang poin</h2><p>Semua poin atribut dan skill dikembalikan untuk dibagi lagi. Silver yang dipakai belajar skill tidak kembali.</p><button class="danger">Atur ulang poin</button></form>', $here);
}

// --- pengaturan umum ---
if ($here === 'settings') {
    if ($post) {
        foreach (['exp' => 'EXP', 'exp_high' => 'EXP level atas', 'silver' => 'Silver'] as $k => $label) {
            $v = filter_var($_POST[$k] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
            if ($v === false) {
                go('?p=settings', "$label harus angka 0 sampai 10000.", false);
            }
            Data::set($db, $k, (string)$v);
        }
        Data::set($db, 'notice', mb_substr(trim((string)($_POST['notice'] ?? '')), 0, 500));
        Data::set($db, 'register', in_array($_POST['register'] ?? '', ['0', '1'], true) ? $_POST['register'] : '');
        Data::touch($db);
        go('?p=settings', 'Pengaturan tersimpan.');
    }
    $s = Data::$settings;
    page('Pengaturan', '<form method="post" class="card">' . csrf()
        . '<label>EXP dari pertarungan (%)<input type="number" name="exp" min="0" max="10000" value="' . h($s['exp']) . '" required></label>'
        . '<label>EXP mulai level ' . Data::HIGH_LEVEL . ' (%)<input type="number" name="exp_high" min="0" max="10000" value="' . h($s['exp_high']) . '" required></label><p class="hint">Berlaku untuk pertarungan dan quest, dikalikan dengan EXP pertarungan di atas.</p>'
        . '<label>Silver dari pertarungan (%)<input type="number" name="silver" min="0" max="10000" value="' . h($s['silver']) . '" required></label>'
        . '<p class="hint">100 = normal, 200 = dua kali lipat. EXP dan silver pertarungan tidak mengubah hadiah quest.</p>'
        . '<label>Pengumuman saat membuka game<textarea name="notice" maxlength="500" rows="4">' . h($s['notice']) . '</textarea></label><label>Pendaftaran akun dari dalam game'
        . select('register', ['' => 'Ikuti setelan server', '0' => 'Ditutup', '1' => 'Dibuka'], $s['register'], 'Pendaftaran')
        . '</label><button>Simpan</button></form><form method="post" action="?p=logout">' . csrf() . '<button class="plain">Keluar dari panel</button></form>', $here);
}

// --- data permainan ---
if (!isset(PAGES[$here])) {
    http_response_code(404);
    page('Halaman tidak ada', '<p><a href="?p=players">Kembali ke daftar pemain</a></p>');
}
[$title, $about, $range] = PAGES[$here];
$list = Data::${$here};
$builtin = Data::defaults()[$here];
$label = static fn(int $id) => $here === 'spawn' ? World::name($id) : ($here === 'npc' ? $list[$id][1] : ($here === 'group' ? fields('group')[0][2][$list[$id][0]] . " x{$list[$id][1]}" : $list[$id][0]));
if (!isset($_GET['id'])) {
    $rows = '';
    $changed = array_flip($db->run('SELECT id FROM game_data WHERE kind=?', [$here])->fetchAll(PDO::FETCH_COLUMN));
    foreach (array_keys($list) as $id) {
        $r = $list[$id];
        $note = match ($here) {
            'item' => $r[8] ? "$r[3] silver" : 'tidak dijual',
            'pet' => ['Biasa', 'Bagus', 'Langka', 'Epik', 'Legenda'][$r[3]] . ', ' . Pets::TRAITS[$r[4]],
            'petskill' => Pets::KINDS[$r[7]] . ($r[6] ? '' : ', pasif'),
            'equip' => Gear::TYPES[$r[1]] . ", Lv $r[2], " . Gear::CLASSES[$r[4]],
            'monster' => "Lv $r[2], HP $r[3], serangan $r[4]-$r[5]",
            'group' => $r[2] ? 'dibantu ' . Monsters::FIGHTERS[$r[2]][0] : 'tanpa pembantu',
            'spawn' => count($r) . ' kelompok',
            'npc' => World::name($r[0]) . " ($r[2], $r[3])",
            'quest' => ['Semua', 'Barat', 'Timur'][$r[11]] . ", $r[6] EXP, $r[7] silver",
            'skill' => [1 => 'Swordsman', 'Taoist', 'Warrior', 'Mage'][$r[7]] . ", mulai Lv $r[2]",
            'dungeon' => "Lv $r[1], " . ($r[2] ? "{$r[2]}x sehari" : 'tanpa batas') . ($r[5] ? '' : ', ditutup'),
        };
        $rows .= "<tr><td>$id</td><td><a href=\"?p=$here&amp;id=$id\">" . h($label($id)) . '</a>' . (isset($changed[$id]) ? ' <small>diubah</small>' : '') . '</td><td>' . h($note) . '</td></tr>';
    }
    page($title, '<p>' . h($about) . '</p>' . ($range ? "<p><a class=\"button\" href=\"?p=$here&amp;id=new\">Tambah</a></p>" : '')
        . "<div class=\"scroll\"><table><thead><tr><th>ID</th><th>Nama</th><th>Isi</th></tr></thead><tbody>$rows</tbody></table></div>", $here);
}
$new = $_GET['id'] === 'new' && $range;
$id = $new ? null : (int)$_GET['id'];
if (!$new && !isset($list[$id])) {
    go("?p=$here", 'Data tidak ditemukan.', false);
}
$error = '';
$row = $new ? null : $list[$id];
if ($post) {
    $db->pdo->beginTransaction();
    try {
        if (($_POST['do'] ?? '') === 'reset' && !$new) {
            $db->run('DELETE FROM game_data WHERE kind=? AND id=?', [$here, $id]);
            $done = isset($builtin[$id]) ? 'Dikembalikan ke bawaan.' : 'Dihapus.';
            if ($here === 'dungeon' && !isset($builtin[$id])) {
                $db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE map=?', [World::VILLAGE, ...World::START, $id]);
            }
        } else {
            $row = parseForm($here, $row ?? [], $_POST);
            if ($new) {
                for ($id = $range[0]; isset($list[$id]) && $id <= $range[1]; $id++);
                if ($id > $range[1]) {
                    throw new InvalidArgumentException('Tempat untuk data baru sudah habis.');
                }
            }
            $db->run('INSERT OR REPLACE INTO game_data(kind,id,json) VALUES(?,?,?)', [$here, $id, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $done = 'Tersimpan. Berlaku saat pemain membuka peta, toko, atau quest berikutnya.';
        }
        Data::load($db);
        if ($problem = Data::problem($db)) {
            throw new InvalidArgumentException($problem);
        }
        Data::touch($db);
        $db->pdo->commit();
        go("?p=$here", $done);
    } catch (InvalidArgumentException $e) {
        $db->pdo->rollBack();
        Data::load($db);
        $error = '<p role="alert" class="bad">' . h($e->getMessage()) . ' Belum ada yang disimpan.</p>';
    }
}
$form = '';
foreach (fields($here) as $i => $f) {
    [$text, $type] = $f;
    $value = $post ? ($_POST["f$i"] ?? null) : ($here === 'spawn' ? $row : ($row[$i] ?? null));
    $name = "f$i";
    $hint = is_string($f[count($f) - 1]) && count($f) > 3 ? '<span class="hint">' . h($f[count($f) - 1]) . '</span>' : '';
    if ($type === 'fixed') {
        continue;
    }
    if (in_array($type, ['text', 'long', 'int', 'select'], true)) {
        $value = is_scalar($value) ? $value : null;
        $form .= '<label>' . h($text) . match ($type) {
            'text' => "<input name=\"$name\" maxlength=\"$f[2]\" value=\"" . h($value) . '" required>',
            'long' => "<textarea name=\"$name\" maxlength=\"$f[2]\" rows=\"3\" required>" . h($value) . '</textarea>',
            'int' => "<input type=\"number\" name=\"$name\" min=\"$f[2]\" max=\"$f[3]\" value=\"" . h($value ?? $f[2]) . '" required>',
            'select' => select($name, $f[2], $value, $text),
        } . "$hint</label>";
        continue;
    }
    $value = is_array($value) ? $value : [];
    $cell = static fn($r, $k) => is_array($r) && is_scalar($r[$k] ?? null) ? $r[$k] : null;
    $form .= '<fieldset><legend>' . h($text) . '</legend>';
    if ($type === 'attack') {
        $form .= '<p class="hint">Kosongkan jenis serangan untuk skill pasif.</p><div class="row">' . select("{$name}[0]", ATTACKS, $cell($value, 0) === '' ? null : $cell($value, 0), 'Jenis serangan', 'Pasif')
            . select("{$name}[1]", TARGETS, $cell($value, 1), 'Sasaran') . "<input type=\"number\" name=\"{$name}[2]\" min=\"0\" max=\"1000\" aria-label=\"Biaya MP\" placeholder=\"MP\" value=\"" . h($cell($value, 2) ?? 8) . '">'
            . select("{$name}[3]", ANIMATIONS, $cell($value, 3), 'Animasi')
            . "<input type=\"number\" name=\"{$name}[4]\" min=\"0\" max=\"9\" aria-label=\"Lama efek dalam ronde\" value=\"" . h($cell($value, 4) ?? 0) . '"></div><p class="hint">Angka terakhir: lama efek dalam ronde, untuk skill penguat. 0 = sekali pakai.</p>';
    } elseif ($type === 'gears') {
        $form .= $here === 'quest' ? '<p class="hint">Pemain hanya menerima yang cocok untuk kelasnya.</p>' : '';
        for ($k = 0; $k < ($f[3] ?? 5); $k++) {
            $form .= select("{$name}[$k]", $f[2], is_scalar($value[$k] ?? null) ? $value[$k] : null, $text, 'Tidak ada');
        }
    } elseif ($type === 'hunts') {
        for ($k = 0; $k < 3; $k++) {
            $r = $value[$k] ?? null;
            $form .= '<div class="row">' . select("{$name}[$k][0]", $f[2], $cell($r, 0), 'Monster buruan', 'Tidak ada')
                . "<input type=\"number\" name=\"{$name}[$k][1]\" min=\"1\" max=\"99\" aria-label=\"Jumlah\" value=\"" . h($cell($r, $post ? 1 : 2) ?? 1) . '"></div>';
        }
    } else {                                                  // spawns
        $map = $here === 'spawn' ? $id : (int)(is_scalar($_POST['f4'] ?? null) ? $_POST['f4'] : ($row[4] ?? World::FOREST));
        $map = isset(World::NAMES[World::theme($map)]) ? World::theme($map) : World::FOREST;
        $form .= '<p class="hint">Pilih baris, lalu ketuk kotak di peta. Kotak gelap tidak bisa dipakai. Kosongkan nama kelompok untuk menghapus.</p>' . mapPicker($map, $value)
            . ($here === 'dungeon' ? '<p class="hint">Gambar mengikuti bentuk peta yang tersimpan. Setelah mengganti bentuk, simpan dulu lalu atur letaknya.</p>' : '');
        $value = array_values($value);
        for ($k = 0; $k < count($value) + 4; $k++) {
            $r = $value[$k] ?? null;
            $form .= '<div class="row spawn"><b>' . ($k + 1) . '</b>' . select("{$name}[$k][0]", $f[2], $cell($r, 0), 'Kelompok monster', 'Kosong')
                . "<input type=\"number\" name=\"{$name}[$k][1]\" min=\"0\" max=\"27\" aria-label=\"X\" placeholder=\"X\" value=\"" . h($cell($r, 1)) . '">'
                . "<input type=\"number\" name=\"{$name}[$k][2]\" min=\"0\" max=\"34\" aria-label=\"Y\" placeholder=\"Y\" value=\"" . h($cell($r, 2)) . '"></div>';
        }
    }
    $form .= '</fieldset>';
}
function mapPicker(int $map, array $rows): string
{
    $cells = '';
    for ($y = 0; $y < World::HEIGHT; $y++) {
        for ($x = 0; $x < World::WIDTH; $x++) {
            if (World::blocked($map, $x, $y)) {
                $cells .= "<rect x=\"$x\" y=\"$y\" width=\"1\" height=\"1\"/>";
            }
        }
    }
    return '<svg class="map" viewBox="0 0 28 35" role="img" aria-label="Peta letak monster"><g class="wall">' . $cells . '</g><g id="marks"></g></svg>';
}
$back = "<p><a href=\"?p=$here\">Kembali ke " . h($title) . '</a></p>';
$reset = $new || !$db->run('SELECT 1 FROM game_data WHERE kind=? AND id=?', [$here, $id])->fetch() ? ''
    : '<form method="post" class="card">' . csrf() . '<input type="hidden" name="do" value="reset"><button class="danger">' . (isset($builtin[$id]) ? 'Kembalikan ke bawaan' : 'Hapus') . '</button></form>';
page($new ? "Tambah $title" : "$title: " . $label($id), "$back$error<form method=\"post\" class=\"card\">" . csrf() . "$form<button>Simpan</button></form>$reset", $here);
