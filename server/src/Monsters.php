<?php
declare(strict_types=1);

/** Monster dan NPC tiap peta. Sprite 500-547 ada di dalam APK; 0 = musuh manusia (lihat HUMANS). */
final class Monsters
{
    // Musuh manusia: jenis => sprite battle (golok, tombak, tongkat, busur). Penampilan di peta ada di Sprites.
    public const HUMANS = [7 => 223, 8 => 220, 9 => 215, 33 => 219, 34 => 213,
        40 => 220, 41 => 215, 42 => 223, 43 => 219, 44 => 216, 45 => 215, 46 => 415, 47 => 214, 48 => 214, 49 => 413];

    // id => [nama, sprite, level, hp, atkMin, atkMax, exp, uang]
    public const TYPES = [
        1 => ['野猫 Kucing Liar', 500, 1, 60, 5, 9, 20, 5],
        2 => ['狐狸 Rubah Hutan', 508, 3, 130, 9, 15, 45, 12],
        3 => ['火灵 Roh Api', 504, 5, 240, 15, 24, 90, 25],
        4 => ['小恶魔 Xiao Emo', 504, 4, 180, 11, 18, 70, 18],
        5 => ['邪灵兵 Xieling Bing', 509, 6, 280, 16, 26, 120, 32],
        6 => ['腐尸 Fushi', 510, 8, 400, 22, 34, 190, 48],
        // faksi Timur
        7 => ['偷袭的箭手 Pemanah', 0, 1, 70, 5, 10, 25, 7],
        8 => ['魔教枪兵 Prajurit Tombak', 0, 3, 130, 9, 15, 45, 12],
        9 => ['围攻的教众 Pengepung', 0, 5, 230, 14, 22, 85, 22],
        10 => ['亥起 Haiqi', 539, 7, 420, 18, 28, 220, 80],
        // desa (quest awal)
        11 => ['哈士奇 Anjing Husky', 500, 1, 30, 3, 5, 5, 0],
        12 => ['小偷 Pencuri', 514, 1, 45, 4, 7, 5, 0],
        // Fengshu Lin (Barat)
        30 => ['腐化的豹子 Macan Busuk', 532, 6, 210, 13, 20, 90, 22],
        31 => ['腐化的野狼 Serigala Busuk', 535, 6, 190, 14, 21, 90, 22],
        32 => ['邪灵屠夫 Xieling Tufu', 547, 9, 1100, 30, 44, 420, 150],
        33 => ['邪灵使者 Xieling Shizhe', 0, 8, 210, 16, 24, 110, 28],
        34 => ['邪灵刺客 Xieling Cike', 0, 8, 190, 19, 28, 115, 28],
        35 => ['邪恶的邪灵 Xie\'e Xieling', 518, 10, 480, 26, 38, 260, 70],
        // dungeon; level mengikuti urutan dungeon di versi Cina, angka lain buatan sendiri
        60 => ['花精灵 Peri Bunga', 506, 14, 1100, 80, 115, 300, 60],
        61 => ['光精灵 Peri Cahaya', 507, 15, 1200, 85, 120, 320, 64],
        62 => ['森林女王 Ratu Hutan', 519, 17, 5000, 130, 180, 1500, 400],
        63 => ['古墓骷髅 Tengkorak Makam', 509, 19, 1700, 115, 160, 480, 90],
        64 => ['古墓将军 Jenderal Makam', 510, 20, 1850, 120, 170, 520, 96],
        65 => ['汉王 Raja Han', 502, 22, 8000, 180, 240, 2400, 650],
        66 => ['月狼 Serigala Bulan', 527, 24, 2400, 150, 210, 720, 130],
        67 => ['月牙狮 Singa Sabit', 532, 25, 2600, 155, 220, 760, 136],
        68 => ['月牙魔王 Raja Iblis Sabit', 539, 27, 11500, 230, 310, 3600, 950],
        50 => ['斑点豹 Macan Tutul', 532, 9, 200, 18, 27, 110, 28],
        // Shenjian Guangchang (Timur); sprite 0 = manusia
        40 => ['魔枪兵 Mo Qiangbing', 0, 6, 190, 13, 20, 80, 20],
        41 => ['魔刀兵 Mo Daobing', 0, 6, 200, 14, 21, 85, 21],
        42 => ['魔弓手 Mo Gongshou', 0, 7, 180, 16, 24, 90, 22],
        43 => ['魔道士 Mo Daoshi', 0, 7, 190, 16, 24, 90, 22],
        44 => ['魔屠夫 Mo Tufu', 0, 9, 1000, 30, 44, 400, 150],
        45 => ['红衣刀客 Hongyi Daoke', 0, 8, 210, 17, 25, 105, 26],
        46 => ['白衣刀客 Baiyi Daoke', 0, 8, 210, 17, 25, 105, 26],
        47 => ['Zhi Tianxiao', 0, 10, 1500, 34, 50, 480, 180],
        48 => ['妖刀手 Yao Daoshou', 0, 9, 220, 18, 27, 120, 30],
        49 => ['魔将 Mo Jiang', 0, 11, 800, 32, 46, 320, 90],
    ];

