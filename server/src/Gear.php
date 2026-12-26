<?php
declare(strict_types=1);

/**
 * Perlengkapan. Nama, ID, dan ikon dari kamus APK. Angka mengikuti kartu barang asli yang ada di teks APK:
 * CARDS dipakai apa adanya; sisanya dihitung dengan pola yang sama (pertahanan sebanding level, x2 untuk baju dan celana).
 */
final class Gear
{
    public const HEAD = 0, CHEST = 1, LEGS = 2, SHOULDER = 3, BELT = 4, BOOTS = 6, GLOVES = 7, RING = 9, MOUNT = 11,
        SWORD = 13, GREATSWORD = 14, BLADE = 15, GREATBLADE = 16, STAFF = 19, SPEAR = 20, LIGHT_CROSSBOW = 21, CROSSBOW = 22, BOW = 23, CLOAK = 5, CHARM = 10;
    public const TYPES = [self::HEAD => 'Topi', self::CHEST => 'Baju', self::LEGS => 'Celana', self::SHOULDER => 'Pelindung bahu', self::BELT => 'Sabuk',
        self::BOOTS => 'Sepatu', self::GLOVES => 'Sarung tangan', self::RING => 'Cincin', self::MOUNT => 'Tunggangan', self::SWORD => 'Pedang satu tangan',
        self::GREATSWORD => 'Pedang dua tangan', self::BLADE => 'Golok satu tangan', self::GREATBLADE => 'Golok dua tangan', self::STAFF => 'Tongkat',
        self::SPEAR => 'Tombak', self::LIGHT_CROSSBOW => 'Panah silang ringan', self::CROSSBOW => 'Panah silang berat', self::BOW => 'Busur',
        self::CLOAK => 'Jubah punggung', self::CHARM => 'Jimat'];
    public const CLASSES = ['Semua', 'Swordsman', 'Taoist', 'Warrior', 'Mage', 'Taoist dan Mage'];
    public const POWERS = [0 => 'Tidak ada', 1 => 'STR', 3 => 'CON', 5 => 'AGI', 7 => 'INT', 9 => 'WIS', 11 => 'HP maksimum', 13 => 'MP maksimum',
        57 => 'Kritis', 67 => 'Tangkis', 70 => 'Perisai mana', 111 => 'Kecepatan jalan'];
    public const WEAPON_SHOP = 2, ARMOR_SHOP = 3;
    // indeks baris data
    public const NAME = 0, TYPE = 1, LEVEL = 2, GRADE = 3, JOB = 4, PRICE = 5, SOLD = 6, ATK_MIN = 7, ATK_MAX = 8, SLASH = 9, PIERCE = 10, MAGIC = 11,
        POWER1 = 12, VALUE1 = 13, POWER2 = 14, VALUE2 = 15, LOOK = 16, ICON = 17;
    private const LEFT = 8, RIGHT = 10;                       // tempat senjata
    // jenis => tempat di badan (PlayerBag.getEquipPosByType)
    private const PLACES = [0 => [7], 1 => [5], 2 => [12], 3 => [13], 4 => [11], 5 => [4], 10 => [14], 6 => [9], 7 => [6], 9 => [2, 16], 11 => [15]];
    private const TWO_HANDS = [14, 16, 18, 19, 20, 22, 23];
    private const ATTACK = [13 => 2, 14 => 0, 15 => 0, 16 => 0, 19 => 4, 20 => 2, 21 => 3, 22 => 3, 23 => 3];   // tebas, tusuk, sihir, panah
    private const HIT = [13 => 120, 14 => 110, 15 => 120, 16 => 110, 19 => 110, 20 => 110, 21 => 120, 22 => 110, 23 => 115];
    // pengali serangan terhadap senjata satu tangan; golok dan pedang dua tangan dari kartu asli, lainnya perkiraan
    private const FORCE = [13 => [1, 1], 14 => [2.95, 1.82], 15 => [1, 1], 16 => [2.95, 1.82], 19 => [2.2, 1.6], 20 => [2.4, 1.7], 21 => [1.1, 1.1], 22 => [2.6, 1.7], 23 => [2.0, 1.5]];
    // job => [tebas, tusuk, sihir per level, bonus1, per level, bonus2, per level, ikon baju]
    private const PROFILES = [
        1 => [5.33, 6.4, 5.0, 11, 4.0, 13, 2.87], 2 => [3.3, 3.3, 7.55, 70, 2.75, 13, 2.75],
        3 => [10.15, 7.55, 1.95, 11, 7.35, 0, 0], 4 => [2.3, 2.3, 8.7, 13, 5.3, 0, 0],
    ];
    private const GRADE_RATE = [1.0, 1.09, 1.18, 1.27, 1.36];

