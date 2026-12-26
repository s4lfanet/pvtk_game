<?php
declare(strict_types=1);

/**
 * Bentuk formulir tiap jenis data. Urutan kolom = urutan isi array di Data.
 * Jenis kolom: text (maks huruf), long, int (min, maks), select (pilihan), hunts, attack, spawns.
 */
function fields(string $kind): array
{
    $monsters = names(Data::$monster);
    $groups = [];
    foreach (Data::$group as $id => [$monster, $count]) {
        $groups[$id] = (Data::$monster[$monster][0] ?? '?') . " x$count";
    }
    $people = [];
    foreach (Quests::people() as $id) {
        $people[$id] = Data::$npc[$id][1] . ' - ' . World::name(Data::$npc[$id][0]);
    }
    $sprites = [];
    foreach ([500 => 'Anjing', 501 => 'Pelayan pink', 502 => 'Naga tanah', 503 => 'Elang', 504 => 'Iblis api', 505 => 'Panda', 506 => 'Peri hijau',
        507 => 'Peri merah', 508 => 'Pemukul berhelm', 509 => 'Tengkorak emas', 510 => 'Raja tengkorak', 511 => 'Gadis kucing', 512 => 'Naga tanah bertanduk',
        513 => 'Gadis kelinci', 514 => 'Bandit golok', 515 => 'Pelayan sapu', 516 => 'Burung api', 517 => 'Panda bertopi', 518 => 'Iblis bertanduk',
        519 => 'Peri hutan', 520 => 'Valkyrie', 525 => 'Jin biru', 526 => 'Pedang hidup', 527 => 'Serigala putih', 528 => 'Naga air', 529 => 'Wanita ular',
        530 => 'Wanita ular berpedang', 531 => 'Kera api', 532 => 'Singa biru', 533 => 'Rubah ekor sembilan', 534 => 'Labu', 535 => 'Serigala mesin',
        536 => 'Penyihir api', 537 => 'Bola api', 539 => 'Iblis bersayap', 540 => 'Golem lava', 541 => 'Beruang', 542 => 'Robot putih',
        543 => 'Ksatria kuda', 545 => 'Domba hitam', 547 => 'Gorila api'] as $id => $label) {
        $sprites[$id] = $label;
    }
    foreach (Monsters::HUMANS as $id => $battle) {
        $sprites[-$id] = 'Manusia: ' . Monsters::TYPES[$id][0];
    }
    $petSprites = [];
    foreach ($sprites as $id => $label) {
        if ($id > 0) {
            $petSprites[$id - 499] = $label;
        }
    }
    $skills = [1 => 'STR', 3 => 'CON', 5 => 'AGI', 7 => 'INT', 9 => 'WIS', 12 => 'HP maksimum %', 14 => 'MP maksimum %', 25 => 'Menghindar %',
        27 => 'Kritis %', 13 => 'MP maksimum', 31 => 'Tahan tebas %', 32 => 'Tahan tusuk %', 33 => 'Tahan sihir %', 53 => 'Kecepatan', 54 => 'Akurasi', 56 => 'Akurasi sihir', 64 => 'Ketahanan status',
        67 => 'Tangkis', 133 => 'Kerusakan pedang %', 134 => 'Kerusakan golok %', 135 => 'Kerusakan senjata berat %', 137 => 'Kerusakan tongkat %', 28 => 'Serangan tebas %', 29 => 'Serangan tusuk %', 30 => 'Serangan sihir %', 49 => 'Memulihkan HP', 81 => 'Kerusakan'];
    return match ($kind) {
        'item' => [
            ['Nama', 'text', 40], ['Keterangan', 'text', 120], ['Nomor ikon', 'int', 0, 255], ['Harga (silver)', 'int', 0, 1000000],
            ['Efek saat dipakai', 'select', [49 => 'Memulihkan HP', 51 => 'Memulihkan MP', Items::PET_EGG => 'Menetaskan pet',
                Pets::EXP_TICKET => 'Menambah EXP pet', 0 => 'Khusus (batu pet)']],
            ['Nilai efek', 'int', 0, 30000, 'Jumlah HP, MP, atau EXP. Untuk telur: nomor di halaman Jenis pet.'],
            ['Kualitas', 'select', ['Biasa', 'Bagus', 'Langka', 'Epik', 'Legenda']], ['Tumpukan maksimum', 'int', 1, 99],
            ['Dijual di desa', 'select', [0 => 'Tidak', 1 => 'Pedagang ramuan', Items::PET_SHOP => 'Pedagang pet']]],
        'equip' => [
            ['Nama', 'text', 40], ['Jenis', 'select', Gear::TYPES], ['Level minimum', 'int', 1, 100], ['Kualitas', 'select', ['Biasa', 'Bagus', 'Langka', 'Epik', 'Legenda']],
            ['Kelas', 'select', Gear::CLASSES], ['Harga (silver)', 'int', 0, 1000000], ['Dijual di desa', 'select', ['Tidak', 'Ya']],
            ['Serangan minimum', 'int', 0, 30000, 'Hanya untuk senjata.'], ['Serangan maksimum', 'int', 0, 30000],
            ['Tahan tebas', 'int', 0, 30000], ['Tahan tusuk', 'int', 0, 30000], ['Tahan sihir', 'int', 0, 30000],
            ['Bonus 1', 'select', Gear::POWERS], ['Nilai bonus 1', 'int', 0, 30000], ['Bonus 2', 'select', Gear::POWERS], ['Nilai bonus 2', 'int', 0, 30000],
            ['Nomor gambar', 'int', 0, 30000, '0 = tidak mengubah penampilan. Contek dari perlengkapan lain yang sejenis.'], ['Nomor ikon', 'int', 0, 255]],
        'monster' => [
            ['Nama', 'text', 40], ['Penampilan', 'select', $sprites], ['Level', 'int', 1, 100], ['HP', 'int', 1, 1000000],
            ['Serangan minimum', 'int', 1, 30000], ['Serangan maksimum', 'int', 1, 30000], ['EXP', 'int', 0, 1000000], ['Silver', 'int', 0, 1000000],
            ['Barang jatuhan', 'select', [0 => 'Tidak ada', -1 => 'Perlengkapan acak sesuai kelas pemain'] + names(Data::$goods)], ['Peluang jatuh %', 'int', 0, 100]],
        'group' => [
            ['Monster', 'select', $monsters], ['Jumlah sekaligus', 'int', 1, 5],
            ['Pembantu pemain', 'select', [0 => 'Tidak ada'] + array_map(static fn($f) => "$f[0] (Lv $f[2])", Monsters::FIGHTERS)]],
        'spawn' => [['Kelompok monster di peta ini', 'spawns', $groups]],
        'npc' => [['Peta', 'fixed'], ['Nama', 'text', 40], ['Posisi X', 'int', 0, 27], ['Posisi Y', 'int', 0, 34], ['Tipe', 'fixed'], ['Ucapan', 'text', 160]],
        'quest' => [
            ['Judul', 'text', 40], ['NPC pemberi', 'select', $people], ['NPC tujuan', 'select', $people], ['Ringkasan', 'text', 120],
            ['Kalimat tawaran', 'long', 400, '{1} diganti nama pemain.'], ['Kalimat selesai', 'long', 400], ['EXP', 'int', 0, 1000000], ['Silver', 'int', 0, 30000],
            ['Buruan', 'hunts', $monsters], ['Hadiah barang', 'select', [0 => 'Tidak ada'] + names(Data::$item)],
            ['Terbuka setelah quest', 'select', [0 => 'Langsung terbuka'] + names(Data::$quest)],
            ['Faksi', 'select', ['Semua', 'Barat (Warrior, Mage)', 'Timur (Swordsman, Taoist)']],
            ['Hadiah perlengkapan', 'gears', names(Data::$equip)], ['Level minimum', 'int', 1, 60]],
        'skill' => [
            ['Nama', 'text', 40], ['Keterangan', 'text', 120], ['Level karakter minimum', 'int', 1, 100], ['Efek', 'select', $skills],
            ['Nilai di level 1', 'int', 1, 3000], ['Tambahan tiap level', 'int', 0, 3000], ['Serangan', 'attack'],
            ['Kelas', 'select', [1 => 'Swordsman', 2 => 'Taoist', 3 => 'Warrior', 4 => 'Mage']]],
        'dungeon' => [
            ['Nama', 'text', 40], ['Level minimum', 'int', 1, 60], ['Jatah masuk per hari', 'int', 0, 99, '0 = tidak dibatasi.'], ['Bonus EXP battle %', 'int', 0, 1000],
            ['Bentuk peta', 'select', World::NAMES], ['Dibuka', 'select', ['Tidak', 'Ya']], ['Monster di dalamnya', 'spawns', $groups]],
        'pet' => [
            ['Nama', 'text', 40], ['Penampilan', 'select', $petSprites], ['Nomor ikon', 'int', 0, 255], ['Kualitas', 'select', ['Biasa', 'Bagus', 'Langka', 'Epik', 'Legenda']],
            ['Sifat', 'select', Pets::TRAITS], ['Serangan biasa', 'select', [0 => 'Tebas', 2 => 'Tusuk', 4 => 'Sihir']],
            ['STR awal', 'int', 0, 1000], ['CON awal', 'int', 0, 1000], ['AGI awal', 'int', 0, 1000], ['INT awal', 'int', 0, 1000], ['WIS awal', 'int', 0, 1000],
            ['STR tiap level', 'int', 0, 100], ['CON tiap level', 'int', 0, 100], ['AGI tiap level', 'int', 0, 100], ['INT tiap level', 'int', 0, 100], ['WIS tiap level', 'int', 0, 100],
            ['Skill khas', 'gears', names(Data::$petskill), 3]],
        'petskill' => [
            ['Nama', 'text', 40], ['Keterangan', 'text', 120], ['Level pet minimum', 'int', 1, 60],
            ['Efek', 'select', $skills + [2 => 'STR %', 4 => 'CON %', 6 => 'AGI %', 8 => 'INT %', 11 => 'HP maksimum', 23 => 'Kecepatan %']],
            ['Nilai di level 1', 'int', 1, 3000], ['Tambahan tiap level', 'int', 0, 3000], ['Serangan', 'attack'], ['Golongan', 'select', Pets::KINDS],
            ['Untuk sifat', 'select', [0 => 'Semua'] + Pets::TRAITS, 'Hanya berlaku untuk skill pelatih.']],
    };
}

