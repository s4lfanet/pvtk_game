<?php
declare(strict_types=1);

/**
 * Rantai quest desa (semua faksi), Cổng Làng (Barat) dan Điện Đón Khách (Timur). Nama tokoh dan urutan diambil dari kamus teks di APK;
 * urutan persisnya perkiraan dan kalimat ditulis ulang. Hadiah 8, 9, 14-19 mendekati angka di teks APK; sisanya perkiraan.
 */
final class Quests
{
    // ID NPC di peta (lanjutan setelah monster)
    public const CHIEF = 6, HUNTER = 7, SEAMSTRESS = 8, YOUTH = 9, WELL = 10;
    public const CAPTAIN = 20, JENNY = 21, DONGHAI = 13;
    public const ZIYAN = 30, ELDER = 31, NGHIEM = 32, HANTUNG = 33;
    private const PEOPLE = [self::CHIEF, self::HUNTER, self::SEAMSTRESS, self::YOUTH, self::WELL, self::DONGHAI,
        self::CAPTAIN, self::JENNY, self::ZIYAN, self::ELDER, self::NGHIEM, self::HANTUNG];

    // quest => quest yang harus selesai lebih dulu (0 = tanpa syarat). 1-6 dan 13 desa (semua), 7-11 Barat, 14-19 Timur.
    private const PREV = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5, 13 => 6, 7 => 13, 8 => 7, 9 => 8, 10 => 9, 11 => 10,
        14 => 13, 15 => 14, 16 => 15, 17 => 16, 18 => 17, 19 => 18];

    // id => [judul, NPC pemberi, NPC tujuan, ringkasan, tawaran, ucapan selesai, exp, silver, [monster, nama, jumlah]|null]
    private const LIST = [
        // desa: urutan mengikuti video TWOL Cina (初入世界), dipakai kedua faksi
        1 => ['Tersadar', self::CHIEF, self::HUNTER, 'Temui Vân Thường.',
            '{1}, kamu sudah sadar! Coba lihat ke tempat Vân Thường, ada yang ingin dibicarakan.',
            'Kamu sudah bisa berjalan! Aku Vân Thường.', 0, 100, null],
        2 => ['Cari Đông Hải', self::HUNTER, self::DONGHAI, 'Temui Đông Hải.',
            'Pergilah mencari Đông Hải, dia menunggumu.',
            'Akhirnya kamu datang!', 0, 100, null],
        3 => ['Anjing Husky', self::DONGHAI, self::DONGHAI, 'Kalahkan 1 Anjing Husky.',
            'Anjing Husky itu mengacau lagi. Tolong usir dia.',
            'Bagus, desa tenang lagi.', 10, 100, [11, 'Anjing Husky', 1]],
        4 => ['Barang Hilang', self::DONGHAI, self::SEAMSTRESS, 'Temui Tiểu Duyệt.',
            'Tiểu Duyệt mencarimu. Temuilah dia.',
            'Đông Hải yang menyuruhmu ke sini, ya!', 0, 100, null],
        5 => ['Rebut Ikat Kepala', self::SEAMSTRESS, self::SEAMSTRESS, 'Kalahkan 1 Pencuri.',
            'Selagi kamu pingsan, ikat kepalamu dibawa kabur pencuri. Rebut kembali!',
            'Ikat kepalamu kembali. Sekarang milikmu lagi.', 0, 400, [12, 'Pencuri', 1]],
        6 => ['Air Sumur', self::SEAMSTRESS, self::WELL, 'Cari sumur desa.',
            'Kamu masih lemas. Cari sumur desa dan minumlah airnya.',
            'Setelah minum beberapa teguk, tenagamu terasa pulih.', 220, 0, null],
        13 => ['Menuju Portal', self::WELL, self::CHIEF, 'Lapor ke Trưởng Thôn, lalu pergi ke portal.',
            'Kamu sudah naik level dan mendapat poin skill. Pelajari skill pada guru di alun-alun, lalu pamitlah kepada Trưởng Thôn.',
            'Pergilah ke portal: temui Hiên Tỷ di barat daya desa.', 210, 0, null],
        7 => ['Menuju Cổng Làng', self::CHIEF, self::CAPTAIN, 'Cari Quân Ca di Cổng Làng.',
            'Cổng Làng sedang diserang. Temui Hiên Tỷ di barat daya, lalu cari Quân Ca.',
            'Untung kamu datang tepat waktu!', 100, 100, null],
        8 => ['Kabar untuk Trân Ni', self::CAPTAIN, self::JENNY, 'Temui Trân Ni di pos komando.',
            'Trân Ni sedang menyusun pasukan di pos komando sebelah selatan. Laporkan dirimu kepadanya.',
            'Kamu bantuan dari desa? Bagus!', 100, 100, null],
        9 => ['Iblis Mengamuk', self::JENNY, self::JENNY, 'Kalahkan 5 Tiểu Ác Ma.',
            'Iblis kecil di Cổng Làng mengamuk. Kalahkan 5 Tiểu Ác Ma lalu lapor padaku.',
            'Gerakanmu hebat. Kita teruskan!', 400, 400, [4, 'Tiểu Ác Ma', 5]],
        10 => ['Prajurit Tà Linh', self::JENNY, self::JENNY, 'Kalahkan 4 Lính Tà Linh.',
            'Pengikut Tà Linh sudah menembus barisan kita. Kalahkan 4 Lính Tà Linh.',
            'Barisan mereka mulai goyah.', 1000, 600, [5, 'Lính Tà Linh', 4]],
        11 => ['Mayat Berjalan', self::JENNY, self::CAPTAIN, 'Kalahkan 3 Xác Thối, lapor ke Quân Ca.',
            'Masih ada Xác Thối di ujung selatan. Habisi 3 ekor, lalu kabari Quân Ca.',
            'Cổng Làng sudah aman. Terima kasih, pahlawan!', 2100, 700, [6, 'Xác Thối', 3]],
        // faksi Timur
        14 => ['Undangan Thục Sơn', self::CHIEF, self::ZIYAN, 'Cari Tử Yên di Điện Đón Khách.',
            'Thục Sơn mengundang para pendekar. Temui Hiên Tỷ di barat daya, lalu cari Tử Yên.',
            'Kamu tamu yang dinanti. Ikutlah denganku.', 100, 100, null],
        15 => ['Panah Mendadak', self::ZIYAN, self::ZIYAN, 'Kalahkan 4 Xạ Thủ Tập Kích.',
            'Awas! Ada pemanah menyerang kita. Kalahkan 4 Xạ Thủ Tập Kích di jalan selatan.',
            'Ilmumu tinggi juga. Ini pasti bukan serangan biasa.', 300, 400, [7, 'Xạ Thủ Tập Kích', 4]],
        16 => ['Lapor Tetua', self::ZIYAN, self::ELDER, 'Laporkan ke Trưởng Lão.',
            'Orang-orang ini sepertinya pengikut Ma Giáo. Segera laporkan kepada Trưởng Lão.',
            'Ma Giáo berani menyerang Thục Sơn!', 100, 100, null],
        17 => ['Bantu Nghiêm Phong', self::ELDER, self::NGHIEM, 'Kalahkan 5 Ma Ác Tăng, temui Nghiêm Phong.',
            'Nghiêm Phong terkepung di sisi barat. Kalahkan 5 Ma Ác Tăng lalu temui dia.',
            'Terima kasih sudah datang menolong!', 350, 350, [8, 'Ma Ác Tăng', 5]],
        18 => ['Bantu Hàn Tùng', self::NGHIEM, self::HANTUNG, 'Kalahkan 4 Giáo Yêu Bao Vây, temui Hàn Tùng.',
            'Hàn Tùng, murid baru kami, dikepung di sisi timur. Kalahkan 4 Giáo Yêu Bao Vây.',
            'Aku selamat berkat kamu.', 1000, 1000, [9, 'Giáo Yêu Bao Vây', 4]],
        19 => ['Hợi Khởi', self::HANTUNG, self::ZIYAN, 'Kalahkan Hợi Khởi, lapor ke Tử Yên.',
            'Penyerang ini dipimpin Hợi Khởi di ujung selatan. Kalahkan dia, lalu kabari Tử Yên.',
            'Luar biasa. Balai ini aman kembali.', 1250, 1250, [10, 'Hợi Khởi', 1]],
    ];

    // tanda di atas kepala NPC
    private const SIGN_SUBMIT = 1, SIGN_DOING = 2, SIGN_AVAILABLE = 3;
    // setting misi klien: panah penunjuk jalan, dan petunjuk menu (quest pertama)
    private const SHOW_GUIDE = 256, GUIDE_MISSION = 8192;

    public function __construct(private Database $db)
    {
    }

    /** 7-11 khusus Barat, 14-19 khusus Timur, sisanya (desa) untuk semua. */
    private static function allowed(int $id, bool $east): bool
    {
        return $id >= 14 ? $east : ($id < 7 || $id > 11 || !$east);
    }

    private function isEast(int $actor): bool
    {
        return World::isEastern((int)$this->db->run('SELECT job FROM actors WHERE id=?', [$actor])->fetchColumn());
    }

    /** @return array<int,array{done:int,kills:int}> quest faksi lain (data lama) diabaikan */
    private function state(int $actor): array
    {
        $out = [];
        $east = $this->isEast($actor);
        foreach ($this->db->run('SELECT quest_id, done, kills FROM quests WHERE actor_id=?', [$actor])->fetchAll() as $r) {
            if (!self::allowed((int)$r['quest_id'], $east)) {
                continue;
            }
            $out[(int)$r['quest_id']] = ['done' => (int)$r['done'], 'kills' => (int)$r['kills']];
        }
        return $out;
    }

    private static function ready(array $state, int $id): bool
    {
        $prev = self::PREV[$id];
        return $prev === 0 || !empty($state[$prev]['done']);
    }

    /** @return array<int,int> ID NPC => tanda (0 = tanpa tanda) */
    public function signs(int $actor): array
    {
        $state = $this->state($actor);
        $east = $this->isEast($actor);
        $signs = array_fill_keys(self::PEOPLE, 0);
        $rank = [0 => 0, self::SIGN_DOING => 1, self::SIGN_AVAILABLE => 2, self::SIGN_SUBMIT => 3];
        $mark = static function (int $npc, int $sign) use (&$signs, $rank): void {
            if ($rank[$sign] > $rank[$signs[$npc]]) {
                $signs[$npc] = $sign;
            }
        };
        foreach (self::LIST as $id => $q) {
            $s = $state[$id] ?? null;
            if ($s === null) {
                if (self::allowed($id, $east) && self::ready($state, $id)) {
                    $mark($q[1], self::SIGN_AVAILABLE);
                }
            } elseif (!$s['done']) {
                $mark($q[2], $q[8] && $s['kills'] < $q[8][2] ? self::SIGN_DOING : self::SIGN_SUBMIT);
            }
        }
        return $signs;
    }

    /** Karakter baru: tutorial klien aktif sampai quest pertama diambil. */
    public function isNewbie(int $actor): bool
    {
        $s = $this->state($actor);
        return !isset($s[1]);
    }

    public function writeSigns(Packet $p, int $actor): Packet
    {
        $signs = $this->signs($actor);
        $p->wByte(count($signs));
        foreach ($signs as $npc => $sign) {
            $p->wByte($npc)->wByte($sign);
        }
        return $p;
    }

    private static function utf(string $s): string
    {
        return pack('n', strlen($s)) . $s;
    }

    private static function condition(int $type, string $data): string
    {
        return pack('C3', $type, 0, strlen($data)) . $data;
    }

    /** Format Mission.fromBytes. */
    private static function blob(int $id, int $kills): string
    {
        [$name, , $target, $summary, $offer, $done, $exp, $silver, $kill] = self::LIST[$id];
        [$map, $gx, $gy] = Monsters::position($target);
        $b = pack('n', $id) . self::utf($name) . pack('C', 1) . self::utf($summary) . self::utf($offer)
            . pack('n2C', self::SHOW_GUIDE | (self::PREV[$id] === 0 ? self::GUIDE_MISSION : 0), $map, $target) . pack('nC2', $map, $gx, $gy)
            . self::utf($offer) . self::utf($summary) . self::utf($done)
            . pack('Nn2', $exp, 0, $silver) . pack('C2', 0, 0);   // tanpa hadiah barang
        $prev = self::PREV[$id];
        if ($prev) {                                               // syarat terima: quest sebelumnya selesai
            $b .= pack('C', 1) . self::condition(9, pack('n', $prev) . self::utf(self::LIST[$prev][0]));
        } else {
            $b .= pack('C', 0);
        }
        if ($kill === null) {
            return $b . pack('C', 0);
        }
        [$monster, $label, $need] = $kill;
        return $b . pack('C', 1) . self::condition(2, pack('n', $monster) . self::utf($label) . pack('C2', $need, min($kills, $need)));
    }

    /** Blok 4 (bit quest selesai) dan blok 8 (quest yang sedang diambil). */
    public function writeState(Packet $p, int $actor): void
    {
        $bits = [0, 0, 0];
        $active = [];
        foreach ($this->state($actor) as $id => $s) {
            if ($s['done']) {
                $bits[$id >> 3] |= 1 << ($id & 7);
            } elseif (isset(self::LIST[$id])) {
                $active[$id] = $s['kills'];
            }
        }
        World::bytes($p, pack('C*', ...$bits));
        $p->wByte(count($active));
        foreach ($active as $id => $kills) {
            World::bytes($p, self::blob($id, $kills));
        }
    }

    /** Balasan 14501: semua quest milik NPC ini; syarat diperiksa klien. */
    public function offers(int $actor, int $npc): Packet
    {
        $east = $this->isEast($actor);
        $ids = array_values(array_filter(array_keys(self::LIST),
            static fn($id) => self::LIST[$id][1] === $npc && self::allowed($id, $east)));
        $out = (new Packet(14501))->wByte(count($ids));
        foreach ($ids as $id) {
            World::bytes($out, self::blob($id, 0));
        }
        return $out->wByte(0)->wByte(0);   // grup monster, monster
    }

    public function accept(int $actor, int $npc, int $id): Packet
    {
        $state = $this->state($actor);
        if (!isset(self::LIST[$id]) || self::LIST[$id][1] !== $npc || isset($state[$id])
            || !self::allowed($id, $this->isEast($actor)) || !self::ready($state, $id)) {
            return (new Packet(14502))->wByte(1)->wStr('Quest belum bisa diambil');
        }
        $this->db->run('INSERT INTO quests(actor_id, quest_id) VALUES(?,?)', [$actor, $id]);
        return $this->writeSigns((new Packet(14502))->wByte(0), $actor)->wByte(0);
    }

    public function abandon(int $actor, int $id): Packet
    {
        $this->db->run('DELETE FROM quests WHERE actor_id=? AND quest_id=? AND done=0', [$actor, $id]);
        return $this->writeSigns((new Packet(14504))->wByte(0), $actor);
    }

    public function submit(int $actor, int $npc, int $id): Packet
    {
        $s = $this->state($actor)[$id] ?? null;
        $q = self::LIST[$id] ?? null;
        if (!$q || !$s || $s['done'] || $q[2] !== $npc || ($q[8] && $s['kills'] < $q[8][2])) {
            return (new Packet(14503))->wByte(1)->wStr('Quest belum selesai');
        }
        [, , , , , , $gain, $silver] = $q;
        $a = $this->db->run('SELECT level, exp FROM actors WHERE id=?', [$actor])->fetch();
        $level = (int)$a['level'];
        $exp = (int)$a['exp'] + $gain;
        $up = 0;
        while ($level < 60 && $exp >= Stats::expMax($level)) {
            $exp -= Stats::expMax($level);
            $level++;
            $up++;
        }
        $this->db->run('UPDATE actors SET level=?, exp=?, money=money+? WHERE id=?', [$level, $exp, $silver, $actor]);
        $this->db->run('UPDATE quests SET done=1 WHERE actor_id=? AND quest_id=?', [$actor, $id]);

        $out = $this->writeSigns((new Packet(14503))->wByte(0), $actor);
        $out->wByte(1)->wShort(0)->wInt(0)->wInt(0)             // tandai selesai, biaya
            ->wInt(0)->wInt($silver)->wInt($gain)->wByte($up);
        if ($up) {
            $out->wInt($exp)->wInt(Stats::expMax($level))->wShort($up * Skills::SP_PER_LEVEL)->wByte(0);
        }
        return $out->wInt(0)->wByte(0)                          // magic exp, magic level
            ->wByte(0)->wByte(0)->wByte(0)                      // pet, barang hilang, barang baru
            ->wByte(0)->wByte(0);                               // kota, hadiah khusus
    }

    /**
     * Balasan auto-track (10518): langkah lewat portal (bila beda peta) lalu titik akhir.
     * $mode 1 = ke NPC tertentu, 2 = ke tujuan quest.
     */
    public function route(int $actor, int $from, int $mode, int $arg, int $npc = 0): Packet
    {
        $goal = null;
        if ($mode === 2 && isset(self::LIST[$arg])) {
            $s = $this->state($actor)[$arg] ?? null;
            $q = self::LIST[$arg];
            $npc = $s === null ? $q[1] : $q[2];
            if ($s && !$s['done'] && $q[8] && $s['kills'] < $q[8][2]) {   // masih berburu
                foreach (array_keys(World::NAMES) as $map) {
                    $at = Monsters::spawnOf($map, $q[8][0]);
                    if ($at) {
                        $goal = [$map, ...$at];
                        break;
                    }
                }
            }
        }
        if (!$goal && in_array($npc, self::PEOPLE, true)) {
            $goal = Monsters::position($npc);
        }
        $hop = $goal && $goal[0] !== $from ? Monsters::portal($from, $goal[0]) : null;
        if (!$goal || ($goal[0] !== $from && !$hop)) {
            return (new Packet(10518))->wByte(-1)->wStr('Tujuan tidak ditemukan');
        }
        $out = (new Packet(10518))->wByte(0)->wByte($hop ? 1 : 0);
        if ($hop) {
            [$gx, $gy, $map, $x, $y] = $hop;
            $out->wByte($gx)->wByte($gy)->wShort($map)->wByte($x)->wByte($y);
        }
        return $out->wByte($goal[1])->wByte($goal[2]);
    }

    /** Catat monster yang dikalahkan untuk quest berburu. */
    public function killed(int $actor, int $monster, int $count): void
    {
        foreach (self::LIST as $id => $q) {
            if ($q[8] && $q[8][0] === $monster) {
                $this->db->run('UPDATE quests SET kills=kills+? WHERE actor_id=? AND quest_id=? AND done=0', [$count, $actor, $id]);
            }
        }
    }
}
