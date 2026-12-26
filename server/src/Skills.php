<?php
declare(strict_types=1);

/**
 * Guru skill (NPC tipe 7). Nama skill diambil dari kamus di APK; skill Chiến Sĩ dan Pháp Sư memakai ID aslinya.
 * ANGKA (daya, MP, biaya, syarat level) buatan sendiri karena data asli hanya ada di server resmi.
 */
final class Skills
{
    private const PASSIVE = 1, ACTIVE = 3;
    public const MAX_LEVEL = 10;             // teks APK: guru di kota mengajar sampai level 10
    private const SLOTS = 40;
    public const SP_PER_LEVEL = 20;          // terlihat di video: naik level = poin skill +20

    // efek (Define.POWER_*)
    private const STR = 1, CON = 3, AGI = 5, INT = 7, WIS = 9, HP_PCT = 12, MP_PCT = 14, DODGE_PCT = 25,
        CRIT_PCT = 27, ATK_SLASH_PCT = 28, ATK_PIERCE_PCT = 29, ATK_MAGIC_PCT = 30, HEAL = 49, DAMAGE = 81;
    // jenis serangan dan sasaran
    private const SLASH = 0, PIERCE = 2, MAGIC = 4, BLESS = 6;
    private const ONE = 10, COLUMN = 13, SQUARE = 17, ALLY = 20;

    // toko (= job) => id => [nama, keterangan, level syarat, efek, nilai awal, tambahan/level, [serangan, sasaran, MP, animasi]|null]
    public const SHOPS = [
        1 => [
            301 => ['Ngự Kiếm', 'Menambah daya serang tusuk.', 1, self::ATK_PIERCE_PCT, 4, 2, null],
            302 => ['Tử Điện Công', 'Menambah kelincahan.', 1, self::AGI, 2, 2, null],
            303 => ['Quỷ Ảnh', 'Menambah peluang menghindar.', 3, self::DODGE_PCT, 3, 2, null],
            304 => ['Tiêu Dao Kiếm', 'Tusukan cepat ke satu musuh.', 1, self::DAMAGE, 12, 9, [self::PIERCE, self::ONE, 8, 1338]],
            305 => ['Thiên Tường Long', 'Serangan pedang ke 3 musuh sejajar.', 4, self::DAMAGE, 10, 7, [self::PIERCE, self::COLUMN, 15, 1342]],
        ],
        2 => [
            401 => ['Dịch Cân Kinh', 'Menambah HP maksimum.', 1, self::HP_PCT, 4, 2, null],
            402 => ['Khí Triều Nguyên', 'Menambah MP maksimum.', 1, self::MP_PCT, 4, 2, null],
            403 => ['Đạo Tự Nhiên', 'Menambah persepsi.', 3, self::WIS, 2, 2, null],
            404 => ['Lôi Linh Chú', 'Mantra petir ke satu musuh.', 1, self::DAMAGE, 14, 10, [self::MAGIC, self::ONE, 10, 1308]],
            405 => ['Thủy Liệu Thuật', 'Memulihkan HP satu kawan.', 2, self::HEAL, 60, 35, [self::BLESS, self::ALLY, 14, 1332]],
        ],
        3 => [
            600 => ['Weapon Master', 'Menambah daya serang tebas.', 1, self::ATK_SLASH_PCT, 4, 2, null],
            615 => ['Sturdy Physique', 'Menambah HP maksimum.', 1, self::HP_PCT, 5, 2, null],
            616 => ['Physique Training', 'Menambah stamina.', 3, self::CON, 2, 2, null],
            632 => ['Heroic Strike', 'Tebasan kuat ke satu musuh.', 1, self::DAMAGE, 14, 10, [self::SLASH, self::ONE, 8, 1341]],
            628 => ['Whirlwind Slash', 'Tebasan berputar ke 3 musuh sejajar.', 4, self::DAMAGE, 11, 8, [self::SLASH, self::COLUMN, 15, 1329]],
        ],
        4 => [
            516 => ['Magic Talent', 'Menambah kecerdasan.', 1, self::INT, 2, 2, null],
            502 => ['Mana Boost', 'Menambah MP maksimum.', 1, self::MP_PCT, 5, 2, null],
            505 => ['Magic Training', 'Menambah daya serang sihir.', 3, self::ATK_MAGIC_PCT, 4, 2, null],
            531 => ['Magic Missile', 'Peluru sihir ke satu musuh.', 1, self::DAMAGE, 16, 11, [self::MAGIC, self::ONE, 10, 1382]],
            532 => ['Fire Wall', 'Api ke musuh dalam area kotak.', 4, self::DAMAGE, 10, 8, [self::MAGIC, self::SQUARE, 20, 1354]],
        ],
    ];

    public function __construct(private Database $db)
    {
    }

    /** Guru yang ada di desa tiap faksi: skill faksi lain tidak diajarkan di desa pemula. */
    public static function taught(int $shop, bool $east): bool
    {
        return $shop === Pets::SKILL_SHOP || $shop >= 1 && $shop <= 4 && ($shop <= 2) === $east;
    }

    private static function find(int $id): ?array
    {
        return Data::$skill[$id] ?? null;
    }

    /** @return array<int,int> id => level */
    private function learned(int $actor): array
    {
        // skill yang sudah dihapus dari panel tidak dihitung, jadi poinnya kembali
        return array_intersect_key(array_column($this->db->run('SELECT skill_id, level FROM skills WHERE actor_id=? ORDER BY skill_id',
            [$actor])->fetchAll(), 'level', 'skill_id'), Data::$skill);
    }