    // set: job => level => [kualitas, baju, celana, bahu, topi, [gambar baju, gambar bahu, gambar topi], daftar [ID, jenis, nama]]
    private const SETS = [
        [3, 5, 0, [6121, 4001, 10029], [[2201, 1, 'Garrison Armor'], [2209, 2, 'Army-Guard Pants'], [2217, 3, 'Army-Guard Spaulders'], [2225, 0, 'Garrison Helm']]],
        [3, 10, 1, [6137, 4041, 10017], [[2202, 1, 'Heroic Armor'], [2210, 2, 'Heroic Pants'], [2218, 3, 'Heroic Spaulders'], [2226, 0, 'Heroic Helm']]],
        [1, 5, 0, [6025, 4009, 10005], [[2101, 1, 'Yunqing Armor'], [2109, 2, 'Yunqing Pants'], [11301, 3, 'Yunqing Spaulders'], [2125, 0, 'Yunqing Helm']]],
        [1, 10, 0, [6033, 4025, 10033], [[2103, 1, 'Cloud-Treader Armor'], [2111, 2, 'Cloud-Treader Pants'], [2119, 3, 'Cloud-Treader Spaulders'], [2151, 6, 'Cloud-Treader Boots']]],
        [2, 5, 1, [6105, 4017, 10061], [[10302, 1, 'Pine Green Armor'], [10802, 2, 'Pine Green Pants'], [2118, 3, 'Pine Green Spaulders'], [2126, 0, 'Pine Green Helm']]],
        [2, 10, 1, [6153, 4073, 10069], [[10304, 1, 'Wuwei Robe'], [10804, 2, 'Wuwei Pants'], [11304, 3, 'Wuwei Spaulders'], [11804, 0, 'Wuwei Helm'], [12804, 4, 'Wuwei Belt']]],
        [4, 5, 0, [6177, 4033, 10101], [[45001, 1, 'Mage Robe'], [45002, 2, 'Mage Pants'], [45003, 3, 'Mage Spaulders'], [45004, 0, 'Mage Helm']]],
        [4, 10, 1, [6081, 4081, 10041], [[45005, 1, 'Sorcerer Robe'], [45006, 2, 'Scholar Pants'], [45007, 3, 'Azure Spaulders'], [45008, 0, 'Sorcerer Helm']]],
        // ID asli = 10000 + 100 x kelas + 6 + 500 x bagian
        [3, 15, 1, [6145, 4049, 10073], [[10106, 1, 'Buddha Music Armor'], [10606, 2, 'Buddha Music Pants'], [11106, 3, 'Buddha Music Spaulders'],
            [11606, 0, 'Buddha Music Helm'], [12106, 7, 'Buddha Music Gloves'], [12606, 4, 'Buddha Music Belt'], [13106, 6, 'Buddha Music Boots']]],
        [1, 15, 1, [6089, 4097, 10037], [[10206, 1, 'Broken Wind Armor'], [10706, 2, 'Broken Wind Pants'], [11206, 3, 'Broken Wind Spaulders'],
            [11706, 0, 'Broken Wind Helm'], [12206, 7, 'Broken Wind Gloves'], [12706, 4, 'Broken Wind Belt'], [13206, 6, 'Broken Wind Boots']]],
        [2, 15, 1, [6169, 4065, 10009], [[10306, 1, 'Cold River Robe'], [10806, 2, 'Cold River Pants'], [11306, 3, 'Cold River Spaulders'],
            [11806, 0, 'Cold River Helm'], [12306, 7, 'Cold River Gloves'], [12806, 4, 'Cold River Belt'], [13306, 6, 'Cold River Boots']]],
        [4, 15, 1, [6113, 4089, 10045], [[10006, 1, 'Refined Robe'], [10506, 2, 'Refined Pants'], [11006, 3, 'Refined Spaulders'],
            [11506, 0, 'Refined Helm'], [12006, 7, 'Refined Gloves'], [12506, 4, 'Refined Belt'], [13006, 6, 'Refined Boots']]],
    ];
    // [ID, nama, jenis, level, kualitas, job, gambar, ikon tas]
    private const WEAPONS = [
        [45101, 'Langya Sword', 13, 1, 0, 1, 8005, 24], [45102, 'Graceful Sword', 13, 5, 1, 1, 8009, 24], [20303, 'Purple Lightning Sword', 13, 8, 1, 1, 8017, 24],
        [45103, 'Vermilion Bird Sword', 13, 15, 1, 1, 8021, 24], [45104, 'Xiumi Sword', 13, 20, 1, 1, 8013, 24], [20310, 'Silver Dragon Sword', 13, 30, 3, 1, 8033, 24],
        [20400, 'Mountain Cleaver Sword', 14, 1, 0, 3, 8065, 6], [20405, 'Windbreaker Sword', 14, 5, 0, 3, 8069, 6], [20404, 'Dark Night Sword', 14, 10, 2, 3, 8073, 6],
        [2256, 'Berserk Sword', 14, 15, 1, 3, 8081, 6], [20408, 'Nether Spring Sword', 14, 20, 0, 3, 8097, 6], [20608, 'Wind Spirit Blade', 15, 5, 0, 3, 8129, 3],
        [20606, 'Blazing Fury Blade', 15, 15, 1, 3, 8165, 3], [20708, 'Barbarian Blade', 16, 10, 0, 3, 8193, 3],
        [20005, 'Pearwood Staff', 19, 1, 0, 5, 8413, 14], [20006, 'Youth Staff', 19, 5, 1, 5, 8389, 14], [20003, 'Broad Staff', 19, 8, 1, 5, 8385, 14],
        [20008, 'Frost Staff', 19, 15, 0, 5, 8405, 14], [20004, 'Dominion Staff', 19, 20, 2, 5, 8397, 14],
        [20808, 'Flying Feather Spear', 20, 5, 0, 1, 8449, 12], [20806, 'Ice Fang Spear', 20, 15, 1, 1, 8453, 12],
        [45105, 'Guardian Bow', 23, 5, 0, 1, 8657, 5], [20503, 'Nightwalker Bow', 23, 10, 1, 1, 8645, 5], [20507, 'Eagle Horn Bow', 23, 20, 1, 1, 8653, 5],
    ];
    // kartu asli lengkap: [ID, nama, jenis, level, kualitas, job, serangan, pertahanan, bonus1, nilai, bonus2, nilai, gambar, ikon tas]
    private const CARDS = [
        [45201, 'Frost Blade', 15, 5, 1, 3, [17, 64], [0, 0, 0], 0, 0, 0, 0, 8149, 3],
        [45202, 'Wind Whisper', 15, 15, 3, 3, [43, 154], [0, 0, 0], 0, 0, 0, 0, 8137, 3],
        [45203, 'Flowing Light Blade', 15, 30, 0, 3, [62, 222], [0, 0, 0], 0, 0, 0, 0, 8145, 3],
        [45204, 'Universe Sword', 14, 30, 1, 3, [200, 440], [0, 0, 0], 67, 25, 0, 0, 8077, 6],
        [45205, 'Moshan Hat', 0, 15, 0, 1, [0, 0], [80, 96, 75], 11, 60, 13, 43, 10037, 21],
        [45206, 'Guangcheng Hat', 0, 20, 0, 2, [0, 0], [66, 66, 151], 70, 55, 13, 55, 10009, 21],
        [45207, 'Qingyang Pants', 2, 15, 3, 2, [0, 0], [128, 128, 293], 70, 54, 13, 54, 7169, 10],
        [45208, 'Fine-Scale Armor', 1, 20, 2, 1, [0, 0], [250, 298, 231], 11, 91, 13, 65, 6161, 23],
        [45209, 'Vengeance Belt', 4, 20, 1, 3, [0, 0], [221, 164, 42], 11, 161, 0, 0, 0, 13],
        [45210, 'Chi King Belt', 4, 20, 1, 1, [0, 0], [116, 138, 108], 11, 84, 13, 60, 0, 13],
        [45211, 'Spirit-Woven Belt', 4, 20, 2, 2, [0, 0], [78, 78, 180], 70, 65, 13, 89, 0, 13],
        [45212, 'Black Iron Gloves', 7, 20, 0, 3, [0, 0], [203, 151, 39], 11, 147, 0, 0, 0, 1],
        [45213, 'Scholar Gloves', 7, 20, 1, 4, [0, 0], [50, 50, 190], 13, 115, 0, 0, 0, 1],
        [45214, 'Jasper Helm', 0, 25, 2, 1, [0, 0], [156, 186, 144], 11, 112, 13, 80, 10033, 21],
        [45215, 'Shadow Flow Helm', 0, 25, 3, 2, [0, 0], [104, 104, 240], 70, 86, 13, 86, 10069, 21],
        [45216, 'Shadow Flow Pants', 2, 25, 3, 2, [0, 0], [206, 206, 480], 70, 86, 13, 86, 7153, 10],
        [45217, 'Hanyang Armor', 1, 25, 0, 3, [0, 0], [502, 372, 90], 11, 182, 0, 0, 6057, 23],
        [45218, 'Magic Mirror Armor', 1, 25, 3, 3, [0, 0], [647, 478, 114], 11, 235, 0, 0, 6129, 23],
        [45219, 'Crimson Shoulder Guards', 3, 25, 3, 4, [0, 0], [70, 70, 319], 13, 168, 0, 0, 4105, 2],
    ];
    private const STARTERS = [1 => 45101, 2 => 20005, 3 => 20400, 4 => 20005];
    public const HEADBAND = 45301, WHITE_WOLF = 31000;

