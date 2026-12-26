<?php
declare(strict_types=1);

/** Data dunia yang dikirim ke klien. Format mengikuti parser di APK. */
final class World
{
    public const MAP_ID = 1;
    public const NAME = 'Làng Diệu Kỳ';
    public const WIDTH = 28;                // tile @24px
    public const HEIGHT = 35;
    public const START = [13, 11];
    private const GATE_ROW = 21;            // pagar pemisah desa dan lapangan

    // Indeks => ID gambar di /map/1.pd (ada di dalam APK)
    private const IMAGES = [444, 162, 47, 705, 804, 1231, 1232, 87, 268, 24, 890, 1105, 1110, 72, 332, 334, 85, 23, 6, 267];

    // [ID gambar, x tengah, baris bawah, jumlah tile terhalang (lebar)]
    private const OBJECTS = [
        [47, 14, 9, 2],                                       // sumur
        [1110, 20, 13, 2], [1105, 23, 15, 3], [72, 21, 15, 1], // lapak pedagang
        [6, 8, 7, 3], [23, 4, 13, 2], [267, 22, 19, 2], [72, 9, 7, 1],
        [87, 3, 19, 2], [268, 25, 9, 3], [87, 11, 3, 2], [268, 18, 19, 3],
    ];
    private const FLOWERS = [[332, 10, 9], [334, 18, 9], [85, 11, 14], [332, 17, 15], [334, 5, 17], [85, 23, 4], [332, 7, 25], [85, 20, 29]];
    private const HUTS = [[705, 5, 7], [804, 22, 7], [705, 5, 17], [804, 11, 19]];  // [ID, x tengah, baris bawah]