/** @return array<int,string> id => nama */
function names(array $list): array
{
    $out = [];
    foreach ($list as $id => $row) {
        $out[$id] = "$id. $row[0]";
    }
    return $out;
}

const ATTACKS = [0 => 'Tebas', 2 => 'Tusuk', 4 => 'Sihir', 6 => 'Bantuan'];
const TARGETS = [10 => 'Satu musuh', 13 => 'Tiga musuh sejajar', 17 => 'Area kotak', 20 => 'Satu kawan',
    11 => 'Dua musuh depan-belakang', 12 => 'Dua musuh berjajar', 14 => 'Empat musuh sejajar', 16 => 'Musuh berbentuk salib', 29 => 'Semua kawan', 30 => 'Diri sendiri', 19 => 'Semua musuh', 33 => 'Kawan paling lemah', 35 => 'Pemilik pet'];
const ANIMATIONS = [1308 => 'Petir biru', 1305 => 'Petir ungu', 1307 => 'Pedang terbang', 1329 => 'Angin puyuh', 1377 => 'Angin topan', 1332 => 'Penyembuhan',
    1338 => 'Pancuran cahaya', 1325 => 'Pilar cahaya', 1383 => 'Sayap suci', 1389 => 'Kubah cahaya', 1341 => 'Tebasan bulan sabit', 1342 => 'Tebasan datar', 1386 => 'Cakaran',
    1354 => 'Dinding api', 1306 => 'Semburan api', 1343 => 'Ledakan merah', 1349 => 'Ledakan besar', 1311 => 'Kristal es', 1317 => 'Bintang es', 1318 => 'Pancuran es',
    1347 => 'Kabut es', 1380 => 'Roda es', 1333 => 'Tengkorak merah', 1382 => 'Peluru sihir'];