    private static function sp(int $level): int
    {
        return 4 + $level;
    }

    private static function price(int $level): int
    {
        return 40 * $level * $level;
    }

    /** Poin skill = 20 tiap naik level, dikurangi yang sudah dipakai. */
    public function points(int $actor, int $level): int
    {
        $points = ($level - 1) * self::SP_PER_LEVEL;
        foreach ($this->learned($actor) as $have) {
            for ($l = 1; $l <= $have; $l++) {
                $points -= self::sp($l);
            }
        }
        return max(0, $points);
    }

    /** Skill.fromBaseBytes */
    private static function write(Packet $p, int $id, int $level): Packet
    {
        return self::writeRow($p, $id, $level, self::find($id), self::ACTIVE);
    }

    /** Skill.fromBaseBytes dari satu baris data; $type dipakai bila skillnya bukan pasif. */
    public static function writeRow(Packet $p, int $id, int $level, array $row, int $type): Packet
    {
        [$name, $info, , $power, $base, $step, $active] = $row;
        $p->wShort($id)->wByte($level)->wStr($name)->wByte($active ? $type : self::PASSIVE)->wStr($info)
            ->wByte(0)                                            // semua senjata
            ->wByte($power)->wShort($base + $step * ($level - 1))
            ->wByte(0)->wShort(0)->wByte(0)->wShort(0);
        if ($active) {
            [$kind, $area, $mp, $anime] = $active;
            $melee = $kind === self::SLASH || $kind === self::PIERCE;
            $p->wByte($kind)->wByte($area)->wByte($active[4] ?? 0)->wByte(0)    // lama (ronde), pukulan tambahan
                ->wShort($mp + 2 * ($level - 1))->wShort(0)
                ->wByte($melee ? 0 : 1)->wShort($anime)->wShort(0) // gaya, efek di sasaran
                ->wByte($melee ? 1 : 0)                           // 1 = maju ke depan sasaran
                ->wByte(0)->wByte(0)->wByte(0);
        }
        return $p->wByte(0);                                      // bukan dari buku
    }

    /** Skill.fromShopBytes */
    private static function writeCost(Packet $p, int $id, int $level): Packet
    {
        return $p->wShort(self::sp($level))->wShort(0)->wShort(0)->wInt(self::price($level))
            ->wByte(0)->wByte(self::need($id, $level));
    }

    private static function need(int $id, int $level): int
    {
        return self::find($id)[2] + 2 * ($level - 1);
    }

    /** Blok 32: skill yang dimiliki. */
    public function writeLearned(Packet $p, int $actor): void
    {
        $have = $this->learned($actor);
        $p->wShort(count($have));
        foreach ($have as $id => $level) {
            self::write($p, (int)$id, (int)$level)->wByte(0);     // tanpa bonus level
        }
    }

    /** 14001 */
    public function shop(array $a, int $shop): Packet
    {
        $out = (new Packet(14001))->wShort($shop);
        if (!self::taught($shop, World::isEastern((int)$a['job']))) {
            return $out->wByte(-1)->wStr('Guru ini tidak mengajar faksimu');
        }
        $have = $this->learned((int)$a['id']);
        $list = array_keys(array_filter(Data::$skill, static fn($s) => $s[7] === $shop));
        $out->wByte(count($list))->wByte(self::SLOTS);
        foreach ($list as $id) {
            $level = min(self::MAX_LEVEL, ($have[$id] ?? 0) + 1);
            self::writeCost(self::write($out, $id, $level), $id, $level)->wByte(self::MAX_LEVEL);
        }
        return $out;
    }

    /** 14002 */
    public function learn(array $a, int $shop, int $id, int $level): Packet
    {
        $fail = static fn(string $why) => (new Packet(14002))->wByte(-1)->wStr($why);
        $actor = (int)$a['id'];
        $have = $this->learned($actor)[$id] ?? 0;
        if ((Data::$skill[$id][7] ?? 0) !== $shop || !self::taught($shop, World::isEastern((int)$a['job']))
            || $level !== $have + 1 || $level > self::MAX_LEVEL) {
            return $fail('Skill ini tidak bisa dipelajari');
        }
        if ((int)$a['level'] < self::need($id, $level)) {
            return $fail('Butuh karakter level ' . self::need($id, $level));
        }
        $points = $this->points($actor, (int)$a['level']) - self::sp($level);
        if ($points < 0) {
            return $fail('Poin skill kurang. Naik level memberi ' . self::SP_PER_LEVEL . ' poin');
        }
        $money = (int)$a['money'] - self::price($level);
        if ($money < 0) {
            return $fail('Uang tidak cukup');
        }
        $this->db->run('UPDATE actors SET money=? WHERE id=?', [$money, $actor]);
        $this->db->run('INSERT OR REPLACE INTO skills(actor_id, skill_id, level) VALUES(?,?,?)', [$actor, $id, $level]);
        $out = (new Packet(14002))->wByte(0)->wInt($id)->wInt($points)->wInt(0)->wInt(0)->wInt($money);
        if ($level < self::MAX_LEVEL) {
            $out->wByte(1);
            self::writeCost(self::write($out, $id, $level + 1), $id, $level + 1);
        } else {
            $out->wByte(0);
        }
        return $out->wByte(0);                                    // tanpa bonus level
    }
}
