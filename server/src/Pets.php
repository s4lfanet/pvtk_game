<?php
declare(strict_types=1);

/**
 * Peliharaan. Satu baris = satu pet; slot 1 = sedang aktif, slot 30+ = di dalam tas.
 * Nama, ikon, dan sumber telur dari APK; angka atributnya buatan sendiri.
 */
final class Pets
{
    public const ACTIVE = 1;                 // PlayerBag.PET_POS
    private const ITEM_TYPE = 32;            // ITEM_TYPE_PET
    private const AGE_MS = 3650 * 86400000;  // umur pet: praktis tidak habis

    // jenis => [nama, nomor sprite (1 = sprite 500), ikon tas, kualitas, job (9 = AGI), atribut awal, tambahan per level]
    private const SPECIES = [
        1 => ['战鹰 Zhan Ying', 4, 7, 3, 9, [10, 10, 14, 6, 8], [2, 2, 3, 1, 1]],
    ];

    public static function exists(int $species): bool
    {
        return isset(self::SPECIES[$species]);
    }

    public function __construct(private Database $db) {}

    public function at(int $actor, int $slot): ?array
    {
        return $this->db->run('SELECT * FROM pets WHERE actor_id=? AND slot=?', [$actor, $slot])->fetch() ?: null;
    }

    /** @return list<array> semua pet pemain */
    public function all(int $actor): array
    {
        return $this->db->run('SELECT * FROM pets WHERE actor_id=? ORDER BY slot', [$actor])->fetchAll();
    }

    public function create(int $actor, int $slot, int $species): array
    {
        $this->db->run('INSERT INTO pets(actor_id, slot, species, name) VALUES(?,?,?,?)',
            [$actor, $slot, $species, self::SPECIES[$species][0]]);
        return $this->at($actor, $slot);
    }

    /** Aktifkan pet dari tas; yang sedang aktif bertukar tempat (sama seperti swapItem di klien). */
    public function equip(int $actor, int $slot): bool
    {
        $pet = $this->at($actor, $slot);
        if (!$pet || $slot === self::ACTIVE) {
            return false;
        }
        $old = $this->at($actor, self::ACTIVE);
        $this->db->run('UPDATE pets SET slot=? WHERE id=?', [self::ACTIVE, $pet['id']]);
        if ($old) {
            $this->db->run('UPDATE pets SET slot=? WHERE id=?', [$slot, $old['id']]);
        }
        return true;
    }

    public function rest(int $actor, int $slot): void
    {
        $this->db->run('UPDATE pets SET slot=? WHERE actor_id=? AND slot=?', [$slot, $actor, self::ACTIVE]);
    }

    public function release(int $actor, int $slot): bool
    {
        return $slot !== self::ACTIVE
            && $this->db->run('DELETE FROM pets WHERE actor_id=? AND slot=?', [$actor, $slot])->rowCount() > 0;
    }

    public function rename(int $actor, int $slot, string $name): bool
    {
        $name = trim($name);
        return $name !== '' && mb_strlen($name) <= 12
            && $this->db->run('UPDATE pets SET name=? WHERE actor_id=? AND slot=?', [$name, $actor, $slot])->rowCount() > 0;
    }

    /** @return array{string,int}|null nama dan ikon pet aktif, untuk pemain lain */
    public function brief(int $actor): ?array
    {
        $pet = $this->at($actor, self::ACTIVE);
        return $pet ? [$pet['name'], self::SPECIES[(int)$pet['species']][1]] : null;
    }

    /** MyPet.fromBytesDetail; tanpa pet = satu byte -1. */
    public function writeDetail(Packet $p, ?array $pet): Packet
    {
        if (!$pet) {
            return $p->wByte(-1);
        }
        [, $style, , $grade, $job, $base, $grow] = self::SPECIES[(int)$pet['species']];
        $level = (int)$pet['level'];
        $stat = array_map(static fn($b, $g) => $b + $g * ($level - 1), $base, $grow);
        [$str, $con, , $int, $wis] = $stat;
        $p->wByte((int)$pet['id'] % 100)->wStr($pet['name'])->wByte($level)->wInt($style)
            ->wInt(intdiv($con * 65, 10) + $str * 3 + 100 + ($level - 1) * 20)      // rumus HP/MP klien
            ->wInt($int * 5 + $wis * 2 + 40 + ($level - 1) * 5)
            ->wInt((int)$pet['exp'])->wInt(Stats::expMax($level))->wInt(0);         // poin skill pet: belum ada
        foreach ($stat as $value) {
            $p->wShort($value);
        }
        return $p->wByte(30)->wByte(30)->wByte(0)->wByte($level - 1)                // tumbuh, bakat, poin, level tumbuh
            ->wLong(self::AGE_MS)->wShort(95)->wByte(0)                             // umur, akurasi, serang jarak dekat
            ->wShort(8 + $level * 3)->wShort(12 + $level * 4)->wByte(0)
            ->wByte($job)->wByte($grade)
            ->wByte(0)->wShort(0)->wShort(0)                                        // skill otomatis, daftar skill
            ->wByte(0)->wInt(0)->wShort(0);                                         // VIP, status bawaan, ikon kepala
    }

    /** Item.fromBytes untuk pet (kelas 3). */
    public static function writeItem(Packet $p, array $pet): void
    {
        [, $style, $icon, $grade] = self::SPECIES[(int)$pet['species']];
        $p->wShort(1)->wShort(0)->wByte(0)->wByte(0)->wShort(0)->wShort((int)$pet['slot'])->wByte(0)
            ->wByte(self::ITEM_TYPE)->wStr($pet['name'])->wByte($icon)->wStr('Peliharaan yang ikut bertarung.')
            ->wByte($grade)->wByte(0)->wShort($style)->wByte((int)$pet['level'])->wByte(0);
    }

    /**
     * EXP pet aktif setelah menang, ditulis dengan format parsePetReward (diawali penanda "punya pet").
     * Level pet tidak bisa melewati level pemiliknya, sebab klien menolak memasang pet yang lebih tinggi.
     */
    public function reward(Packet $p, int $actor, int $gain, int $ownerLevel): void
    {
        $pet = $this->at($actor, self::ACTIVE);
        if (!$pet) {
            $p->wByte(0);
            return;
        }
        $level = (int)$pet['level'];
        $exp = (int)$pet['exp'] + $gain;
        $up = 0;
        while ($level < $ownerLevel && $exp >= Stats::expMax($level)) {
            $exp -= Stats::expMax($level);
            $level++;
            $up++;
        }
        $exp = min($exp, Stats::expMax($level) - 1);
        if (!$up) {
            $gain = $exp - (int)$pet['exp'];         // tertahan di batas level pemilik
        }
        $this->db->run('UPDATE pets SET level=?, exp=? WHERE id=?', [$level, $exp, $pet['id']]);
        $p->wByte(1)->wInt($gain)->wByte($up);
        if ($up) {
            $p->wShort(0)->wByte($up);               // poin skill, level tumbuh
            foreach (self::SPECIES[(int)$pet['species']][6] as $grow) {
                $p->wShort($grow * $up);
            }
            $p->wInt($exp)->wInt(Stats::expMax($level))->wByte(0)->wByte(0);
        }
    }
}