    // hadiah barang setelah menang: monster => [barang (-1 = perlengkapan acak sesuai kelas), peluang %]
    public const DROPS = [32 => [-1, 50], 35 => [-1, 25], 44 => [-1, 50], 47 => [-1, 50], 49 => [-1, 25], 60 => [-1, 6], 61 => [-1, 6], 62 => [-1, 100],
        63 => [-1, 6], 64 => [-1, 6], 65 => [-1, 100], 66 => [-1, 6], 67 => [-1, 6], 68 => [-1, 100]];

    // groupId => [id monster, posisi di arena]
    public const GROUPS = [
        1 => [1, [4]],
        2 => [2, [4]],
        3 => [3, [4]],
        4 => [4, [4]],
        5 => [5, [4]],
        6 => [6, [4]],
        7 => [7, [4]],
        8 => [8, [4]],
        9 => [9, [4]],
        10 => [10, [4]],
        11 => [11, [4]],
        12 => [12, [4]],
        // peta lanjutan: beberapa musuh sekaligus supaya quest berburu tidak terlalu lama
        30 => [30, [4]], 31 => [31, [4]], 32 => [32, [4]], 33 => [33, [2, 6]], 34 => [34, [2, 6]], 35 => [35, [4]],
        36 => [4, [2, 4, 6]],
        60 => [60, [2, 6]], 61 => [61, [2, 6]], 62 => [62, [4]], 63 => [63, [2, 6]], 64 => [64, [2, 6]], 65 => [65, [4]],
        66 => [66, [2, 6]], 67 => [67, [2, 6]], 68 => [68, [4]],
        40 => [40, [2, 6]], 41 => [41, [2, 6]], 42 => [42, [2, 6]], 43 => [43, [2, 6]], 44 => [44, [4]],
        45 => [45, [2, 6]], 46 => [46, [2, 6]], 47 => [47, [4]], 48 => [48, [2, 4, 6]], 49 => [49, [4]], 50 => [50, [2, 4, 6]],
    ];

    // NPC yang ikut bertarung di pihak pemain. Teks quest asli di APK: "Trân Ni akan membantumu" (4 Lính Tà Linh).
    // Di teks asli hanya untuk grup 5; grup 4 dan 6 (medan yang sama) dan Ziyan (Timur, 7-10) ditambahkan agar pemain baru terbantu.
    public const HELPERS = [4 => 20, 5 => 20, 6 => 20, 7 => 21, 8 => 21, 9 => 21, 10 => 21,
        30 => 22, 31 => 22, 32 => 22, 33 => 22, 34 => 22, 35 => 22, 36 => 22,
        40 => 23, 41 => 23, 42 => 23, 43 => 23, 44 => 23, 45 => 23, 46 => 23, 47 => 23, 48 => 23, 49 => 23, 50 => 23];       // groupId => id di FIGHTERS
    public const FIGHTERS = [
        22 => ['珍妮 Zhenni', 416, 11, 520, 34, 48],     // versi lebih kuat untuk peta lanjutan
        23 => ['紫嫣 Ziyan', 419, 11, 480, 32, 45],
        21 => ['紫嫣 Ziyan', 419, 6, 260, 14, 22],
        20 => ['珍妮 Zhenni', 416, 8, 320, 20, 30],   // sprite battle, level, hp, atkMin, atkMax; angka buatan sendiri
    ];

