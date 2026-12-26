<?php
declare(strict_types=1);

/** Data dunia yang dikirim ke klien. Format mengikuti parser di APK. */
final class World
{
    public const VILLAGE = 1;
    public const GATE = 2;
    public const HALL = 3;                  // lanjutan faksi Timur (Swordsman, Taoist)
    public const SQUARE = 4;                // lanjutan HALL
    public const FOREST = 5;                // lanjutan GATE
    public const WIDTH = 28;                // tile @24px, sama untuk semua peta
    public const HEIGHT = 35;
    public const START = [13, 11];          // posisi awal di desa
    public const NAMES = [self::VILLAGE => '世界村 Shijie Cun', self::GATE => '村口 Cunkou', self::HALL => '迎客殿 Yingke Dian',
        self::SQUARE => '神剑广场 Shenjian Guangchang', self::FOREST => '枫树林 Fengshu Lin'];
    private const RIVER_ROW = 19;           // sungai di bawah jembatan batu Shenjian Guangchang
    private const ENTRIES = [self::VILLAGE => [13, 11], self::GATE => [14, 6], self::HALL => [13, 11], self::SQUARE => [13, 5], self::FOREST => [13, 5]];
    private const FENCE_ROW = 21;           // sungai pemisah desa dan lapangan (dua baris)

    // Indeks => ID gambar di /map/1.pd (ada di dalam APK)
    private const IMAGES = [444, 162, 417, 380, 47, 705, 804, 1231, 1232, 87, 268, 24, 890, 1105, 1110, 72, 332, 334, 85, 23, 6, 267,
        3, 4, 73, 19, 391, 392, 398, 399, 412, 413, 411, 429, 401, 402, 403, 408, 425, 549, 551, 328, 329, 420, 422, 512, 393, 395, 363, 365];

    // [ID gambar, x tengah, baris bawah, jumlah tile terhalang (lebar)]
    private const OBJECTS = [
        self::VILLAGE => [
            [47, 18, 8, 2],                                        // sumur desa
            [1110, 20, 13, 2], [1105, 23, 16, 3], [72, 21, 16, 1], // lapak pedagang
            [6, 8, 7, 3], [23, 4, 13, 2], [267, 17, 19, 2], [72, 9, 7, 1],
            [87, 3, 19, 2], [429, 8, 19, 2], [429, 10, 6, 2],
            [429, 5, 25, 2], [268, 21, 32, 3], [363, 10, 32, 2], [429, 23, 25, 2],
        ],
        self::GATE => [
            [890, 14, 5, 0], [19, 11, 24, 1], [19, 19, 27, 1], [73, 12, 29, 1], [73, 20, 29, 1],
            [23, 21, 24, 2], [267, 7, 27, 2], [1105, 6, 24, 3], [72, 9, 30, 1],
            [3, 5, 8, 2], [4, 22, 9, 2], [3, 24, 17, 2], [4, 4, 17, 2], [87, 9, 13, 2], [268, 20, 14, 3],
        ],
        self::HALL => [
            [890, 14, 5, 0], [73, 8, 9, 1], [73, 19, 9, 1], [512, 11, 6, 1], [512, 17, 6, 1],
            [393, 7, 15, 2], [393, 21, 15, 2], [429, 5, 13, 2], [429, 23, 13, 2],
            [363, 9, 20, 2], [365, 18, 20, 2], [429, 4, 20, 2], [429, 23, 21, 2], [363, 10, 26, 2], [429, 18, 26, 2],
        ],
        self::SQUARE => [
            [890, 14, 4, 0], [73, 9, 8, 1], [73, 18, 8, 1], [512, 11, 17, 1], [512, 16, 17, 1], [512, 11, 22, 1], [512, 16, 22, 1],
            [429, 4, 9, 2], [429, 23, 9, 2], [393, 5, 16, 2], [393, 22, 16, 2], [73, 7, 25, 1], [73, 20, 25, 1],
            [73, 7, 31, 1], [73, 20, 31, 1], [363, 4, 28, 2], [365, 23, 28, 2],
        ],
        self::FOREST => [
            [87, 6, 8, 2], [268, 21, 7, 3], [1105, 21, 12, 3], [3, 8, 13, 2], [4, 19, 17, 2], [429, 5, 18, 2], [23, 10, 20, 2],
            [3, 23, 22, 2], [4, 5, 25, 2], [429, 20, 26, 2], [267, 17, 31, 2], [72, 16, 29, 1], [4, 7, 30, 2],
        ],
    ];
    private const FLOWERS = [
        self::VILLAGE => [[332, 10, 9], [334, 20, 9], [329, 6, 14], [334, 5, 17], [328, 23, 4], [332, 7, 28],
            [329, 18, 29], [551, 11, 26], [549, 17, 25], [420, 9, 17], [328, 10, 19], [420, 6, 27], [422, 20, 26]],
        self::GATE => [[85, 6, 12], [85, 22, 19], [334, 10, 7], [85, 15, 18]],
        self::HALL => [[332, 9, 17], [332, 18, 17], [334, 6, 26], [334, 21, 26], [329, 10, 30], [329, 17, 28], [549, 11, 19], [551, 16, 22],
            [420, 8, 24], [422, 19, 24]],
        self::SQUARE => [[332, 6, 12], [334, 21, 12], [329, 4, 24], [328, 23, 24], [549, 8, 14], [551, 19, 14]],
        self::FOREST => [[85, 10, 10], [334, 17, 9], [85, 7, 22], [85, 18, 21], [329, 22, 30], [420, 9, 26]],
    ];
    // [ID, x tengah, baris bawah]; gambar separuh: kiri + cermin
    private const HUTS = [
        self::VILLAGE => [[705, 5, 7], [804, 22, 7], [705, 5, 17], [804, 21, 19]],
        self::GATE => [[804, 8, 22], [804, 22, 22], [804, 22, 33]],
        self::HALL => [[705, 6, 5], [705, 22, 5]],
        self::SQUARE => [[705, 6, 6], [705, 22, 6]],
        self::FOREST => [[804, 21, 30]],
    ];

