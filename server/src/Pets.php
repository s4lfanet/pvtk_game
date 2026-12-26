<?php
declare(strict_types=1);

/**
 * Peliharaan. Satu baris = satu pet; slot 1 = sedang aktif, slot 30+ = di dalam tas.
 * Nama telur, peran, dan skill khas mengikuti teks APK; angka atribut dan kekuatan skill buatan sendiri.
 */
final class Pets
{
    public const ACTIVE = 1;                 // PlayerBag.PET_POS
    public const SKILL_SHOP = 2100;          // 2000-3499 = toko skill pet di klien
    public const EXP_TICKET = 118, PURIFY_STONE = 40004, POTENTIAL_STONE = 40020;   // power dan ID yang dikenal klien
    private const ITEM_TYPE = 32;            // ITEM_TYPE_PET
    private const AGE_MS = 3650 * 86400000;  // umur pet: praktis tidak habis
    private const SP_PER_LEVEL = 10, MAX_SKILL = 10, AUTO_SLOTS = 6;
    public const TRAITS = [7 => 'Bijak', 8 => 'Gagah', 9 => 'Lincah'];
    public const KINDS = ['Diajarkan pelatih', 'Bakat acak (Batu Potensi)', 'Skill khas'];

    // jenis => [nama, nomor sprite (1 = sprite 500), ikon tas, kualitas, sifat, serangan, STR CON AGI INT WIS awal, tambahan per level, skill khas]
    public const SPECIES = [
        1 => ['战鹰 Elang Perang', 4, 7, 2, 9, 0, 10, 10, 14, 6, 8, 2, 2, 3, 1, 1, [5000, 5102]],
        2 => ['猎犬 Anjing Pemburu', 1, 7, 0, 8, 0, 12, 10, 9, 5, 6, 2, 2, 2, 1, 1, [5301]],
        3 => ['猎猫 Kucing Pemburu', 12, 7, 0, 9, 0, 10, 9, 12, 6, 7, 2, 1, 3, 1, 1, [5302]],
        4 => ['熊猫 Panda', 6, 7, 2, 8, 0, 11, 16, 8, 7, 9, 2, 4, 1, 1, 2, [5303, 5308]],
        5 => ['女仆 Pelayan Imut', 2, 7, 2, 7, 4, 6, 12, 9, 12, 13, 1, 2, 1, 3, 3, [5304]],
        6 => ['魔法精灵 Peri Sihir', 7, 7, 1, 7, 4, 5, 9, 9, 14, 10, 1, 1, 1, 4, 2, [5305]],
        7 => ['火精灵 Roh Api', 5, 7, 2, 8, 2, 12, 10, 14, 7, 7, 2, 2, 4, 1, 1, [5306]],
        8 => ['寒冰 Roh Es', 26, 7, 2, 7, 4, 6, 12, 9, 14, 11, 1, 2, 1, 4, 2, [5307]],
        9 => ['熊战士 Beruang Petarung', 42, 7, 1, 8, 0, 14, 13, 8, 5, 7, 3, 3, 1, 1, 1, [5308]],
        10 => ['雪犬 Serigala Salju', 28, 7, 3, 8, 0, 16, 13, 13, 7, 8, 4, 3, 3, 1, 1, [5301, 5102]],
        11 => ['蒙面骑士 Ksatria Bertopeng', 44, 7, 3, 8, 0, 14, 18, 9, 7, 10, 3, 5, 1, 1, 2, [5310, 5022]],
        12 => ['小青龙 Naga Biru Kecil', 29, 7, 4, 7, 4, 9, 15, 12, 18, 14, 1, 3, 2, 5, 3, [5311, 5304]],
        13 => ['九尾灵狐 Rubah Ekor Sembilan', 34, 7, 4, 7, 4, 8, 14, 14, 19, 13, 1, 3, 2, 6, 2, [5309, 5305]],
        14 => ['元素领主 Penguasa Elemen', 41, 7, 3, 8, 0, 15, 18, 8, 9, 9, 3, 5, 1, 1, 2, [5312, 5308]],
    ];