    // peta => [groupId, gx, gy]; ID NPC monster = urutan + 1
    public const SPAWNS = [
        World::VILLAGE => [[11, 8, 24], [12, 19, 24]],   // hanya monster tutorial; maksimum 5: ID NPC warga mulai 6
        World::GATE => [[4, 7, 9], [4, 19, 9], [4, 9, 15], [4, 18, 17], [5, 5, 19], [5, 23, 12], [6, 6, 32], [6, 13, 32]],
        World::HALL => [[7, 7, 22], [7, 20, 22], [8, 6, 17], [8, 21, 17], [9, 8, 29], [9, 19, 29], [10, 14, 31]],
        World::FOREST => [[30, 7, 11], [30, 20, 9], [31, 6, 16], [31, 20, 14], [36, 17, 18], [36, 8, 23], [33, 22, 19], [33, 17, 25],
            [34, 5, 21], [34, 9, 28], [35, 22, 25], [32, 12, 30]],      // posisi Tufu dari teks APK
        World::SQUARE => [[40, 9, 11], [40, 18, 11], [41, 6, 14], [41, 21, 14], [42, 19, 16], [43, 22, 12], [44, 13, 20],
            [45, 9, 24], [46, 18, 24], [47, 13, 26], [48, 9, 29], [48, 18, 29], [49, 13, 31], [50, 3, 12], [50, 24, 13], [50, 4, 30], [50, 24, 30]],
    ];

    // Dungeon: nama, level, jatah harian, bonus EXP %, peta yang dipakai sebagai bentuk, aktif, [grup, x, y]
    public const DUNGEONS = [
        100 => ['精灵之森 Hutan Peri', 15, 1, 0, World::FOREST, 1,
            [[60, 7, 11], [61, 19, 13], [60, 15, 18], [61, 8, 23], [60, 17, 25], [62, 13, 30]]],
        101 => ['汉王古墓 Makam Raja Han', 20, 1, 0, World::SQUARE, 1,
            [[63, 9, 11], [64, 18, 11], [63, 13, 16], [64, 9, 24], [63, 18, 24], [65, 13, 30]]],
        102 => ['月牙山 Gunung Sabit', 25, 1, 0, World::HALL, 1,
            [[66, 7, 22], [67, 20, 22], [66, 12, 18], [67, 8, 29], [66, 19, 29], [68, 14, 31]]],
    ];
    private const GUARD = 18, EXIT = 60;             // Penjaga Kota (menu dungeon) dan penjaga pintu keluar dungeon