/** Kolom yang pilihannya punya gambar: jenis data => [kolom => sumber gambar]. Dipakai panel untuk pemilih bergambar. */
const PICTURES = [
    'item' => [2 => 'ikon'], 'equip' => [17 => 'ikon'], 'monster' => [1 => 'makhluk', 8 => 'barang'], 'group' => [0 => 'monster'], 'spawn' => [0 => 'group'],
    'quest' => [1 => 'npc', 2 => 'npc', 8 => 'monster', 9 => 'barang', 10 => 'quest', 12 => 'barang'], 'dungeon' => [4 => 'peta', 6 => 'group'],
    'pet' => [1 => 'pet', 2 => 'ikon', 16 => 'petskill'], 'skill' => [6 => 'efek'], 'petskill' => [6 => 'efek'],
];
/** Jenis data: judul, penjelasan, rentang ID untuk entri baru (null = tidak bisa ditambah). */
const PAGES = [
    'item' => ['Barang', 'Ramuan dan telur pet.', [1000, 1999]],
    'equip' => ['Perlengkapan', 'Senjata, baju, cincin, dan tunggangan.', [46000, 46999]],
    'monster' => ['Monster', 'Kekuatan dan hadiah tiap monster. Supaya muncul, buat kelompoknya lalu taruh di peta atau dungeon.', [200, 899]],
    'group' => ['Kelompok', 'Berapa monster dalam satu pertarungan, dan siapa yang membantu pemain.', [200, 899]],
    'spawn' => ['Peta', 'Letak monster di tiap peta.', null],
    'dungeon' => ['Dungeon', 'Dimasuki lewat Penjaga Kota di desa.', [Data::DUNGEON_FROM, Data::DUNGEON_TO]],
    'quest' => ['Quest', 'Cerita, buruan, hadiah, dan urutan quest.', [40, 149]],
    'skill' => ['Skill', 'Skill yang diajarkan guru di desa.', [1000, 1499]],
    'pet' => ['Jenis pet', 'Supaya bisa didapat pemain, buat juga telurnya di halaman Barang.', [100, 199]],
    'petskill' => ['Skill pet', 'Skill menyerang dan menyembuhkan dipakai otomatis tiap ronde.', [5600, 5699]],
    'npc' => ['NPC', 'Nama, ucapan, dan letak warga.', null],
];