    // id => [nama, keterangan, level pet minimum, efek, nilai awal, tambahan/level, [serangan, sasaran, MP, animasi]|null = pasif, golongan]
    // efek: 1 STR 3 CON 5 AGI 7 INT (nomor +1 = persen), 12 HP%, 27 kritis%, 28/29/30 serangan tebas/tusuk/sihir%, 49 pulih HP, 81 kerusakan
    public const SKILLS = [
        5000 => ['Sergapan Elang', 'Menukik ke musuh berbentuk salib.', 1, 81, 12, 9, [0, 16, 6, 1341], 2],
        5301 => ['Terkaman Anjing Salju', 'Menerkam dua musuh depan-belakang.', 1, 81, 14, 10, [0, 11, 6, 1341], 2],
        5302 => ['Cakar Kilat', 'Mencakar dua musuh berjajar.', 1, 81, 13, 10, [0, 12, 6, 1338], 2],
        5303 => ['Santapan', 'Memulihkan HP kawan yang paling lemah.', 1, 49, 40, 25, [6, 33, 8, 1332], 2],
        5304 => ['Pil Penyembuh', 'Memulihkan HP pemiliknya.', 1, 49, 60, 35, [6, 35, 8, 1332], 2],
        5305 => ['Sambaran Petir', 'Petir ke dua musuh berjajar.', 1, 81, 15, 11, [4, 12, 8, 1307], 2],
        5306 => ['Tusukan Api', 'Tusukan cepat ke satu musuh.', 1, 81, 20, 14, [2, 10, 6, 1338], 2],
        5307 => ['Serbuan Beku', 'Hawa beku berbentuk salib.', 1, 81, 13, 10, [4, 16, 9, 1382], 2],
        5308 => ['Kulit Tebal', 'Menambah CON.', 1, 3, 4, 3, null, 2],
        5309 => ['Badai Salju', 'Sihir es ke semua musuh.', 1, 81, 12, 9, [4, 19, 12, 1382], 2],
        5310 => ['Zirah Raja', 'Menambah HP maksimum.', 1, 12, 8, 3, null, 2],
        5311 => ['Napas Naga', 'Api naga ke area kotak.', 1, 81, 16, 12, [4, 17, 10, 1354], 2],
        5312 => ['Amukan Lava', 'Tebasan ke musuh berbentuk salib.', 1, 81, 14, 10, [0, 16, 8, 1329], 2],
        5022 => ['Zirah Kuno', 'Menambah tahan tebas.', 1, 31, 8, 4, null, 2],
        5102 => ['Kelincahan Bawaan', 'Menambah AGI.', 1, 5, 3, 2, null, 2],
        5401 => ['Latihan STR', 'Menambah STR.', 1, 1, 2, 2, null, 0],
        5402 => ['Latihan CON', 'Menambah CON.', 1, 3, 2, 2, null, 0],
        5403 => ['Latihan AGI', 'Menambah AGI.', 1, 5, 2, 2, null, 0],
        5404 => ['Latihan INT', 'Menambah INT.', 1, 7, 2, 2, null, 0],
        5405 => ['Penguat Tubuh', 'Menambah HP maksimum.', 3, 12, 3, 2, null, 0],
        5406 => ['Tenaga Tebas', 'Menambah serangan tebas.', 3, 28, 3, 2, null, 0],
        5407 => ['Tenaga Tusuk', 'Menambah serangan tusuk.', 3, 29, 3, 2, null, 0],
        5408 => ['Tenaga Sihir', 'Menambah serangan sihir.', 3, 30, 3, 2, null, 0],
        5409 => ['Naluri Berburu', 'Menambah peluang kritis.', 5, 27, 2, 1, null, 0],
        5501 => ['Bakat: Daya Hidup', 'Menambah HP maksimum.', 1, 12, 6, 4, null, 1],
        5502 => ['Bakat: Kuat', 'Menambah STR dalam persen.', 1, 2, 5, 3, null, 1],
        5503 => ['Bakat: Kokoh', 'Menambah CON dalam persen.', 1, 4, 5, 3, null, 1],
        5504 => ['Bakat: Gesit', 'Menambah AGI dalam persen.', 1, 6, 5, 3, null, 1],
        5505 => ['Bakat: Cerdas', 'Menambah INT dalam persen.', 1, 8, 5, 3, null, 1],
        5506 => ['Bakat: Tajam', 'Menambah peluang kritis.', 1, 27, 4, 2, null, 1],
        5507 => ['Bakat: Sayatan', 'Menyayat satu musuh.', 1, 81, 18, 12, [0, 10, 5, 1341], 1],
        5508 => ['Bakat: Panggilan Petir', 'Petir ke dua musuh berjajar.', 1, 81, 14, 10, [4, 12, 8, 1307], 1],
        5509 => ['Bakat: Pertolongan', 'Memulihkan HP kawan yang paling lemah.', 1, 49, 40, 25, [6, 33, 8, 1332], 1],
    ];
    // indeks baris jenis
    public const NAME = 0, STYLE = 1, ICON = 2, GRADE = 3, TRAIT = 4, ATTACK = 5, BASE = 6, GROW = 11, SKILL = 16;