    public function __construct(private Database $db) {}

    /** @return array<int,array> data bawaan */
    public static function defaults(): array
    {
        $out = [
            self::HEADBAND => ['头巾 Ikat Kepala', 0, 1, 0, 0, 20, 0, 0, 0, 6, 6, 6, 11, 15, 0, 0, 10025, 21],
            14591 => ['Novice Guardian Ring', self::RING, 5, 0, 0, 150, 1, 0, 0, 0, 0, 0, 11, 40, 13, 20, 0, 27],
            14503 => ['Strength Ring', self::RING, 10, 0, 0, 400, 1, 0, 0, 0, 0, 0, 1, 5, 0, 0, 0, 27],
            14515 => ['Intelligence Ring', self::RING, 10, 0, 0, 400, 1, 0, 0, 0, 0, 0, 7, 5, 0, 0, 0, 27],
            14519 => ['Perception Ring', self::RING, 10, 0, 0, 400, 1, 0, 0, 0, 0, 0, 9, 5, 0, 0, 0, 27],
            self::WHITE_WOLF => ['白狼 Serigala Putih', self::MOUNT, 5, 0, 0, 3000, 1, 0, 0, 0, 0, 0, 111, 8, 0, 0, 14017, 22],
        ];
        foreach (self::SETS as [$job, $level, $grade, [$chest, $shoulder, $helm], $pieces]) {
            $look = [0 => $helm, 1 => $chest, 2 => $chest + 1000, 3 => $shoulder, 4 => 0, 6 => 0, 7 => 0];
            foreach ($pieces as [$id, $type, $name]) {
                $icon = [0 => 21, 1 => 23, 2 => 10, 3 => 2, 4 => 13, 6 => 9, 7 => 1][$type];
                $out[$id] = self::piece($name, $type, $level, $grade, $job, $look[$type], $icon);
            }
        }
        foreach (self::WEAPONS as [$id, $name, $type, $level, $grade, $job, $look, $icon]) {
            $out[$id] = self::weapon($name, $type, $level, $grade, $job, $look, $icon);
        }
        foreach (self::CARDS as [$id, $name, $type, $level, $grade, $job, $atk, $def, $p1, $v1, $p2, $v2, $look, $icon]) {
            $out[$id] = [$name, $type, $level, $grade, $job, self::cost($type, $level, $grade), (int)($grade < 3), ...$atk, ...$def, $p1, $v1, $p2, $v2, $look, $icon];
        }
        ksort($out);
        return $out;
    }

