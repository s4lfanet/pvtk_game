<?php
declare(strict_types=1);

/** Monster dan NPC tiap peta. Sprite 500/504/508 ada di dalam APK. */
final class Monsters
{
    // id => [nama, sprite, level, hp, atkMin, atkMax, exp, uang]
    public const TYPES = [
        1 => ['Kucing Liar', 500, 1, 60, 5, 9, 20, 5],
        2 => ['Rubah Hutan', 508, 3, 130, 9, 15, 45, 12],
        3 => ['Roh Api', 504, 5, 240, 15, 24, 90, 25],
        4 => ['Tiểu Ác Ma', 512, 4, 180, 11, 18, 70, 18],
        5 => ['Lính Tà Linh', 516, 6, 280, 16, 26, 120, 32],
        6 => ['Xác Thối', 520, 8, 400, 22, 34, 190, 48],
        // faksi Timur
        7 => ['Xạ Thủ Tập Kích', 524, 1, 70, 5, 10, 25, 7],
        8 => ['Ma Ác Tăng', 528, 3, 130, 9, 15, 45, 12],
        9 => ['Giáo Yêu Bao Vây', 532, 5, 230, 14, 22, 85, 22],
        10 => ['Hợi Khởi', 536, 7, 420, 18, 28, 220, 80],
        // desa (quest awal)
        11 => ['Anjing Husky', 500, 1, 30, 3, 5, 5, 0],
        12 => ['Pencuri', 504, 1, 45, 4, 7, 5, 0],
    ];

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
    ];

    // peta => [groupId, gx, gy]; ID NPC monster = urutan + 1
    private const SPAWNS = [
        World::VILLAGE => [[11, 8, 24], [12, 19, 24], [1, 6, 28], [2, 21, 28], [3, 14, 29]],   // maksimum 5: ID NPC warga mulai 6
        World::GATE => [[4, 7, 9], [4, 19, 9], [4, 9, 15], [4, 18, 17], [5, 5, 19], [5, 23, 12], [6, 6, 32], [6, 13, 32]],
        World::HALL => [[7, 7, 22], [7, 20, 22], [8, 6, 17], [8, 21, 17], [9, 8, 29], [9, 19, 29], [10, 14, 31]],
    ];

    // Warga: id => [peta, nama, sprite, gx, gy, tipe (0 quest, 2 toko, 3 portal), ucapan]. ID unik di semua peta.
    // Sprite 701/901 = model cadangan klien. Posisi Quân Ca dan Trân Ni mengikuti teks asli di APK.
    private const PEOPLE = [
        6 => [World::VILLAGE, 'Trưởng Thôn', 701, 11, 10, 0, 'Semoga Làng Diệu Kỳ selalu damai.'],
        7 => [World::VILLAGE, 'Vân Thường', 901, 18, 11, 0, 'Berburu butuh kesabaran.'],
        8 => [World::VILLAGE, 'Tiểu Duyệt', 901, 7, 11, 0, 'Jahitanku belum selesai.'],
        9 => [World::VILLAGE, 'Chàng Sầu', 701, 5, 19, 0, 'Haah...'],
        10 => [World::VILLAGE, 'Penjaga Sumur', 701, 17, 9, 0, 'Air sumur desa ini jernih sekali.'],
        11 => [World::VILLAGE, 'Pedagang', 901, 20, 14, 2, 'Silakan lihat ramuan saya.'],
        12 => [World::VILLAGE, 'Hiên Tỷ', 901, 4, 31, 3, 'Mau meninggalkan desa? Aku bisa mengantarmu.'],
        13 => [World::VILLAGE, 'Đông Hải', 701, 15, 15, 0, 'Akulah Đông Hải yang tersohor!'],
        20 => [World::GATE, 'Quân Ca', 701, 13, 23, 0, 'Bertahanlah, musuh masih banyak.'],
        21 => [World::GATE, 'Trân Ni', 901, 16, 28, 0, 'Kapakku sudah siap!'],
        22 => [World::GATE, 'Pedagang', 901, 18, 24, 2, 'Ramuan untuk para pejuang.'],
        23 => [World::GATE, 'Penjaga Gerbang', 701, 14, 3, 3, 'Jalan pulang ke desa.'],
        30 => [World::HALL, 'Tử Yên', 901, 17, 11, 0, 'Aku yang memandu para tamu.'],
        31 => [World::HALL, 'Trưởng Lão', 701, 11, 10, 0, 'Thục Sơn menyambut para pendekar.'],
        32 => [World::HALL, 'Nghiêm Phong', 701, 5, 24, 0, 'Ma Giáo ada di mana-mana!'],
        33 => [World::HALL, 'Hàn Tùng', 701, 22, 24, 0, 'Aku murid baru Thục Sơn.'],
        34 => [World::HALL, 'Pedagang', 901, 19, 13, 2, 'Ramuan untuk para tamu.'],
    ];

    // ID portal => [peta tujuan, gx, gy, teks pilihan]
    private const PORTALS = [
        12 => [World::GATE, 14, 6, 'Pergi ke Cổng Làng'],
        23 => [World::VILLAGE, 5, 31, 'Kembali ke Làng Diệu Kỳ'],
    ];

    /** @return array{int,int,int} [peta, gx, gy] NPC warga */
    public static function position(int $npc): array
    {
        $p = self::PEOPLE[$npc];
        return [$p[0], $p[3], $p[4]];
    }

    /** @return array{int,int}|null posisi salah satu monster jenis ini di peta */
    public static function spawnOf(int $map, int $type): ?array
    {
        foreach (self::SPAWNS[$map] as [$group, $gx, $gy]) {
            if (self::GROUPS[$group][0] === $type) {
                return [$gx, $gy];
            }
        }
        return null;
    }

    /** @return array{int,int,int,int,int}|null portal dari $from ke $to: [gx, gy, peta, x tiba, y tiba] */
    public static function portal(int $from, int $to): ?array
    {
        if ($from === World::VILLAGE && $to === World::HALL) {   // Hiên Tỷ, faksi Timur
            return [self::PEOPLE[12][3], self::PEOPLE[12][4], World::HALL, ...World::START];
        }
        foreach (self::PORTALS as $id => [$map, $x, $y]) {
            if (self::PEOPLE[$id][0] === $from && $map === $to) {
                return [self::PEOPLE[$id][3], self::PEOPLE[$id][4], $map, $x, $y];
            }
        }
        return null;
    }

    /** Data NPC (di-gzip) untuk NPC.parseNPCData; tipe 1 = monster di peta. */
    public static function npcData(int $map, array $signs = [], bool $newbie = false, bool $east = false): string
    {
        $utf = static fn(string $s) => pack('n', strlen($s)) . $s;
        $people = array_filter(self::PEOPLE, static fn($p) => $p[0] === $map);
        $b = pack('C', count(self::SPAWNS[$map]) + count($people));
        foreach (self::SPAWNS[$map] as $i => [$group, $gx, $gy]) {
            $t = self::TYPES[self::GROUPS[$group][0]];
            $b .= pack('C4', 0, $i + 1, 0, 1)          // sign, id, missionGroup, tipe
                . pack('n2', $t[1], 0)                  // icon, businessIcon
                . $utf($t[0]) . $utf('') . $utf('')
                . pack('C6', 3, 0, $gx, $gy, 1, 1)      // tampil+aktif, arah, posisi, jangkauan
                . pack('nC', $group, 30);               // battleID, jeda muncul
        }
        foreach ($people as $id => [, $name, $sprite, $gx, $gy, $type, $talk]) {
            $status = 3 | ($newbie && ($id === Quests::CHIEF || $id === Quests::ELDER) ? 128 : 0);   // 128 = NPC pemandu
            $b .= pack('C4', $signs[$id] ?? 0, $id, 0, $type)
                . pack('n2', $sprite, 0)
                . $utf($name) . $utf($talk) . $utf($talk)
                . pack('C6', $status, 0, $gx, $gy, 0, 0);
            if ($type === 2) {
                $b .= $utf('Beli ramuan') . pack('n', Items::SHOP_ID);
            } elseif ($type === 3) {
                [$to, $x, $y, $label] = $id === 12 && $east
                    ? [World::HALL, ...World::START, 'Pergi ke Điện Đón Khách'] : self::PORTALS[$id];
                $b .= $utf($label) . pack('nC2', $to, $x, $y);
            }
        }
        return gzencode($b);
    }

    public static function writeGroups(Packet $p): void
    {
        $p->wByte(count(self::GROUPS));
        foreach (self::GROUPS as $id => [$type, $positions]) {
            $p->wShort($id)->wByte(0)->wShort(0)->wByte(0);   // tipe, grup lanjutan, flag
            for ($pos = 0; $pos < 10; $pos++) {
                $p->wShort(in_array($pos, $positions, true) ? $type : 0);
            }
        }
    }

    public static function writeTypes(Packet $p): void
    {
        $p->wByte(count(self::TYPES));
        foreach (self::TYPES as $id => [$name, $sprite, $level, $hp, $min, $max]) {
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