    public static function exists(int $species): bool
    {
        return isset(Data::$pet[$species]);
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
        $name = mb_substr(trim(preg_replace('/^.*\p{Han}\s*/u', '', Data::$pet[$species][self::NAME])) ?: 'Pet', 0, 12);
        $this->db->run('INSERT INTO pets(actor_id, slot, species, name, grow, compre) VALUES(?,?,?,?,?,?)',
            [$actor, $slot, $species, $name, random_int(20, 40), random_int(20, 40)]);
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
        return $pet ? [$pet['name'], Data::$pet[(int)$pet['species']][self::STYLE]] : null;
    }

    /** @return array<int,int> id => level untuk skill hasil belajar dan bakat; yang sudah dihapus dari panel dilewati */
    private static function known(string $json): array
    {
        return array_intersect_key(array_map('intval', json_decode($json, true) ?: []), Data::$petskill);
    }

    /** Level skill khas naik sendiri bersama level pet; bakat (compre) mempercepatnya. @return array<int,int> */
    private static function signature(array $pet, ?int $level = null): array
    {
        $level = min(self::MAX_SKILL, 1 + intdiv(($level ?? (int)$pet['level']) * (20 + (int)$pet['compre']), 250));
        return array_intersect_key(array_fill_keys(Data::$pet[(int)$pet['species']][self::SKILL], $level), Data::$petskill);
    }

    /** @return array<int,int> semua skill: khas, bakat, hasil belajar */
    private static function skills(array $pet): array
    {
        return self::signature($pet) + self::known($pet['innate']) + self::known($pet['learned']);
    }

    /** Tambahan tiap level setelah dipengaruhi pertumbuhan (30 = normal). @return int[] */
    private static function growth(array $pet, int $levels): array
    {
        $row = array_slice(Data::$pet[(int)$pet['species']], self::GROW, 5);
        return array_map(static fn($g) => intdiv($g * $levels * (50 + (int)$pet['grow']), 80), $row);
    }

    /** @return int[] str, con, agi, int, wis tanpa skill */
    private static function attributes(array $pet): array
    {
        return array_map(static fn($b, $g) => $b + $g, array_slice(Data::$pet[(int)$pet['species']], self::BASE, 5), self::growth($pet, (int)$pet['level'] - 1));
    }