    /** Baris senjata dengan angka dari pola kartu asli. Kualitas epik ke atas hanya dari jatuhan. */
    public static function weapon(string $name, int $type, int $level, int $grade, int $job, int $look, int $icon): array
    {
        $rate = self::GRADE_RATE[$grade];
        [$low, $high] = self::FORCE[$type];
        return [$name, $type, $level, $grade, $job, self::cost($type, $level, $grade), (int)($grade < 3),
            (int)round((7 + 1.85 * $level) * $low * $rate), (int)round((26 + 6.5 * $level) * $high * $rate), 0, 0, 0, 0, 0, 0, 0, $look, $icon];
    }

    /** Baris bagian zirah dengan angka dari pola kartu asli. */
    public static function piece(string $name, int $type, int $level, int $grade, int $job, int $look, int $icon): array
    {
        return [$name, $type, $level, $grade, $job, self::cost($type, $level, $grade), (int)($grade < 4), 0, 0, ...self::armor($type, $level, $grade, $job), $look, $icon];
    }

    private static function cost(int $type, int $level, int $grade): int
    {
        return (int)((20 + 3 * $level * $level) * ($type >= 13 ? 1.6 : ($type === 1 || $type === 2 ? 1.2 : 0.8)) * (1 + 0.5 * $grade));
    }