/** Ubah isian formulir menjadi array data. Melempar InvalidArgumentException bila tidak sah. */
function parseForm(string $kind, array $old, array $post): array
{
    $int = static function (string $label, mixed $v, int $min, int $max): int {
        $n = filter_var(is_string($v) ? trim($v) : '', FILTER_VALIDATE_INT);
        if ($n === false || $n < $min || $n > $max) {
            throw new InvalidArgumentException("$label harus angka $min sampai $max.");
        }
        return $n;
    };
    $pick = static function (string $label, mixed $v, array $options): int {
        if (!is_string($v) || !isset($options[$v])) {
            throw new InvalidArgumentException("$label: pilihan tidak dikenal.");
        }
        return (int)$v;
    };
    $rows = static fn($v) => is_array($v) ? array_filter($v, static fn($r) => is_array($r) && ($r[0] ?? '') !== '') : [];
    $out = [];
    foreach (fields($kind) as $i => $f) {
        [$label, $type] = $f;
        $v = $post["f$i"] ?? null;
        $out[$i] = match ($type) {
            'fixed' => $old[$i],
            'text', 'long' => (static function () use ($label, $v, $f): string {
                $v = is_string($v) ? trim(str_replace("\r", '', $v)) : '';
                if ($v === '' || !mb_check_encoding($v) || mb_strlen($v) > $f[2]) {
                    throw new InvalidArgumentException("$label wajib diisi, maksimum $f[2] huruf.");
                }
                return $v;
            })(),
            'int' => $int($label, $v, $f[2], $f[3]),
            'select' => $pick($label, $v, $f[2]),
            'hunts' => array_map(static function ($r) use ($label, $pick, $int, $f): array {
                $id = $pick($label, $r[0], $f[2]);
                $name = preg_replace('/^.*\p{Han}\s*/u', '', Data::$monster[$id][0]);   // tanpa huruf Cina, sama seperti teks quest
                return [$id, $name !== '' ? $name : Data::$monster[$id][0], $int('Jumlah buruan', $r[1] ?? '', 1, 99)];
            }, array_slice(array_values($rows($v)), 0, 3)),
            'gears' => array_values(array_unique(array_map(static fn($g) => $pick($label, $g, $f[2]),
                array_filter(is_array($v) ? array_slice($v, 0, $f[3] ?? 5) : [], static fn($g) => $g !== '')))),
            'attack' => ($v[0] ?? '') === '' ? null : [$pick('Jenis serangan', $v[0], ATTACKS), $pick('Sasaran', $v[1] ?? '', TARGETS),
                $int('Biaya MP', $v[2] ?? '', 0, 1000), $pick('Animasi', $v[3] ?? '', ANIMATIONS),
                ...array_filter([$int('Lama efek', $v[4] ?? '0', 0, 9)])],
            'spawns' => array_map(static fn($r) => [$pick($label, $r[0], $f[2]), $int('Posisi X', $r[1] ?? '', 0, 27), $int('Posisi Y', $r[2] ?? '', 0, 34)],
                array_values($rows($v))),
        };
    }
    if ($kind === 'spawn') {
        return $out[0];
    }
    if ($kind === 'quest' && count(array_unique(array_column($out[8], 0))) !== count($out[8])) {
        throw new InvalidArgumentException('Monster buruan tidak boleh sama dua kali.');
    }
    return $out;
}