    /** HP dan MP penuh termasuk skill pasif, dengan rumus MyPet.get. @return array{int,int} */
    private static function vitals(array $pet): array
    {
        $power = [];
        foreach (self::skills($pet) as $id => $level) {
            [, , , $effect, $base, $step, $attack] = Data::$petskill[$id];
            if ($attack === null) {
                $power[$effect] = ($power[$effect] ?? 0) + $base + $step * ($level - 1);
            }
        }
        $stat = [];
        foreach (self::attributes($pet) as $i => $value) {
            $value += $power[$i * 2 + 1] ?? 0;
            $stat[] = $value + intdiv($value * ($power[$i * 2 + 2] ?? 0), 100);
        }
        [$str, $con, , $int, $wis] = $stat;
        $up = (int)$pet['level'] - 1;
        $hp = intdiv($con * 65, 10) + $str * 3 + 100 + $up * 20 + ($power[11] ?? 0);
        $mp = $int * 5 + $wis * 2 + 40 + $up * 5 + ($power[13] ?? 0);
        return [$hp + intdiv($hp * ($power[12] ?? 0), 100), $mp + intdiv($mp * ($power[14] ?? 0), 100)];
    }

    private static function skillPoints(array $pet): int
    {
        $points = ((int)$pet['level'] - 1) * self::SP_PER_LEVEL;
        foreach (self::known($pet['learned']) as $have) {
            for ($l = 1; $l <= $have; $l++) {
                $points -= self::sp($l);
            }
        }
        return max(0, $points);
    }

    private static function sp(int $level): int
    {
        return 2 + $level;
    }

    private static function price(int $level): int
    {
        return 30 * $level * $level;
    }

    private static function writeSkill(Packet $p, int $id, int $level): Packet
    {
        return Skills::writeRow($p, $id, $level, Data::$petskill[$id], 2);     // 2 = dipakai otomatis tiap ronde
    }

    /** MyPet.fromBytesDetail; tanpa pet = satu byte -1. */
    public function writeDetail(Packet $p, ?array $pet): Packet
    {
        if (!$pet) {
            return $p->wByte(-1);
        }
        $row = Data::$pet[(int)$pet['species']];
        $level = (int)$pet['level'];
        $skills = self::skills($pet);
        [$hp, $mp] = self::vitals($pet);
        $p->wByte((int)$pet['id'] % 100)->wStr($pet['name'])->wByte($level)->wInt($row[self::STYLE])
            ->wInt($hp)->wInt($mp)->wInt((int)$pet['exp'])->wInt(Stats::expMax($level))->wInt(self::skillPoints($pet));
        foreach (self::attributes($pet) as $value) {
            $p->wShort($value);
        }
        $p->wByte((int)$pet['grow'])->wByte((int)$pet['compre'])->wByte(0)->wByte($level - 1)   // tumbuh, bakat, poin, level tumbuh
            ->wLong(self::AGE_MS)->wShort(95)->wByte($row[self::ATTACK])                        // umur, akurasi, jenis serangan
            ->wShort(8 + $level * 3 + $row[self::GRADE] * 4)->wShort(12 + $level * 4 + $row[self::GRADE] * 6)->wByte(0)
            ->wByte($row[self::TRAIT])->wByte($row[self::GRADE]);
        $off = json_decode($pet['off'], true) ?: [];
        $auto = array_values(array_filter(array_keys($skills), static fn($id) => Data::$petskill[$id][6] !== null && !in_array($id, $off, true)));
        $p->wByte(self::AUTO_SLOTS);
        for ($i = 0; $i < self::AUTO_SLOTS; $i++) {
            $p->wShort($auto[$i] ?? 0);
        }
        $p->wShort(0)->wShort(count($skills));
        foreach ($skills as $id => $have) {
            self::writeSkill($p, $id, $have);
        }
        return $p->wByte(0)->wInt(0)->wShort(0);                                // VIP, status bawaan, ikon kepala
    }