    /** @return int[] tebas, tusuk, sihir, bonus1, nilai, bonus2, nilai */
    private static function armor(int $type, int $level, int $grade, int $job): array
    {
        [$slash, $pierce, $magic, $p1, $v1, $p2, $v2] = self::PROFILES[$job];
        $rate = self::GRADE_RATE[$grade] * $level;
        $size = $type === self::CHEST || $type === self::LEGS ? 2 : 1;
        return [(int)round($slash * $rate * $size), (int)round($pierce * $rate * $size), (int)round($magic * $rate * $size),
            $p1, (int)round($v1 * $rate), $p2, (int)round($v2 * $rate)];
    }

    public static function fits(array $g, int $job): bool
    {
        return in_array($g[self::JOB], [0, $job], true) || ($g[self::JOB] === 5 && ($job === 2 || $job === 4));
    }

    public static function isWeapon(int $type): bool
    {
        return $type >= 13;
    }

    /** Syarat atribut dari kartu asli: STR, CON, AGI, INT, WIS menurut kelas dan level. @return int[] */
    private static function needs(array $g): array
    {
        $l = $g[self::LEVEL];
        if (self::isWeapon($g[self::TYPE])) {
            return [$g[self::JOB] === 3 ? $l : 0, 0, $g[self::JOB] === 1 ? $l : 0, 0, 0];
        }
        return match ($g[self::JOB]) {
            1 => [0, intdiv($l * 3, 10), $l, 0, 0],
            2 => [0, intdiv($l, 5), 0, 0, 2 * $l],
            3 => [$l, intdiv($l * 3, 10), 0, 0, 0],
            4 => [0, intdiv($l, 5), 0, $l, intdiv($l, 2)],
            default => [0, 0, 0, 0, 0],
        };
    }