    private static function isWater(int $map, int $x, int $y): bool
    {
        if ($map === self::VILLAGE) {
            return $x >= 26 - ($y % 7 < 3 ? 1 : 0) && $y >= 9
                || (($y === self::FENCE_ROW || $y === self::FENCE_ROW - 1) && ($x < 12 || $x > 15) && $x >= 2);
        }
        if ($map === self::SQUARE) {
            return ($y === self::RIVER_ROW || $y === self::RIVER_ROW + 1) && ($x < 12 || $x > 15);
        }
        return $map === self::HALL && $y >= 15 && ($x <= 2 || $x >= 25);
    }

    /** @return array{0: list<array{int,int,int,int}>, 1: array<int,bool>} objek [img,x,y,transform] dan tile terhalang */
    private static function layout(int $map): array
    {
        $objects = [];
        $blocked = [];
        $block = static function (int $x0, int $x1, int $y0, int $y1) use (&$blocked): void {
            for ($y = max(0, $y0); $y <= min(self::HEIGHT - 1, $y1); $y++) {
                for ($x = max(0, $x0); $x <= min(self::WIDTH - 1, $x1); $x++) {
                    $blocked[$y * self::WIDTH + $x] = true;
                }
            }
        };
        foreach (self::OBJECTS[$map] as [$img, $x, $row, $wide]) {
            $objects[] = [$img, $x * 24, $row * 24 + 23, 0];
            if ($wide) {
                $block($x - intdiv($wide, 2), $x - intdiv($wide, 2) + $wide - 1, $row, $row);
            }
        }
        foreach (self::HUTS[$map] as [$img, $x, $row]) {
            $half = $img === 705 ? 37 : 44;
            $objects[] = [$img, $x * 24 - $half, $row * 24 + 23, 0];
            $objects[] = [$img, $x * 24 + $half, $row * 24 + 23, 2];
            $block($x - 3, $x + 2, $row - 2, $row);
        }
        foreach (self::FLOWERS[$map] as [$img, $x, $row]) {
            $objects[] = [$img, $x * 24, $row * 24 + 12, 0];
        }
        if ($map === self::GATE || $map === self::FOREST) {
            self::forest($objects);
        } else {
            self::cliffs($map, $objects);
        }
        for ($y = 0; $y < self::HEIGHT; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                if (self::isWater($map, $x, $y)) {
                    $block($x, $x, $y, $y);
                }
            }
        }
        $block(0, self::WIDTH - 1, 0, 1);
        $block(0, self::WIDTH - 1, self::HEIGHT - 1, self::HEIGHT - 1);
        $block(0, 1, 0, self::HEIGHT - 1);
        $block(self::WIDTH - 2, self::WIDTH - 1, 0, self::HEIGHT - 1);
        return [$objects, $blocked];
    }

    /** Pohon keliling Cổng Làng. */
    private static function forest(array &$objects): void
    {
        for ($x = 1; $x < self::WIDTH; $x += 3) {
            $objects[] = [$x % 2 ? 1231 : 1232, $x * 24 + 12, 47, 0];
            $objects[] = [$x % 2 ? 87 : 268, $x * 24 + 12, self::HEIGHT * 24 - 1, 0]; // semak, agar tidak menutupi NPC
        }
        for ($y = 5; $y < self::HEIGHT - 2; $y += 4) {
            $objects[] = [1231, 30, $y * 24 + 23, 0];
            $objects[] = [1232, self::WIDTH * 24 - 30, $y * 24 + 23, 0];
        }
    }

    /** Tebing, tepi air, dan teratai seperti peta awal di video TWOL Cina. */
    private static function cliffs(int $map, array &$objects): void
    {
        $rock = [398, 412, 399, 413];
        for ($x = 0, $i = 0; $x < self::WIDTH; $x += 2, $i++) {   // tebing di sisi utara
            $objects[] = [$rock[$i % 4], $x * 24 + 24, 40 + ($i % 3) * 4, $i % 2 ? 2 : 0];
        }
        for ($y = 4, $i = 0; $y < self::HEIGHT; $y += 2, $i++) {
            foreach ([[0, 0], [self::WIDTH - 1, 2]] as [$x, $mirror]) {
                if (!self::isWater($map, $x, $y)) {
                    $objects[] = [$rock[($i + 1) % 4], $x * 24 + ($mirror ? 6 : 18), $y * 24 + 20, $mirror];
                } elseif ($i % 3 === 0) {
                    $objects[] = [$i % 2 ? 402 : 401, $x * 24 + ($mirror ? 4 : 20), $y * 24 + 20, 0];
                }
            }
        }
        $last = self::HEIGHT * 24 - 1;
        for ($x = 1, $i = 0; $x < self::WIDTH; $x += 3, $i++) {
            $objects[] = [$i % 2 ? 429 : 411, $x * 24 + 12, $last, 0];
        }
        if ($map === self::VILLAGE) {
            for ($y = 11, $i = 0; $y < self::HEIGHT; $y += 4, $i++) {              // batu di tepi danau
                $objects[] = [$i % 2 ? 391 : 425, 25 * 24, $y * 24 + 22, 0];
            }
            $river = self::FENCE_ROW * 24;
            foreach ([[391, 70], [402, 130], [425, 180], [403, 225], [392, 440], [401, 520], [425, 570]] as [$img, $x]) {
                $objects[] = [$img, $x, $river + ($img < 410 && $img > 400 ? 10 : 22), 0];
            }
            foreach ([268, 404] as $x) {                          // batu di mulut jembatan
                $objects[] = [411, $x, $river - 18, 0];
                $objects[] = [411, $x, $river + 30, 0];
            }
        } elseif ($map === self::HALL) {
            foreach ([17, 23, 29] as $i => $y) {
                $objects[] = [$i % 2 ? 391 : 425, 3 * 24 - 8, $y * 24 + 20, 0];
                $objects[] = [$i % 2 ? 425 : 391, 25 * 24 + 8, $y * 24 + 20, 2];
                $objects[] = [408, 30, $y * 24 + 60, 0];
            }
            $objects[] = [395, 26 * 24, 20 * 24, 2];              // bangau
        }
    }

    /** Semua mulai di desa; dari portal, faksi Timur (job 1, 2) ke Điện Đón Khách, Barat ke Cổng Làng. */
    public static function isEastern(int $job): bool
    {
        return $job === 1 || $job === 2;
    }

    /** Peta di luar desa milik satu faksi saja. */
    public static function allowed(int $map, bool $east): bool
    {
        return !in_array($map, $east ? [self::GATE, self::FOREST] : [self::HALL, self::SQUARE], true);
    }

    /** Peta asli yang bentuknya dipakai: dungeon meminjam bentuk peta lain. */
    public static function theme(int $map): int
    {
        return Data::$dungeon[$map][4] ?? $map;
    }

    public static function name(int $map): string
    {
        return self::NAMES[$map] ?? Data::$dungeon[$map][0];
    }

    /** @return array{int,int} titik masuk dungeon */
    public static function entry(int $map): array
    {
        return self::ENTRIES[self::theme($map)];
    }

    /** @return array{int,int} tempat penjaga pintu keluar dungeon */
    public static function exit(int $map): array
    {
        [$x, $y] = self::entry($map);
        return [$x + 2, $y];
    }

    public static function blocked(int $map, int $x, int $y): bool
    {
        return $x < 0 || $y < 0 || $x >= self::WIDTH || $y >= self::HEIGHT || isset(self::layout(self::theme($map))[1][$y * self::WIDTH + $x]);
    }

    public static function canWalk(int $map, int $x, int $y): bool
    {
        return (isset(self::NAMES[$map]) || Data::isDungeon($map)) && !self::blocked($map, $x, $y);
    }

    /** Lantai batu: pelataran, dan jembatan di atas sungai desa. */
    private static function isStone(int $map, int $x, int $y): bool
    {
        if ($map === self::HALL) {
            return $y >= 7 && $y <= 13 && $x >= 9 && $x <= 18 || ($y < 7 && $y >= 3 && $x >= 12 && $x <= 15);
        }
        if ($map === self::SQUARE) {     // halaman depan, jembatan, lapangan besar
            return $x >= 12 && $x <= 15 || ($y >= 9 && $y <= 13 && $x >= 8 && $x <= 19) || ($y >= 23 && $y <= 32 && $x >= 6 && $x <= 21);
        }
        if ($map === self::FOREST) {
            return false;
        }
        if ($map === self::GATE) {
            return ($x >= 12 && $x <= 15) || ($y >= 23 && $y <= 30 && $x >= 10 && $x <= 19);
        }
        return ($y === self::FENCE_ROW || $y === self::FENCE_ROW - 1) && $x >= 12 && $x <= 15;
    }

    /** Jalan tanah: titik-titik yang dilalui, digambar dengan bercak tanah bertepi lembut. */
    private const TRAILS = [
        self::VILLAGE => [[[4, 11], [23, 11]], [[13, 8], [13, 17]], [[13, 24], [13, 32]], [[9, 9], [18, 9]], [[9, 13], [18, 13]], [[4, 31], [13, 29]], [[6, 25], [21, 25]], [[5, 19], [12, 19]]],
        self::GATE => [],
        self::HALL => [[[13, 14], [13, 32]], [[4, 24], [23, 24]], [[6, 17], [13, 21]], [[21, 17], [13, 21]], [[8, 29], [19, 29]]],
        self::SQUARE => [[[5, 14], [22, 14]]],
        self::FOREST => [[[13, 3], [13, 14]], [[13, 14], [8, 17]], [[13, 14], [18, 14]], [[13, 14], [13, 30]], [[6, 28], [20, 23]]],
    ];

    /** @return list<array{int,int,int,int}> [img, x kiri, y atas, transform] */
    private static function trail(int $map): array
    {
        $out = [];
        foreach (self::TRAILS[$map] as [[$x0, $y0], [$x1, $y1]]) {
            $steps = (int)ceil(max(abs($x1 - $x0), abs($y1 - $y0)) / 2.6);
            for ($i = 0; $i <= $steps; $i++) {
                $x = (int)(($x0 + ($x1 - $x0) * $i / $steps) * 24) + 12 - 36;
                $y = (int)(($y0 + ($y1 - $y0) * $i / $steps) * 24) + 12;
                $out[] = [380, $x, $y - 48, $i % 2 ? 2 : 0];
                $out[] = [380, $x, $y, $i % 2 ? 3 : 1];
            }
        }
        return $out;
    }

    /** Byte peta untuk GameMap.fromBytes (di-gzip). */
    public static function map(int $map): string
    {
        $name = self::name($map);
        $map = self::theme($map);
        [$objects, $blocked] = self::layout($map);
        $b = pack('n', strlen($name)) . $name;                // DataInputStream.readUTF
        $b .= pack('C2', self::WIDTH, self::HEIGHT);
        $b .= pack('C', count(self::IMAGES));
        foreach (self::IMAGES as $id) {
            $b .= pack('nC', $id, 0);
        }
        $b .= pack('C2', 9, 3);                               // 9 tile, 3 tileset
        $b .= pack('C4', 0, 0, 2, 2) . pack('C4', 1, 0, 2, 2) . pack('C4', 2, 0, 1, 1); // gambar, transform, kolom, baris
        $bits = array_fill(0, intdiv(self::WIDTH * self::HEIGHT + 31, 32), 0);
        foreach (array_keys($blocked) as $i) {
            $bits[$i >> 5] |= 1 << ($i & 31);
        }
        $b .= pack('C', count($bits)) . pack('N*', ...$bits);
        $trail = self::trail($map);
        $b .= pack('C', 3) . pack('C', 2);                    // 3 layer, pertama: tile
        for ($y = 0; $y < self::HEIGHT; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                $b .= pack('C', self::isWater($map, $x, $y) ? 8 : (self::isStone($map, $x, $y) ? 4 : 0) + ($y % 2) * 2 + ($x % 2));
            }
        }
        $b .= pack('C', 3) . pack('n', count($trail));        // layer piksel: jalan tanah
        foreach ($trail as [$img, $px, $py, $transform]) {
            $b .= pack('nnCC', $px & 0xFFFF, $py & 0xFFFF, array_search($img, self::IMAGES, true), $transform);
        }
        $b .= pack('C', 4) . pack('C', 0) . pack('n', count($objects)); // layer objek + pemain
        foreach ($objects as [$img, $px, $py, $transform]) {
            $b .= pack('nnCC', $px, $py, array_search($img, self::IMAGES, true), $transform);
        }
        return gzencode($b);
    }

    public static function bytes(Packet $p, string $data): void
    {
        $p->wRaw(substr(pack('N', strlen($data)), 1) . $data);
    }

    /** Balasan masuk dunia: blok detail pemain(2), item(16), skill(32), peta(256). */
    public static function enter(Packet $out, array $a, Items $items, Quests $quests, Skills $skills): void
    {
        $out->wInt((int)$a['map'])->wByte((int)$a['gx'])->wByte((int)$a['gy'])->wInt(2 | 4 | 8 | 16 | 32 | 256);
        self::player($out, $a, $skills->points((int)$a['id'], (int)$a['level']), $items);

        $quests->writeState($out, (int)$a['id']);        // blok 4 dan 8
        $items->writeBag($out, (int)$a['id']);
        $skills->writeLearned($out, (int)$a['id']);

        self::writeMap($out, (int)$a['map']);
    }

    /** Blok 256: peta, nama, tip, cuaca. */
    public static function writeMap(Packet $out, int $map): void
    {
        self::bytes($out, self::map($map));
        $out->wStr(self::name($map))->wStr('')->wByte(0);
    }

    /** Blok detail pemain; HP/MP selalu penuh. */
    public static function player(Packet $out, array $a, int $skillPoints, Items $items): void
    {
        $gear = $items->gear->bonus((int)$a['id']);
        $pets = $items->pets;
        // --- Player.fromBytes ---
        $out->wInt((int)$a['id'])->wStr($a['name'])->wStr('')->wStr('')
            ->wByte((int)$a['sex'])->wByte((int)$a['race'])->wByte((int)$a['job'])
            ->wByte((int)$a['level'])->wByte(0)->wInt(0)->wInt(0)        // level2, exp2, expMax2
            ->wInt((int)$a['icon1'])->wInt((int)$a['icon2'])->wInt((int)$a['icon3'])
            ->wInt(0)->wInt(0)->wByte(0)                                 // setting, status, mode
            ->wInt(-1)                                                   // tanpa negara
            ->wInt((int)$a['exp'])->wInt(Stats::expMax((int)$a['level']))
            ->wInt(Stats::hpMax($a, $gear))->wInt(Stats::mpMax($a, $gear))
            ->wShort(Stats::points($a))->wInt($skillPoints);             // poin atribut, poin skill
        foreach (Stats::attributes($a) as $value) {
            $out->wShort($value);                                        // str con agi int wis
        }
        $out->wInt(0)->wInt(0)->wInt((int)$a['money'])->wByte(20)->wByte(0); // uang x3, slot tas, gudang
        for ($i = 0; $i < 5; $i++) {
            $out->wInt(0);                                               // honor, city, kill, pk menang/kalah
        }
        $out->wByte(0)->wInt(-1)->wStr('')->wStr('');                    // master, pasangan, helpCountry, lovePlayer
        for ($i = 0; $i < 10; $i++) {
            $out->wInt(0);                                               // poin dan ignore_*
        }
        $out->wByte(0)->wByte(0)->wByte(0)                               // vip
            ->wByte(0)->wShort(0)                                        // auto skill
            ->wByte(0)                                                   // item set
            ->wByte(0)->wShort(0)->wByte(0)->wShort(0)->wByte(0)->wShort(0) // power, gelar
            ->wByte(0)->wInt(0);                                         // negara, enchant
        // --- pet, mercenary, notifikasi surat ---
        $pets->writeDetail($out, $pets->at((int)$a['id'], Pets::ACTIVE))->wByte(0)->wByte(0);
    }
}