    /** Item.fromBytes untuk pet (kelas 3). */
    public static function writeItem(Packet $p, array $pet): void
    {
        $row = Data::$pet[(int)$pet['species']];
        $p->wShort(1)->wShort(0)->wByte(0)->wByte(0)->wShort(0)->wShort((int)$pet['slot'])->wByte(0)
            ->wByte(self::ITEM_TYPE)->wStr($pet['name'])->wByte($row[self::ICON])->wStr($row[self::NAME] . ', sifat ' . self::TRAITS[$row[self::TRAIT]] . '.')
            ->wByte($row[self::GRADE])->wByte(0)->wShort($row[self::STYLE])->wByte((int)$pet['level'])->wByte(0);
    }

    /** EXP pet aktif setelah menang, diawali penanda "punya pet". */
    public function reward(Packet $p, int $actor, int $gain, int $ownerLevel): void
    {
        $pet = $this->at($actor, self::ACTIVE);
        $p->wByte($pet ? 1 : 0);
        if ($pet) {
            $this->gain($p, $pet, $gain, $ownerLevel);
        }
    }

    /**
     * Tambah EXP, ditulis dengan format parsePetReward.
     * Level pet tidak bisa melewati level pemiliknya, sebab klien menolak memasang pet yang lebih tinggi.
     */
    private function gain(Packet $p, array $pet, int $gain, int $ownerLevel): void
    {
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
        $p->wInt($gain)->wByte($up);
        if ($up) {
            $p->wShort($up * self::SP_PER_LEVEL)->wByte($up);               // poin skill, level tumbuh
            $before = self::attributes($pet);
            foreach (self::attributes(['level' => $level] + $pet) as $i => $value) {
                $p->wShort($value - $before[$i]);
            }
            $better = array_diff_assoc(self::signature($pet, $level), self::signature($pet));
            $p->wInt($exp)->wInt(Stats::expMax($level))->wByte(0)->wByte(count($better));
            foreach ($better as $id => $have) {
                self::writeSkill($p, $id, $have);
            }
        }
    }

    /** Tiket EXP. @return bool false bila pet sudah setara level pemiliknya */
    public function feed(Packet $p, array $pet, int $exp, int $ownerLevel): bool
    {
        if ((int)$pet['level'] >= $ownerLevel && (int)$pet['exp'] >= Stats::expMax((int)$pet['level']) - 1) {
            return false;
        }
        $this->gain($p, $pet, $exp, $ownerLevel);
        self::writeItem($p, $this->at((int)$pet['actor_id'], (int)$pet['slot']));
        return true;
    }

    /** Batu Pemurni: undi ulang pertumbuhan dan bakat, pet kembali ke level 1 (sesuai peringatan di klien). */
    public function purify(Packet $p, array $pet): void
    {
        $this->db->run("UPDATE pets SET level=1, exp=0, learned='{}', grow=?, compre=? WHERE id=?", [random_int(10, 50), random_int(10, 50), $pet['id']]);
        $pet = $this->at((int)$pet['actor_id'], (int)$pet['slot']);
        self::writeItem($p, $pet);
        $this->writeDetail($p, $pet);
    }

    /** Batu Potensi: dua bakat acak. Bila sudah punya, bakat baru menunggu persetujuan pemain (12022). */
    public function awaken(Packet $p, array $pet): bool
    {
        $pool = array_keys(array_filter(Data::$petskill, static fn($s) => $s[7] === 1));
        if (count($pool) < 2) {
            return false;
        }
        shuffle($pool);
        $new = [];
        foreach (array_slice($pool, 0, 2) as $id) {
            $new[$id] = min(random_int(1, 5), random_int(1, 5));                // level tinggi lebih jarang
        }
        $old = self::known($pet['innate']);
        $this->db->run('UPDATE pets SET ' . (count($old) === 2 ? 'pending' : 'innate') . '=? WHERE id=?', [json_encode($new, JSON_FORCE_OBJECT), $pet['id']]);
        $old = count($old) === 2 ? array_keys($old) : [];                       // klien membandingkan dua lawan dua
        $p->wByte(count($old));
        foreach ($old as $id) {
            $p->wShort($id);
        }
        $p->wByte(2);
        foreach ($new as $id => $level) {
            self::writeSkill($p, $id, $level);
        }
        return true;
    }