    /** Item.fromBytesAtts2 untuk kelas 1 (senjata) dan 2 (lainnya). */
    public static function writeAttributes(Packet $p, int $id, array $g): void
    {
        $weapon = self::isWeapon($g[self::TYPE]);
        $p->wByte($g[self::TYPE])->wShort($id)->wStr($g[self::NAME])->wByte($g[self::ICON])
            ->wStr($g[self::JOB] ? 'Cocok untuk ' . self::CLASSES[$g[self::JOB]] : 'Cocok untuk semua kelas')
            ->wByte($g[self::GRADE])->wByte(0)->wByte(1)                          // kualitas, ikat, tumpukan
            ->wShort($g[self::LOOK])->wShort(0)->wByte(200)                       // gambar, masa berlaku, daya tahan
            ->wInt(intdiv($g[self::PRICE], 4))->wByte(0)->wByte(0)->wByte($g[self::LEVEL]);   // harga jual, lubang permata, set
        foreach (self::needs($g) as $need) {
            $p->wShort($need);
        }
        $p->wShort($g[self::SLASH])->wShort($g[self::PIERCE])->wShort($g[self::MAGIC])
            ->wByte($g[self::POWER1])->wShort($g[self::VALUE1])->wByte($g[self::POWER2])->wShort($g[self::VALUE2])->wByte(0)->wShort(0)
            ->wStr('')->wByte(0)->wShort(0)->wByte(0)->wShort(0);                 // teks skill, bonus ikatan
        if ($weapon) {
            $p->wByte(self::ATTACK[$g[self::TYPE]])->wByte(0)->wShort($g[self::ATK_MIN])->wShort($g[self::ATK_MAX]);
        }
        $p->wByte(0)->wByte(0);                                                   // bintang
        if ($weapon) {
            $p->wByte(self::HIT[$g[self::TYPE]]);
        }
        $p->wByte(0)->wShort(0)->wShort(0)->wShort(0)->wShort(0)->wByte(0)->wByte(0)->wByte(0);   // VIP, sihiran, peningkatan
    }

    /** @return array<int,array> tempat => data perlengkapan yang dipakai */
    private function worn(int $actor): array
    {
        $out = [];
        foreach ($this->db->run('SELECT slot, item_id FROM items WHERE actor_id=? AND slot<30', [$actor])->fetchAll() as $r) {
            if (isset(Data::$equip[(int)$r['item_id']])) {
                $out[(int)$r['slot']] = Data::$equip[(int)$r['item_id']];
            }
        }
        return $out;
    }

    /** Tambahan atribut dari perlengkapan. @return array<int,int> ID efek => jumlah */
    public function bonus(int $actor): array
    {
        $sum = array_fill_keys([1, 3, 5, 7, 9, 11, 13], 0);
        foreach ($this->worn($actor) as $g) {
            foreach ([[self::POWER1, self::VALUE1], [self::POWER2, self::VALUE2]] as [$power, $value]) {
                if (isset($sum[$g[$power]])) {
                    $sum[$g[$power]] += $g[$value];
                }
            }
        }
        return $sum;
    }

    private function swap(int $actor, int $a, int $b): void
    {
        $this->db->run('UPDATE items SET slot=CASE slot WHEN ? THEN -1 ELSE -2 END WHERE actor_id=? AND slot IN (?,?)', [$a, $actor, $a, $b]);
        $this->db->run('UPDATE items SET slot=CASE slot WHEN -1 THEN ? ELSE ? END WHERE actor_id=? AND slot<0', [$b, $a, $actor]);
    }

    /** Pasang barang dari tas; pemilihan tempat meniru PlayerBag.equipItem karena klien tidak menunggu balasan. */
    public function equip(array $a, int $slot, int $place, callable $freeSlot): bool
    {
        $actor = (int)$a['id'];
        $id = (int)$this->db->run('SELECT item_id FROM items WHERE actor_id=? AND slot=?', [$actor, $slot])->fetchColumn();
        $g = Data::$equip[$id] ?? null;
        if (!$g || $slot < 30 || (int)$a['level'] < $g[self::LEVEL]) {
            return false;
        }
        $type = $g[self::TYPE];
        $worn = $this->worn($actor);
        $places = self::isWeapon($type) ? [self::LEFT, self::RIGHT] : self::PLACES[$type];
        if (in_array($place, $places, true)) {
            $places = [$place];
        }
        if (self::isWeapon($type)) {
            $hands = array_filter([$worn[self::LEFT] ?? null, $worn[self::RIGHT] ?? null]);
            $mixed = array_filter($hands, static fn($h) => $h[self::TYPE] !== $type);
            if ($mixed || in_array($type, self::TWO_HANDS, true)) {
                if (count($hands) === 2) {
                    $free = $freeSlot($actor);
                    if ($free === null) {
                        return false;
                    }
                    $this->swap($actor, self::RIGHT, $free);
                } elseif (isset($worn[self::RIGHT])) {
                    $this->swap($actor, self::LEFT, self::RIGHT);
                }
                $places = [self::LEFT];
                unset($worn[self::LEFT]);
            }
        }
        $target = $places[0];
        foreach ($places as $p) {
            if (!isset($worn[$p])) {
                $target = $p;
                break;
            }
        }
        $this->swap($actor, $target, $slot);
        $this->look($a);
        return true;
    }