    // Warga: id => [peta, nama, gx, gy, tipe (0 quest, 2 toko, 3 portal, 7 guru skill), ucapan]. ID unik di semua peta.
    // Penampilan ada di Sprites. Posisi Quân Ca dan Trân Ni mengikuti teks asli di APK.
    public const PEOPLE = [
        6 => [World::VILLAGE, '村长 Cunzhang', 11, 10, 0, 'Semoga Shijie Cun selalu damai.'],
        7 => [World::VILLAGE, '云裳 Yunshang', 18, 11, 0, 'Berburu butuh kesabaran.'],
        8 => [World::VILLAGE, '小悦 Xiaoyue', 7, 11, 0, 'Jahitanku belum selesai.'],
        9 => [World::VILLAGE, '悲剧哥 Beiju Ge', 5, 19, 0, 'Haah...'],
        10 => [World::VILLAGE, '村井 Penjaga Sumur', 17, 9, 0, 'Air sumur desa ini jernih sekali.'],
        11 => [World::VILLAGE, '商人 Pedagang', 20, 14, 2, 'Silakan lihat ramuan saya.'],
        19 => [World::VILLAGE, '铁匠 Pandai Besi', 22, 15, 2, 'Senjata tajam dan serigala jinak, semuanya ada.'],
        25 => [World::VILLAGE, '裁缝 Penjahit', 6, 14, 2, 'Baju zirah, jubah, dan cincin.'],
        26 => [World::VILLAGE, '宠物商人 Pedagang Pet', 9, 27, 2, 'Telur, tiket, dan batu untuk peliharaanmu.'],
        27 => [World::VILLAGE, '宠物导师 Pelatih Pet', 12, 27, 7, 'Pet yang terlatih lebih setia.'],
        12 => [World::VILLAGE, '轩姐 Xuan Jie', 4, 31, 3, 'Mau meninggalkan desa? Aku bisa mengantarmu.'],
        13 => [World::VILLAGE, '东海 Donghai', 15, 15, 0, 'Akulah Donghai yang tersohor!'],
        // guru skill; tiap faksi hanya melihat guru faksinya (nama dari kamus APK)
        14 => [World::VILLAGE, '侠客导师 Guru Xiake', 9, 14, 7, 'Pedang harus lebih cepat daripada pikiran.'],
        15 => [World::VILLAGE, '修真导师 Guru Xiuzhen', 12, 14, 7, 'Tenangkan napasmu, rasakan alirannya.'],
        16 => [World::VILLAGE, '战士导师 Guru Zhanshi', 9, 14, 7, 'Tubuh yang kuat adalah senjata terbaik!'],
        17 => [World::VILLAGE, '法师导师 Guru Fashi', 12, 14, 7, 'Sihir menuntut ketelitian.'],
        18 => [World::VILLAGE, '城市守卫 Penjaga Kota', 16, 14, 5, 'Dungeon mempercepat naik level. Pilih tujuanmu.'],
        20 => [World::GATE, '军哥 Jun Ge', 13, 23, 0, 'Bertahanlah, musuh masih banyak.'],
        21 => [World::GATE, '珍妮 Zhenni', 16, 28, 0, 'Kapakku sudah siap!'],
        22 => [World::GATE, '商人 Pedagang', 18, 24, 2, 'Ramuan untuk para pejuang.'],
        24 => [World::GATE, '森林守卫 Penjaga Hutan', 18, 32, 3, 'Fengshu Lin ada di balik jalan ini.'],
        23 => [World::GATE, '守卫 Penjaga Gerbang', 14, 3, 3, 'Jalan pulang ke desa.'],
        30 => [World::HALL, '紫嫣 Ziyan', 17, 11, 0, 'Aku yang memandu para tamu.'],
        31 => [World::HALL, '长老 Zhanglao', 11, 10, 0, 'Shushan menyambut para pendekar.'],
        32 => [World::HALL, '严峰 Yanfeng', 5, 24, 0, 'Mojiao ada di mana-mana!'],
        33 => [World::HALL, '韩松 Hansong', 22, 24, 0, 'Aku murid baru Shushan.'],
        34 => [World::HALL, '商人 Pedagang', 19, 13, 2, 'Ramuan untuk para tamu.'],
        35 => [World::HALL, '蜀山弟子 Murid Shushan', 17, 32, 3, 'Jalan ini menuju Shenjian Guangchang.'],
        36 => [World::HALL, '蜀山弟子 Murid Shushan', 15, 4, 3, 'Kuantar kembali ke desa.'],
        40 => [World::FOREST, '雷恩长老 Leien Zhanglao', 14, 29, 0, 'Hutan ini sudah tercemar...'],      // posisi dari teks APK
        41 => [World::FOREST, '水雅 Shuiya', 16, 11, 0, 'Bidikanku jarang meleset.'],
        42 => [World::FOREST, '商人 Pedagang', 10, 7, 2, 'Ramuan untuk penjelajah hutan.'],
        43 => [World::FOREST, '森林守卫 Penjaga Hutan', 15, 4, 3, 'Kembali ke Cunkou?'],
        50 => [World::SQUARE, '严人英 Yan Renying', 11, 10, 0, 'Pertahankan lapangan ini!'],
        51 => [World::SQUARE, '李文衍 Li Wenyan', 16, 15, 0, 'Mereka terus berdatangan.'],
        52 => [World::SQUARE, '商人 Pedagang', 17, 9, 2, 'Ramuan untuk murid Shushan.'],
        53 => [World::SQUARE, '蜀山弟子 Murid Shushan', 15, 4, 3, 'Kembali ke Yingke Dian?'],
    ];

    private const SHOPS = [19 => [Gear::WEAPON_SHOP, 'Beli senjata'], 25 => [Gear::ARMOR_SHOP, 'Beli baju dan cincin'],
        26 => [Items::PET_SHOP, 'Beli telur dan batu pet']];
    // jumlah musuh => tempatnya di arena (barisan depan)
    private const POSITIONS = [1 => [4], 2 => [2, 6], 3 => [2, 4, 6], 4 => [0, 2, 6, 8], 5 => [0, 2, 4, 6, 8]];
    private const TEACHERS = [14 => 1, 15 => 2, 16 => 3, 17 => 4, 27 => Pets::SKILL_SHOP];   // NPC => toko skill (= job)