    /** 12022: setuju mengganti bakat lama. */
    public function confirm(int $actor, int $number): bool
    {
        foreach ($this->all($actor) as $pet) {
            if ((int)$pet['id'] % 100 === $number && $pet['pending'] !== '{}') {
                $this->db->run("UPDATE pets SET innate=pending, pending='{}' WHERE id=?", [$pet['id']]);
                return true;
            }
        }
        return false;
    }

    /** 14004/14005: nyalakan atau matikan skill otomatis. */
    public function auto(int $actor, int $skill, bool $on): bool
    {
        $pet = $this->at($actor, self::ACTIVE);
        if (!$pet || !isset(self::skills($pet)[$skill])) {
            return false;
        }
        $off = array_diff(json_decode($pet['off'], true) ?: [], [$skill]);
        if (!$on) {
            $off[] = $skill;
        }
        $this->db->run('UPDATE pets SET off=? WHERE id=?', [json_encode(array_values($off)), $pet['id']]);
        return true;
    }

    private static function need(int $id, int $level): int
    {
        return Data::$petskill[$id][2] + 2 * ($level - 1);
    }

    private static function writeCost(Packet $p, int $id, int $level): Packet
    {
        return $p->wShort(self::sp($level))->wShort(0)->wShort(0)->wInt(self::price($level))->wByte(0)->wByte(self::need($id, $level));
    }

    /** 14001 untuk pelatih pet. */
    public function shop(int $actor): Packet
    {
        $out = (new Packet(14001))->wShort(self::SKILL_SHOP);
        $pet = $this->at($actor, self::ACTIVE);
        if (!$pet) {
            return $out->wByte(-1)->wStr('Pasang pet dulu sebelum menemui pelatih');
        }
        $have = self::known($pet['learned']);
        $list = array_keys(array_filter(Data::$petskill, static fn($s) => $s[7] === 0));
        $out->wByte(count($list))->wByte(40);
        foreach ($list as $id) {
            $level = min(self::MAX_SKILL, ($have[$id] ?? 0) + 1);
            self::writeCost(self::writeSkill($out, $id, $level), $id, $level)->wByte(self::MAX_SKILL);
        }
        return $out;
    }

    /** 14002 untuk pelatih pet. */
    public function learn(array $a, int $id, int $level): Packet
    {
        $fail = static fn(string $why) => (new Packet(14002))->wByte(-1)->wStr($why);
        $pet = $this->at((int)$a['id'], self::ACTIVE);
        if (!$pet) {
            return $fail('Pasang pet dulu');
        }
        $have = self::known($pet['learned']);
        if ((Data::$petskill[$id][7] ?? 1) !== 0 || $level !== ($have[$id] ?? 0) + 1 || $level > self::MAX_SKILL) {
            return $fail('Skill ini tidak bisa dipelajari');
        }
        if ((int)$pet['level'] < self::need($id, $level)) {
            return $fail('Butuh pet level ' . self::need($id, $level));
        }
        $points = self::skillPoints($pet) - self::sp($level);
        $money = (int)$a['money'] - self::price($level);
        if ($points < 0 || $money < 0) {
            return $fail($points < 0 ? 'Poin skill pet kurang' : 'Uang tidak cukup');
        }
        $have[$id] = $level;
        $this->db->run('UPDATE actors SET money=? WHERE id=?', [$money, $a['id']]);
        $this->db->run('UPDATE pets SET learned=? WHERE id=?', [json_encode($have, JSON_FORCE_OBJECT), $pet['id']]);
        $out = (new Packet(14002))->wByte(0)->wInt($id)->wInt($points)->wInt(0)->wInt(0)->wInt($money);
        $out->wByte($level < self::MAX_SKILL ? 1 : 0);
        if ($level < self::MAX_SKILL) {
            self::writeCost(self::writeSkill($out, $id, $level + 1), $id, $level + 1);
        }
        return $out->wByte(0);                                                  // tanpa bonus level
    }
}
