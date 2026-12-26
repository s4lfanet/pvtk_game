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

    /** @return int[] str, con, agi, int, wis */
    public static function attributes(int $job): array
    {
        return self::BASE[$job] ?? [10, 10, 10, 10, 10];
    }

    public static function hpMax(array $a): int
    {
        [$str, $con] = self::attributes((int)$a['job']);
        return intdiv($con * 65, 10) + $str * 3 + 100 + ((int)$a['level'] - 1) * 40;
    }

    public static function mpMax(array $a): int
    {
        [, , , $int, $wis] = self::attributes((int)$a['job']);
        return intdiv($int * 75, 10) + intdiv($wis * 35, 10) + 50 + ((int)$a['level'] - 1) * 10;
    }

    public static function expMax(int $level): int
    {
        return 40 * $level * $level + 60;
    }
}