    /** @return array{0: list<array{int,int,int,int}>, 1: array<int,bool>} objek [img,x,y,transform] dan tile terhalang */
    private static function layout(): array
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
        foreach (self::OBJECTS as [$img, $x, $row, $wide]) {
            $objects[] = [$img, $x * 24, $row * 24 + 23, 0];
            $block($x - intdiv($wide, 2), $x - intdiv($wide, 2) + $wide - 1, $row, $row);
        }
        foreach (self::HUTS as [$img, $x, $row]) {            // gambar separuh: kiri + cermin
            $half = $img === 705 ? 37 : 44;
            $objects[] = [$img, $x * 24 - $half, $row * 24 + 23, 0];
            $objects[] = [$img, $x * 24 + $half, $row * 24 + 23, 2];
            $block($x - 3, $x + 2, $row - 2, $row);
        }
        foreach (self::FLOWERS as [$img, $x, $row]) {
            $objects[] = [$img, $x * 24, $row * 24 + 12, 0];
        }
        // pohon keliling peta
        for ($x = 1; $x < self::WIDTH; $x += 3) {
            $objects[] = [$x % 2 ? 1231 : 1232, $x * 24 + 12, 47, 0];
            $objects[] = [$x % 2 ? 1232 : 1231, $x * 24 + 12, self::HEIGHT * 24 - 1, 0];
        }
        for ($y = 5; $y < self::HEIGHT - 2; $y += 4) {
            $objects[] = [1231, 30, $y * 24 + 23, 0];
            $objects[] = [1232, self::WIDTH * 24 - 30, $y * 24 + 23, 0];
        }
        $block(0, self::WIDTH - 1, 0, 1);
        $block(0, self::WIDTH - 1, self::HEIGHT - 1, self::HEIGHT - 1);
        $block(0, 1, 0, self::HEIGHT - 1);
        $block(self::WIDTH - 2, self::WIDTH - 1, 0, self::HEIGHT - 1);
        // pagar dengan gerbang di tengah
        foreach (range(2, self::WIDTH - 3) as $x) {
            if ($x < 12 || $x > 15) {
                $objects[] = [24, $x * 24 + 12, self::GATE_ROW * 24 + 23, 0];
                $block($x, $x, self::GATE_ROW, self::GATE_ROW);
            }
        }
        $objects[] = [890, 14 * 24, self::GATE_ROW * 24 + 23, 0];
        $block(11, 11, self::GATE_ROW, self::GATE_ROW);
        $block(16, 16, self::GATE_ROW, self::GATE_ROW);
        return [$objects, $blocked];
    }

    public static function canWalk(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < self::WIDTH && $y < self::HEIGHT
            && !isset(self::layout()[1][$y * self::WIDTH + $x]);
    }

    /** Byte peta untuk GameMap.fromBytes (di-gzip). */
    public static function map(): string
    {
        [$objects, $blocked] = self::layout();
        $b = pack('n', strlen(self::NAME)) . self::NAME;      // DataInputStream.readUTF
        $b .= pack('C2', self::WIDTH, self::HEIGHT);
        $b .= pack('C', count(self::IMAGES));
        foreach (self::IMAGES as $id) {
            $b .= pack('nC', $id, 0);
        }
        $b .= pack('C2', 8, 2);                               // 8 tile, 2 tileset
        $b .= pack('C4', 0, 0, 2, 2) . pack('C4', 1, 0, 2, 2); // gambar, transform, kolom, baris
        $bits = array_fill(0, intdiv(self::WIDTH * self::HEIGHT + 31, 32), 0);
        foreach (array_keys($blocked) as $i) {
            $bits[$i >> 5] |= 1 << ($i & 31);
        }
        $b .= pack('C', count($bits)) . pack('N*', ...$bits);
        $b .= pack('C', 2) . pack('C', 2);                    // 2 layer, pertama: tile
        for ($y = 0; $y < self::HEIGHT; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                $path = ($x >= 12 && $x <= 15 && $y >= 9)     // jalan ke gerbang
                    || ($y >= 8 && $y <= 13 && $x >= 9 && $x <= 18)  // alun-alun
                    || (($y === 10 || $y === 11) && $x >= 4 && $x <= 23);
                $b .= pack('C', ($path ? 4 : 0) + ($y % 2) * 2 + ($x % 2));
            }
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
    public static function enter(Packet $out, array $a, Items $items, Quests $quests): void
    {
        $out->wInt(self::MAP_ID)->wByte((int)$a['gx'])->wByte((int)$a['gy'])->wInt(2 | 4 | 8 | 16 | 32 | 256);
        self::player($out, $a);

        $quests->writeState($out, (int)$a['id']);        // blok 4 dan 8
        $items->writeBag($out, (int)$a['id']);
        $out->wShort(0);   // skill

        self::bytes($out, self::map());
        $out->wStr(self::NAME)->wStr('')->wByte(0); // nama, tip, cuaca
    }

    /** Blok detail pemain; HP/MP selalu penuh. */
    public static function player(Packet $out, array $a): void
    {
        // --- Player.fromBytes ---
        $out->wInt((int)$a['id'])->wStr($a['name'])->wStr('')->wStr('')
            ->wByte((int)$a['sex'])->wByte((int)$a['race'])->wByte((int)$a['job'])
            ->wByte((int)$a['level'])->wByte(0)->wInt(0)->wInt(0)        // level2, exp2, expMax2
            ->wInt((int)$a['icon1'])->wInt((int)$a['icon2'])->wInt((int)$a['icon3'])
            ->wInt(0)->wInt(0)->wByte(0)                                 // setting, status, mode
            ->wInt(-1)                                                   // tanpa negara
            ->wInt((int)$a['exp'])->wInt(Stats::expMax((int)$a['level']))
            ->wInt(Stats::hpMax($a))->wInt(Stats::mpMax($a))
            ->wShort(0)->wInt(0);                                        // cp, sp
        foreach (Stats::attributes((int)$a['job']) as $value) {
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
        $out->wByte(-1)->wByte(0)->wByte(0);
    }
}