    // ID portal => [peta tujuan, gx, gy, teks pilihan]
    private const PORTALS = [
        12 => [World::GATE, 14, 6, 'Pergi ke Cunkou'],
        23 => [World::VILLAGE, 5, 31, 'Kembali ke Shijie Cun'],
        24 => [World::FOREST, 13, 5, 'Pergi ke Fengshu Lin'],
        35 => [World::SQUARE, 13, 5, 'Pergi ke Shenjian Guangchang'],
        36 => [World::VILLAGE, 5, 31, 'Kembali ke Shijie Cun'],
        43 => [World::GATE, 17, 31, 'Kembali ke Cunkou'],
        53 => [World::HALL, 16, 31, 'Kembali ke Yingke Dian'],
    ];

    /** @return array{int,int,int} [peta, gx, gy] NPC warga */
    public static function position(int $npc): array
    {
        $p = Data::$npc[$npc];
        return [$p[0], $p[2], $p[3]];
    }

    /** @return array{int,int}|null posisi salah satu monster jenis ini di peta */
    public static function spawnOf(int $map, int $type): ?array
    {
        foreach (Data::spawns($map) as [$group, $gx, $gy]) {
            if (Data::$group[$group][0] === $type) {
                return [$gx, $gy];
            }
        }
        return null;
    }

    /** Tujuan portal: [peta, x, y, teks]; Xuan Jie mengantar faksi Timur ke Yingke Dian. */
    private static function destination(int $npc, bool $east): array
    {
        return $npc === 12 && $east ? [World::HALL, ...World::START, 'Pergi ke Yingke Dian'] : self::PORTALS[$npc];
    }

    /** @return array{int,int,int,int,int}|null portal langsung dari $from ke $to: [gx, gy, peta, x tiba, y tiba] */
    public static function portal(int $from, int $to, bool $east): ?array
    {
        $guard = Data::$npc[self::GUARD];
        if ($from === World::VILLAGE && Data::isDungeon($to)) {
            return [$guard[2], $guard[3], $to, ...World::entry($to)];
        }
        if (World::theme($from) !== $from) {                 // keluar dari dungeon
            return $to === World::VILLAGE ? [...World::exit($from), World::VILLAGE, ...World::START] : null;
        }
        foreach (array_keys(self::PORTALS) as $id) {
            [$map, $x, $y] = self::destination($id, $east);
            if (Data::$npc[$id][0] === $from && $map === $to && World::allowed($map, $east)) {
                return [Data::$npc[$id][2], Data::$npc[$id][3], $map, $x, $y];
            }
        }
        return null;
    }

    /** @return list<array>|null urutan portal dari $from ke $to ([] = sudah di sana) */
    public static function path(int $from, int $to, bool $east): ?array
    {
        $queue = [[$from, []]];
        $seen = [$from => true];
        while ($queue) {
            [$map, $hops] = array_shift($queue);
            if ($map === $to) {
                return $hops;
            }
            foreach (array_keys(World::NAMES) as $next) {
                if (!isset($seen[$next]) && ($hop = self::portal($map, $next, $east))) {
                    $seen[$next] = true;
                    $queue[] = [$next, [...$hops, $hop]];
                }
            }
        }
        return null;
    }