    /**
     * Senjata pertama, langsung terpasang. Wajib ada: di rumus klien, akurasi serangan fisik berasal dari senjata
     * (tanpa senjata hampir selalu meleset). Diberikan sekali per karakter, termasuk karakter lama.
     */
    public function starter(array $a, ?int $free): void
    {
        $weapon = self::STARTERS[(int)$a['job']] ?? null;
        if ($a['armed'] || !$weapon || $free === null) {
            return;
        }
        $this->db->run('UPDATE actors SET armed=1 WHERE id=?', [$a['id']]);
        $armed = array_filter($this->worn((int)$a['id']), static fn($g) => self::isWeapon($g[self::TYPE]));
        if (!$armed && isset(Data::$equip[$weapon])) {
            $this->db->run('INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,1)', [$a['id'], self::LEFT, $weapon]);
            $this->look($a);
        }
    }

    public function unequip(array $a, int $slot, ?int $free): bool
    {
        if ($slot >= 30 || $free === null) {
            return false;
        }
        $this->swap((int)$a['id'], $slot, $free);
        $this->look($a);
        return true;
    }

    /** Hitung ulang kode penampilan (salinan Player.updateIcon) supaya pemain lain dan daftar karakter ikut berubah. */
    private function look(array $a): void
    {
        $worn = $this->worn((int)$a['id']);
        // [gaya, warna]; $per = jumlah nomor gambar tiap gaya
        $style = static function (int $place, int $base, int $per) use ($worn): array {
            $value = ($worn[$place][self::LOOK] ?? 0) - $base;
            return $value > 0 ? [intdiv($value - 1, $per) + 1, ($value - 1) % $per & 3] : [0, 0];
        };
        $i1 = ((int)$a['icon1'] & 0x1FFFF) | 131072 | 2097152;
        [$s, $c] = $style(7, 10000, 4);
        $i1 |= ($s & 31) << 25 | $c << 30;
        [$s, $c] = $style(13, 4000, 8);
        $i2 = ($s & 15) | $c << 4 | ($s >> 4 & 1) << 31;
        [$s, $c] = $style(self::LEFT, 8000, 4);
        $i2 |= ($s & 255) << 6 | $c << 14;
        [$s, $c] = $style(self::RIGHT, 8000, 4);
        $i2 |= ($s & 255) << 16 | $c << 24;
        [$s, $c] = $style(4, 5000, 4);
        $i3 = ($s & 15) | $c << 4 | ($s >> 4 & 1) << 28;
        [$s, $c] = $style(5, 6000, 8);
        $i3 |= ($s & 63) << 6 | $c << 12;
        [$s, $c] = $style(12, 7000, 8);
        $i3 |= ($s & 63) << 14 | $c << 20;
        [$s, $c] = $style(15, 14000, 4);
        $i3 |= ($s & 15) << 22 | $c << 26 | ($s >> 4 & 1) << 29 | ($s >> 5 & 1) << 31;
        $this->db->run('UPDATE actors SET icon1=?, icon2=?, icon3=? WHERE id=?', [$i1, $i2, $i3, $a['id']]);
    }

    /** Hadiah acak: perlengkapan untuk kelas ini, tidak melewati level yang diberikan. */
    public static function random(int $job, int $level): ?int
    {
        $pool = array_keys(array_filter(Data::$equip, static fn($g) => self::fits($g, $job) && $g[self::TYPE] !== self::MOUNT
            && $g[self::LEVEL] <= $level && $g[self::LEVEL] >= $level - 10));
        return $pool ? $pool[array_rand($pool)] : null;
    }
}
