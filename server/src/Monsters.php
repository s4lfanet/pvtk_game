<?php
declare(strict_types=1);

/** Monster dan NPC di Làng Diệu Kỳ. Sprite 500/504/508 ada di dalam APK. */
final class Monsters
{
    // id => [nama, sprite, level, hp, atkMin, atkMax, exp, uang]
    public const TYPES = [
        1 => ['Kucing Liar', 500, 1, 60, 5, 9, 20, 5],
        2 => ['Rubah Hutan', 508, 3, 130, 9, 15, 45, 12],
        3 => ['Roh Api', 504, 5, 240, 15, 24, 90, 25],
    ];

    // groupId => [id monster, posisi di arena]
    public const GROUPS = [
        1 => [1, [4]],
        2 => [2, [4]],
        3 => [3, [4]],
    ];

    // [groupId, gx, gy]
    private const SPAWNS = [[1, 8, 24], [1, 19, 24], [2, 6, 28], [2, 21, 28], [3, 14, 29]];

    // Warga: [nama, sprite, gx, gy, tipe (0 quest, 2 toko), ucapan]. Sprite 701/901 = model cadangan klien.
    // Sumur memakai sprite 0 (tak terlihat) di depan gambar sumur.
    private const PEOPLE = [
        ['Trưởng Thôn', 701, 11, 10, 0, 'Semoga Làng Diệu Kỳ selalu damai.'],
        ['Vân Thường', 901, 18, 11, 0, 'Berburu butuh kesabaran.'],
        ['Tiểu Duyệt', 901, 7, 11, 0, 'Jahitanku belum selesai.'],
        ['Chàng Sầu', 701, 5, 19, 0, 'Haah...'],
        ['Giếng Nước', 0, 14, 10, 0, 'Air sumur yang jernih.'],
        ['Pedagang', 901, 20, 14, 2, 'Silakan lihat ramuan saya.'],
    ];

    /** @return array{int,int} posisi NPC warga menurut ID di peta */
    public static function position(int $npc): array
    {
        $p = self::PEOPLE[$npc - count(self::SPAWNS) - 1];
        return [$p[2], $p[3]];
    }

    /** Data NPC (di-gzip) untuk NPC.parseNPCData; tipe 1 = monster di peta. */
    public static function npcData(array $signs = [], bool $newbie = false): string
    {
        $utf = static fn(string $s) => pack('n', strlen($s)) . $s;
        $b = pack('C', count(self::SPAWNS) + count(self::PEOPLE));
        foreach (self::SPAWNS as $i => [$group, $gx, $gy]) {
            $t = self::TYPES[self::GROUPS[$group][0]];
            $b .= pack('C4', 0, $i + 1, 0, 1)          // sign, id, missionGroup, tipe
                . pack('n2', $t[1], 0)                  // icon, businessIcon
                . $utf($t[0]) . $utf('') . $utf('')
                . pack('C6', 3, 0, $gx, $gy, 1, 1)      // tampil+aktif, arah, posisi, jangkauan
                . pack('nC', $group, 30);               // battleID, jeda muncul
        }
        foreach (self::PEOPLE as $i => [$name, $sprite, $gx, $gy, $type, $talk]) {
            $id = count(self::SPAWNS) + $i + 1;
            $status = 3 | ($newbie && $id === Quests::CHIEF ? 128 : 0);   // 128 = NPC pemandu
            $b .= pack('C4', $signs[$id] ?? 0, $id, 0, $type)
                . pack('n2', $sprite, 0)
                . $utf($name) . $utf($talk) . $utf($talk)
                . pack('C6', $status, 0, $gx, $gy, 0, 0);
            if ($type === 2) {
                $b .= $utf('Beli ramuan') . pack('n', Items::SHOP_ID);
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