    /** Data NPC (di-gzip) untuk NPC.parseNPCData; tipe 1 = monster di peta. */
    public static function npcData(int $map, array $signs = [], bool $newbie = false, bool $east = false): string
    {
        $utf = static fn(string $s) => pack('n', strlen($s)) . $s;
        $people = array_filter(Data::$npc, static fn($p, $id) => $p[0] === $map
            && ($p[4] !== 7 || Skills::taught(self::TEACHERS[$id], $east)), ARRAY_FILTER_USE_BOTH);
        if (Data::isDungeon($map)) {
            $people[self::EXIT] = [$map, '城市守卫 Penjaga Kota', ...World::exit($map), 3, 'Mau keluar dari dungeon?'];
        }
        $spawns = Data::spawns($map);
        $b = pack('C', count($spawns) + count($people));
        foreach ($spawns as $i => [$group, $gx, $gy]) {
            $t = Data::$monster[Data::$group[$group][0]];
            $b .= pack('C4', 0, $i + 1, 0, 1)          // sign, id, missionGroup, tipe
                . pack('n2', $t[1] < 0 ? Sprites::ENEMY - $t[1] : $t[1], 0)   // icon, businessIcon
                . $utf($t[0]) . $utf('') . $utf('')
                . pack('C6', 3, 0, $gx, $gy, 1, 1)      // tampil+aktif, arah, posisi, jangkauan
                . pack('nC', $group, 30);               // battleID, jeda muncul
        }
        foreach ($people as $id => [, $name, $gx, $gy, $type, $talk]) {
            $status = 3 | ($newbie && ($id === Quests::CHIEF || $id === Quests::ELDER) ? 128 : 0);   // 128 = NPC pemandu
            $b .= pack('C4', $signs[$id] ?? 0, $id, 0, $type)
                . pack('n2', Sprites::BASE + $id, 0)
                . $utf($name) . $utf($talk) . $utf($talk)
                . pack('C6', $status, 0, $gx, $gy, 0, 0);
            if ($type === 2) {
                [$shop, $offer] = self::SHOPS[$id] ?? [Items::SHOP_ID, 'Beli ramuan'];
                $b .= $utf($offer) . pack('n', $shop);
            } elseif ($type === 7) {
                $b .= $utf($id === 27 ? 'Latih skill pet' : 'Belajar skill') . pack('n', self::TEACHERS[$id]);
            } elseif ($type === 3) {
                [$to, $x, $y, $label] = $id === self::EXIT
                    ? [World::VILLAGE, ...World::START, 'Keluar ke desa'] : self::destination($id, $east);
                $b .= $utf($label) . pack('nC2', $to, $x, $y);
            } elseif ($type === 5) {
                $open = array_filter(Data::$dungeon, static fn($d) => $d[5]);
                $b .= pack('C', count($open));
                foreach ($open as $to => $d) {
                    $b .= $utf("$d[0] (Lv $d[1])") . pack('nC2', $to, ...World::entry($to)) . pack('nC', 0xFFFF, 0);   // tanpa syarat quest
                }
                $b .= pack('C3', 0, 0, 0);          // tanpa menu battle, toko, guru
            }
        }
        return gzencode($b);
    }

    public static function writeGroups(Packet $p): void
    {
        $p->wByte(count(Data::$group));
        foreach (Data::$group as $id => [$type, $count, $helper]) {
            $positions = self::POSITIONS[$count];
            $p->wShort($id)->wByte(0)->wShort(0)->wByte($helper ? 2 : 0);   // tipe, grup lanjutan, flag (2 = ada NPC)
            for ($pos = 0; $pos < 10; $pos++) {
                $p->wShort(in_array($pos, $positions, true) ? $type : 0);
            }
            if ($helper) {
                $p->wShort($helper)->wShort(0)->wShort(0)->wShort(0);
            }
        }
    }

    public static function writeTypes(Packet $p): void
    {
        $all = self::FIGHTERS;
        foreach (Data::$monster as $id => $t) {
            $t[1] = self::HUMANS[-$t[1]] ?? $t[1] + 100;              // 600-an = versi battle dari sprite 500-an
            $all[$id] = $t;
        }
        $p->wByte(count($all));
        foreach ($all as $id => [$name, $sprite, $level, $hp, $min, $max]) {
            $p->wInt($id)->wStr($name)->wInt($sprite)->wByte($level)->wByte(0)
                ->wInt($hp)->wInt(0)                                  // hpMax, mpMax
                ->wShort(10 + $level)->wByte(0)                       // speed, tipe serang
                ->wShort($min)->wShort($max)->wByte(1)->wShort(0);    // atk, kali, dodge
            for ($i = 0; $i < 6; $i++) {
                $p->wShort($level * 2);                               // atk/def str, agi, magic
            }
            $p->wShort(100)->wShort(100);                             // hitrate, hitMagic
            for ($i = 0; $i < 12; $i++) {
                $p->wShort(0);                                        // critical .. magic_penetration
            }
            $p->wInt(0);                                              // bornStatus
        }
        $p->wByte(0)->wByte(0);                                       // tanpa skill dan AI
    }
}
