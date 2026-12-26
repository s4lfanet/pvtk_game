<?php
declare(strict_types=1);

/**
 * Atribut dan EXP. Peran tiap kelas mengikuti info World OL (CN),
 * tetapi ANGKANYA buatan sendiri (tidak ada di APK maupun sumber publik).
 * Rumus HP/MP disalin dari klien (actor/Player.java).
 */
final class Stats
{
    // job => [str, con, agi, int, wis]
    private const BASE = [
        1 => [12, 9, 15, 7, 7],   // Swordsman: agility
        2 => [7, 14, 8, 9, 12],   // Taoist: constitution + wisdom
        3 => [15, 13, 9, 6, 7],   // Warrior: strength
        4 => [6, 9, 8, 16, 11],   // Mage: intelligence
    ];

    public const POINTS_PER_LEVEL = 3;       // terlihat di video: naik level = poin atribut +3
    /** Kolom poin yang sudah dibagikan; urutannya sama dengan ID atribut klien 6-10. */
    public const ADDED = ['add_str', 'add_con', 'add_agi', 'add_int', 'add_wis'];

    /** @return int[] str, con, agi, int, wis (dasar kelas + poin yang dibagikan) */
    public static function attributes(array $a): array
    {
        $out = self::BASE[(int)$a['job']] ?? [10, 10, 10, 10, 10];
        foreach (self::ADDED as $i => $column) {
            $out[$i] += (int)$a[$column];
        }
        return $out;
    }

    /** Poin atribut yang belum dibagikan. */
    public static function points(array $a): int
    {
        $used = 0;
        foreach (self::ADDED as $column) {
            $used += (int)$a[$column];
        }
        return max(0, ((int)$a['level'] - 1) * self::POINTS_PER_LEVEL - $used);
    }

    /** @param array $gear tambahan dari Gear::bonus */
    public static function hpMax(array $a, array $gear): int
    {
        [$str, $con] = self::attributes($a);
        $str += $gear[1];
        $con += $gear[3];
        return intdiv($con * 65, 10) + $str * 3 + 100 + ((int)$a['level'] - 1) * 40 + $gear[11];
    }

    public static function mpMax(array $a, array $gear): int
    {
        [, , , $int, $wis] = self::attributes($a);
        $int += $gear[7];
        $wis += $gear[9];
        return intdiv($int * 75, 10) + intdiv($wis * 35, 10) + 50 + ((int)$a['level'] - 1) * 10 + $gear[13];
    }

    public static function expMax(int $level): int
    {
        return 40 * $level * $level + 60;
    }
}
