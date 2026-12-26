<?php
declare(strict_types=1);

/**
 * Rantai quest desa (semua faksi), Cổng Làng (Barat) dan Điện Đón Khách (Timur). Nama tokoh dan urutan diambil dari kamus teks di APK;
 * urutan persisnya perkiraan dan kalimat ditulis ulang. Hadiah 8-10, 14-19 dan jumlah buruan serta hadiah 21-33 dari teks APK
 * (hadiah perlengkapan belum ada); perjalanan antar peta (20) perkiraan.
 */
final class Quests
{
    // ID NPC di peta (lanjutan setelah monster)
    public const CHIEF = 6, HUNTER = 7, SEAMSTRESS = 8, YOUTH = 9, WELL = 10;
    public const CAPTAIN = 20, JENNY = 21, DONGHAI = 13;
    public const ZIYAN = 30, ELDER = 31, NGHIEM = 32, HANTUNG = 33;
    public const LEIEN = 40, SHUIYA = 41, RENYING = 50, WENYAN = 51;
    public const WEST = [7, 8, 9, 10, 11, 20, 21, 22, 23, 24, 25];
    public const EAST = [14, 15, 16, 17, 18, 19, 26, 27, 28, 29, 30, 31, 32, 33, 34];

    // quest => quest yang harus selesai lebih dulu (0 = tanpa syarat). Faksi: lihat WEST dan EAST, sisanya desa (semua).
    public const PREV = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5, 13 => 6, 7 => 13, 8 => 7, 9 => 8, 10 => 9, 11 => 10,
        14 => 13, 15 => 14, 16 => 15, 17 => 16, 18 => 17, 19 => 18,
        20 => 11, 21 => 20, 22 => 21, 23 => 22, 24 => 23, 25 => 24,
        26 => 19, 27 => 26, 28 => 27, 29 => 28, 30 => 29, 31 => 30, 32 => 31, 33 => 32, 34 => 33];

    // hadiah perlengkapan; pemain hanya menerima yang cocok untuk kelasnya. Quest 9, 10, 19, 22 dan 34 dari teks APK (sebagian disesuaikan per kelas).
    public const GEAR = [5 => [Gear::HEADBAND], 9 => [2225, 45004], 10 => [2201, 45001], 15 => [2125, 2126], 17 => [2101, 10302],
        19 => [20303, 20003], 22 => [20404, 45002], 25 => [2202, 45005], 27 => [2109, 10802], 31 => [2103, 10304], 34 => [Gear::WHITE_WOLF]];

    // id => [judul, NPC pemberi, NPC tujuan, ringkasan, tawaran, ucapan selesai, exp, silver, buruan, ID barang hadiah?]
    // buruan: null, [monster, nama, jumlah], atau daftar (maksimum 3)
    public const LIST = [
        // desa: urutan mengikuti video TWOL Cina (初入世界), dipakai kedua faksi
        1 => ['Tersadar', self::CHIEF, self::HUNTER, 'Temui Yunshang.',
            '{1}, kamu sudah sadar! Coba lihat ke tempat Yunshang, ada yang ingin dibicarakan.',
            'Kamu sudah bisa berjalan! Aku Yunshang.', 0, 100, null],
        2 => ['Cari Donghai', self::HUNTER, self::DONGHAI, 'Temui Donghai.',
            'Pergilah mencari Donghai, dia menunggumu.',
            'Akhirnya kamu datang!', 0, 100, null],
        3 => ['Anjing Husky', self::DONGHAI, self::DONGHAI, 'Kalahkan 1 Anjing Husky.',
            'Anjing Husky itu mengacau lagi. Tolong usir dia.',
            'Bagus, desa tenang lagi.', 10, 100, [11, 'Anjing Husky', 1]],
        4 => ['Barang Hilang', self::DONGHAI, self::SEAMSTRESS, 'Temui Xiaoyue.',
            'Xiaoyue mencarimu. Temuilah dia.',
            'Donghai yang menyuruhmu ke sini, ya!', 0, 100, null],
        5 => ['Rebut Ikat Kepala', self::SEAMSTRESS, self::SEAMSTRESS, 'Kalahkan 1 Pencuri.',
            'Selagi kamu pingsan, ikat kepalamu dibawa kabur pencuri. Rebut kembali!',
            'Ikat kepalamu kembali. Sekarang milikmu lagi.', 0, 400, [12, 'Pencuri', 1]],
        6 => ['Air Sumur', self::SEAMSTRESS, self::WELL, 'Cari sumur desa.',
            'Kamu masih lemas. Cari sumur desa dan minumlah airnya.',
            'Setelah minum beberapa teguk, tenagamu terasa pulih.', 220, 0, null],
        13 => ['Menuju Portal', self::WELL, self::CHIEF, 'Lapor ke Cunzhang, lalu pergi ke portal.',
            'Kamu sudah naik level dan mendapat poin skill. Pelajari skill pada guru di alun-alun, lalu pamitlah kepada Cunzhang.',
            'Pergilah ke portal: temui Xuan Jie di barat daya desa.', 210, 0, null],
        7 => ['Menuju Cunkou', self::CHIEF, self::CAPTAIN, 'Cari Jun Ge di Cunkou.',
            'Cunkou sedang diserang. Temui Xuan Jie di barat daya, lalu cari Jun Ge.',
            'Untung kamu datang tepat waktu!', 100, 100, null],
        8 => ['Kabar untuk Zhenni', self::CAPTAIN, self::JENNY, 'Temui Zhenni di pos komando.',
            'Zhenni sedang menyusun pasukan di pos komando sebelah selatan. Laporkan dirimu kepadanya.',
            'Kamu bantuan dari desa? Bagus!', 100, 100, null],
        9 => ['Iblis Mengamuk', self::JENNY, self::JENNY, 'Kalahkan 5 Xiao Emo.',
            'Iblis kecil di Cunkou mengamuk. Kalahkan 5 Xiao Emo lalu lapor padaku.',
            'Gerakanmu hebat. Kita teruskan!', 400, 400, [4, 'Xiao Emo', 5]],
        10 => ['Prajurit Xieling', self::JENNY, self::JENNY, 'Kalahkan 4 Xieling Bing.',
            'Pengikut Xieling sudah menembus barisan kita. Kalahkan 4 Xieling Bing. Tenang, aku ikut bertarung bersamamu!',
            'Barisan mereka mulai goyah.', 300, 400, [5, 'Xieling Bing', 4]],
        11 => ['Mayat Berjalan', self::JENNY, self::CAPTAIN, 'Kalahkan 3 Fushi, lapor ke Jun Ge.',
            'Masih ada Fushi di ujung selatan. Habisi 3 ekor, lalu kabari Jun Ge.',
            'Cunkou sudah aman. Terima kasih, pahlawan!', 2100, 700, [6, 'Fushi', 3]],
        // faksi Timur
        14 => ['Undangan Shushan', self::CHIEF, self::ZIYAN, 'Cari Ziyan di Yingke Dian.',
            'Shushan mengundang para pendekar. Temui Xuan Jie di barat daya, lalu cari Ziyan.',
            'Kamu tamu yang dinanti. Ikutlah denganku.', 100, 100, null],
        15 => ['Panah Mendadak', self::ZIYAN, self::ZIYAN, 'Kalahkan 4 Pemanah.',
            'Awas! Ada pemanah menyerang kita. Kalahkan 4 Pemanah di jalan selatan.',
            'Ilmumu tinggi juga. Ini pasti bukan serangan biasa.', 300, 400, [7, 'Pemanah', 4]],
        16 => ['Lapor Tetua', self::ZIYAN, self::ELDER, 'Laporkan ke Zhanglao.',
            'Orang-orang ini sepertinya pengikut Mojiao. Segera laporkan kepada Zhanglao.',
            'Mojiao berani menyerang Shushan!', 100, 100, null],
        17 => ['Bantu Yanfeng', self::ELDER, self::NGHIEM, 'Kalahkan 5 Prajurit Tombak, temui Yanfeng.',
            'Yanfeng terkepung di sisi barat. Kalahkan 5 Prajurit Tombak lalu temui dia.',
            'Terima kasih sudah datang menolong!', 350, 350, [8, 'Prajurit Tombak', 5]],
        18 => ['Bantu Hansong', self::NGHIEM, self::HANTUNG, 'Kalahkan 4 Pengepung, temui Hansong.',
            'Hansong, murid baru kami, dikepung di sisi timur. Kalahkan 4 Pengepung.',
            'Aku selamat berkat kamu.', 1000, 1000, [9, 'Pengepung', 4]],
        19 => ['Haiqi', self::HANTUNG, self::ZIYAN, 'Kalahkan Haiqi, lapor ke Ziyan.',
            'Penyerang ini dipimpin Haiqi di ujung selatan. Kalahkan dia, lalu kabari Ziyan.',
            'Luar biasa. Balai ini aman kembali.', 1250, 1250, [10, 'Haiqi', 1]],
        // Barat, Fengshu Lin
        20 => ['Hutan yang Tercemar', self::CAPTAIN, self::SHUIYA, 'Cari Shuiya di Fengshu Lin.',
            'Penjaga hutan Shuiya meminta bantuan. Lewati Penjaga Hutan di selatan Cunkou untuk ke Fengshu Lin.',
            'Kamu datang! Hutan ini makin aneh.', 100, 100, null],
        21 => ['Satwa Busuk', self::SHUIYA, self::SHUIYA, 'Kalahkan 3 Macan Busuk dan 3 Serigala Busuk.',
            'Dukun kebusukan mengubah semua satwa di sini. Kurangi jumlah macan dan serigala yang sudah tercemar.',
            'Aku menemukan telur elang yang masih sehat. Rawatlah dia!', 1000, 200,
            [[30, 'Macan Busuk', 3], [31, 'Serigala Busuk', 3]], Items::FALCON_EGG],
        22 => ['Xieling Tufu', self::SHUIYA, self::LEIEN, 'Kalahkan Xieling Tufu, lapor ke Leien Zhanglao.',
            'Xieling Tufu berkeliaran di selatan hutan. Hati-hati! Kalahkan dia, lalu kabari Leien Zhanglao di dekat situ.',
            'Si jagal akhirnya tumbang.', 1000, 1000, [32, 'Xieling Tufu', 1]],
        23 => ['Sasaran di Udara', self::LEIEN, self::SHUIYA, 'Bantu Shuiya: kalahkan 15 Xiao Emo.',
            'Kawanan Xiao Emo mengira mereka aman di udara. Shuiya memanah yang terbang, kamu habisi sisanya.',
            'Bagiku mereka cuma sasaran latihan.', 4000, 2000, [4, 'Xiao Emo', 15]],
        24 => ['Panggilan Zhenni', self::SHUIYA, self::JENNY, 'Temui Zhenni di Cunkou.',
            'Cunkou tidak boleh jatuh ke tangan pengikut Xieling. Zhenni sedang mengumpulkan pasukan, temuilah dia!',
            'Aku memang menunggumu.', 100, 100, null],
        25 => ['Taktik Zhenni', self::JENNY, self::JENNY, 'Kalahkan 8 Xieling Shizhe, 8 Xieling Cike, 2 Xie\'e Xieling.',
            'Ingat pertama kali kita bertarung bersama? Itulah taktik Zhenni! Sapu bersih mereka dari Fengshu Lin!',
            'Dengan teman seperjuangan, apa yang perlu ditakuti?', 2300, 2300,
            [[33, 'Xieling Shizhe', 8], [34, 'Xieling Cike', 8], [35, 'Xie\'e Xieling', 2]]],
        // Timur, Shenjian Guangchang
        26 => ['Shenjian Guangchang', self::ZIYAN, self::RENYING, 'Cari Yan Renying di Shenjian Guangchang.',
            'Balai sudah bersih, tetapi suara pedang masih terdengar dari lapangan. Ikut aku ke Shenjian Guangchang lewat jalan selatan!',
            'Bala bantuan! Kalian tepat waktu.', 200, 200, null],
        27 => ['Bantu Yan Renying', self::RENYING, self::RENYING, 'Kalahkan 10 Mo Qiangbing.',
            'Pasukan tombak Mojiao mengurung kami. Kalahkan 10 Mo Qiangbing.',
            'Napasku lega sekarang.', 500, 500, [40, 'Mo Qiangbing', 10]],
        28 => ['Bantu Li Wenyan', self::RENYING, self::WENYAN, 'Kalahkan 10 Mo Daobing, temui Li Wenyan.',
            'Li Wenyan diserang Mo Daobing. Tolong bantu dia!',
            'Aku sangat berterima kasih. Terimalah telur elang ini.', 500, 500, [41, 'Mo Daobing', 10], Items::FALCON_EGG],
        29 => ['Sisi Timur Jembatan', self::WENYAN, self::WENYAN, 'Kalahkan 10 Mo Gongshou dan 10 Mo Daoshi.',
            'Bersihkan sisi timur jembatan batu dari pemanah dan penyihir Mojiao.',
            'Jembatan mulai terbuka.', 1000, 1000, [[42, 'Mo Gongshou', 10], [43, 'Mo Daoshi', 10]]],
        30 => ['Penghadang Jembatan', self::WENYAN, self::WENYAN, 'Kalahkan Mo Tufu di jembatan batu.',
            'Seorang jagal Mojiao menghadang jembatan batu. Singkirkan dia!',
            'Jalan ke lapangan sudah terbuka.', 800, 800, [44, 'Mo Tufu', 1]],
        31 => ['Pertempuran Lapangan', self::WENYAN, self::RENYING, 'Kalahkan 10 Hongyi Daoke, 10 Baiyi Daoke, dan Zhi Tianxiao.',
            'Pendekar golok merah dan putih menguasai lapangan di seberang jembatan, dipimpin Zhi Tianxiao. Rebut kembali!',
            'Lapangan ini milik Shushan lagi.', 2000, 2000,
            [[45, 'Hongyi Daoke', 10], [46, 'Baiyi Daoke', 10], [47, 'Zhi Tianxiao', 1]]],
        32 => ['Formasi Petir Langit', self::RENYING, self::RENYING, 'Kalahkan 15 Yao Daoshou.',
            'Kami menyiapkan formasi petir. Tahan para Yao Daoshou di selatan lapangan sampai formasi siap.',
            'Formasinya sudah menyala!', 2000, 2000, [48, 'Yao Daoshou', 15]],
        33 => ['Tiga Jenderal Mojiao', self::RENYING, self::RENYING, 'Kalahkan 3 Mo Jiang.',
            'Tiga jenderal Mojiao maju bersama. Hadapi mereka satu per satu!',
            'Kemenangan ini akan dikenang Shushan.', 1500, 1500, [49, 'Mo Jiang', 3]],
        34 => ['Macan Tutul Shushan', self::RENYING, self::RENYING, 'Kalahkan 20 Macan Tutul.',
            'Aneh, kenapa macan tutul tidak lagi mengenali murid Shushan? Sepertinya kita harus melawan mereka.',
            'Serigala putih ini sekarang temanmu. Tunggangilah!', 1500, 1000, [50, 'Macan Tutul', 20]],
    ];

    // tanda di atas kepala NPC
    private const SIGN_SUBMIT = 1, SIGN_DOING = 2, SIGN_AVAILABLE = 3;
    // setting misi klien: panah penunjuk jalan, dan petunjuk menu (quest pertama)
    private const SHOW_GUIDE = 256, GUIDE_MISSION = 8192;

    public function __construct(private Database $db, private Items $items)
    {
    }

    private static function allowed(int $id, bool $east): bool
    {
        return isset(Data::$quest[$id]) && Data::$quest[$id][11] !== ($east ? 1 : 2);
    }

    /** @return int[] NPC yang bisa memberi atau menerima quest */
    public static function people(): array
    {
        return array_keys(array_filter(Data::$npc, static fn($n) => $n[4] === 0));
    }

    /** @return list<array{int,string,int}> buruan quest */
    private static function hunts(int $id): array
    {
        return Data::$quest[$id][8];
    }

    /** @return int[] ID semua barang hadiah quest untuk kelas ini */
    private static function gifts(int $id, int $job): array
    {
        $q = Data::$quest[$id];
        return array_values(array_filter([$q[9], ...$q[12]],
            static fn($i) => $i && (!isset(Data::$equip[$i]) || Gear::fits(Data::$equip[$i], $job))));
    }

    private function level(int $actor): int
    {
        return (int)$this->db->run('SELECT level FROM actors WHERE id=?', [$actor])->fetchColumn();
    }

    private function job(int $actor): int
    {
        return (int)$this->db->run('SELECT job FROM actors WHERE id=?', [$actor])->fetchColumn();
    }

    private static function hunted(int $id, array $kills): bool
    {
        foreach (self::hunts($id) as $i => [, , $need]) {
            if ($kills[$i] < $need) {
                return false;
            }
        }
        return true;
    }

    private function isEast(int $actor): bool
    {
        return World::isEastern((int)$this->db->run('SELECT job FROM actors WHERE id=?', [$actor])->fetchColumn());
    }

    /** @return array<int,array{done:int,kills:int[]}> quest faksi lain (data lama) diabaikan */
    private function state(int $actor): array
    {
        $out = [];
        $east = $this->isEast($actor);
        foreach ($this->db->run('SELECT * FROM quests WHERE actor_id=?', [$actor])->fetchAll() as $r) {
            if (!self::allowed((int)$r['quest_id'], $east)) {
                continue;
            }
            $out[(int)$r['quest_id']] = ['done' => (int)$r['done'], 'kills' => [(int)$r['kills'], (int)$r['kills2'], (int)$r['kills3']]];
        }
        return $out;
    }

    private static function ready(array $state, int $id): bool
    {
        $prev = Data::$quest[$id][10];
        return $prev === 0 || !empty($state[$prev]['done']);
    }

    /** @return array<int,int> ID NPC => tanda (0 = tanpa tanda) */
    public function signs(int $actor): array
    {
        $state = $this->state($actor);
        $east = $this->isEast($actor);
        $signs = array_fill_keys(self::people(), 0);
        $level = $this->level($actor);
        $rank = [0 => 0, self::SIGN_DOING => 1, self::SIGN_AVAILABLE => 2, self::SIGN_SUBMIT => 3];
        $mark = static function (int $npc, int $sign) use (&$signs, $rank): void {
            if ($rank[$sign] > $rank[$signs[$npc]]) {
                $signs[$npc] = $sign;
            }
        };
        foreach (Data::$quest as $id => $q) {
            $s = $state[$id] ?? null;
            if ($s === null) {
                if ($level >= $q[13] && self::allowed($id, $east) && self::ready($state, $id)) {
                    $mark($q[1], self::SIGN_AVAILABLE);
                }
            } elseif (!$s['done']) {
                $mark($q[2], self::hunted($id, $s['kills']) ? self::SIGN_SUBMIT : self::SIGN_DOING);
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
    private static function blob(int $id, int $job, int $level, array $kills = [0, 0, 0]): string
    {
        [$name, , $target, $summary, $offer, $done, $exp, $silver] = Data::$quest[$id];
        [$map, $gx, $gy] = Monsters::position($target);
        $b = pack('n', $id) . self::utf($name) . pack('C', 1) . self::utf($summary) . self::utf($offer)
            . pack('n2C', self::SHOW_GUIDE | ($id === 1 ? self::GUIDE_MISSION : 0), $map, $target) . pack('nC2', $map, $gx, $gy)
            . self::utf($offer) . self::utf($summary) . self::utf($done)
            . pack('Nn2', Data::highExp($exp, $level), 0, $silver);
        $gifts = self::gifts($id, $job);                           // hadiah barang; tidak ada barang pilihan
        $b .= pack('C', count($gifts));
        foreach ($gifts as $gift) {
            [$label, , $icon, , , , $grade] = Data::$goods[$gift];
            $b .= pack('nC', $gift, 1) . self::utf($label) . pack('C2', $icon, $grade);
        }
        $b .= pack('C', 0);
        [10 => $prev, 13 => $minimum] = Data::$quest[$id];           // syarat terima: quest sebelumnya selesai, level cukup
        $needs = [];
        if ($prev) {
            $needs[] = self::condition(9, pack('n', $prev) . self::utf(Data::$quest[$prev][0]));
        }
        if ($minimum > 1) {
            $needs[] = self::condition(1, pack('C', $minimum));
        }
        $b .= pack('C', count($needs)) . implode('', $needs);
        $hunts = self::hunts($id);
        $b .= pack('C', count($hunts));
        foreach ($hunts as $i => [$monster, $label, $need]) {
            $b .= self::condition(2, pack('n', $monster) . self::utf($label) . pack('C2', $need, min($kills[$i], $need)));
        }
        return $b;
    }

    /** Blok 4 (bit quest selesai) dan blok 8 (quest yang sedang diambil). */
    public function writeState(Packet $p, int $actor): void
    {
        $bits = array_fill(0, 32, 0);         // ID quest maksimum 255
        $active = [];
        foreach ($this->state($actor) as $id => $s) {
            if ($s['done']) {
                $bits[$id >> 3] |= 1 << ($id & 7);
            } elseif (isset(Data::$quest[$id])) {
                $active[$id] = $s['kills'];
            }
        }
        World::bytes($p, pack('C*', ...$bits));
        $job = $this->job($actor);
        $level = $this->level($actor);
        $p->wByte(count($active));
        foreach ($active as $id => $kills) {
            World::bytes($p, self::blob($id, $job, $level, $kills));
        }
    }

    /** Balasan 14501: semua quest milik NPC ini; syarat diperiksa klien. */
    public function offers(int $actor, int $npc): Packet
    {
        $east = $this->isEast($actor);
        $ids = array_values(array_filter(array_keys(Data::$quest),
            static fn($id) => Data::$quest[$id][1] === $npc && self::allowed($id, $east)));
        $level = $this->level($actor);
        if (count($ids) > 8) {                                     // NPC dengan banyak quest: kirim yang bisa diambil saja
            $state = $this->state($actor);
            $ids = array_values(array_filter($ids, static fn($id) => empty($state[$id]['done']) && self::ready($state, $id) && $level >= Data::$quest[$id][13]));
        }
        $job = $this->job($actor);
        $out = (new Packet(14501))->wByte(count($ids));
        foreach ($ids as $id) {
            World::bytes($out, self::blob($id, $job, $level));
        }
        return $out->wByte(0)->wByte(0);   // grup monster, monster
    }

    public function accept(int $actor, int $npc, int $id): Packet
    {
        $state = $this->state($actor);
        if (!isset(Data::$quest[$id]) || Data::$quest[$id][1] !== $npc || isset($state[$id]) || $this->level($actor) < Data::$quest[$id][13]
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
        $q = Data::$quest[$id] ?? null;
        if (!$q || !$s || $s['done'] || $q[2] !== $npc || !self::hunted($id, $s['kills'])) {
            return (new Packet(14503))->wByte(1)->wStr('Quest belum selesai');
        }
        $gifts = self::gifts($id, $this->job($actor));
        if ($this->items->free($actor) < count($gifts)) {
            return (new Packet(14503))->wByte(1)->wStr('Tas penuh, kosongkan ' . count($gifts) . ' tempat dulu');
        }
        foreach ($gifts as $gift) {
            $this->items->add($actor, $gift, 1);
        }
        [, , , , , , $gain, $silver] = $q;
        $a = $this->db->run('SELECT level, exp FROM actors WHERE id=?', [$actor])->fetch();
        $level = (int)$a['level'];
        $gain = Data::highExp($gain, $level);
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
            $out->wInt($exp)->wInt(Stats::expMax($level))->wShort($up * Skills::SP_PER_LEVEL)->wByte($up * Stats::POINTS_PER_LEVEL);
        }
        $out->wInt(0)->wByte(0)                                 // magic exp, magic level
            ->wByte(0)->wByte(0)->wByte(count($gifts));         // pet, barang hilang, barang baru
        foreach ($gifts as $gift) {
            $out->wByte(1)->wByte(1)->wByte(0);                 // barang baru, jumlah, slot (dihitung klien)
            Items::writeItem($out, $gift, 1, 0);
        }
        return $out->wByte(0)->wByte(0);                               // kota, hadiah khusus
    }

    /**
     * Balasan auto-track (10518): langkah lewat portal (bila beda peta) lalu titik akhir.
     * $mode 1 = ke NPC tertentu, 2 = ke tujuan quest.
     */
    public function route(int $actor, int $from, int $mode, int $arg, int $npc = 0): Packet
    {
        $goal = null;
        $east = $this->isEast($actor);
        if ($mode === 2 && isset(Data::$quest[$arg])) {
            $s = $this->state($actor)[$arg] ?? null;
            $q = Data::$quest[$arg];
            $npc = $s === null ? $q[1] : $q[2];
            foreach ($s && !$s['done'] ? self::hunts($arg) : [] as $i => [$monster, , $need]) {
                if ($s['kills'][$i] < $need) {               // masih berburu
                    $goal = $this->huntingGround($monster, $from, $east);
                    break;
                }
            }
        }
        if (!$goal && in_array($npc, self::people(), true)) {
            $goal = Monsters::position($npc);
        }
        $hops = $goal ? Monsters::path($from, $goal[0], $east) : null;
        if ($hops === null) {
            return (new Packet(10518))->wByte(-1)->wStr('Tujuan tidak ditemukan');
        }
        $out = (new Packet(10518))->wByte(0)->wByte(count($hops));
        foreach ($hops as [$gx, $gy, $map, $x, $y]) {
            $out->wByte($gx)->wByte($gy)->wShort($map)->wByte($x)->wByte($y);
        }
        return $out->wByte($goal[1])->wByte($goal[2]);
    }

    /** @return array{int,int,int}|null [peta, gx, gy]: peta sekarang diutamakan, lalu yang bisa didatangi */
    private function huntingGround(int $monster, int $from, bool $east): ?array
    {
        foreach ([$from, ...array_reverse(array_keys(World::NAMES)), ...array_keys(array_filter(Data::$dungeon, static fn($d) => $d[5]))] as $map) {
            $at = World::allowed($map, $east) ? Monsters::spawnOf($map, $monster) : null;
            if ($at) {
                return [$map, ...$at];
            }
        }
        return null;
    }

    /** Catat monster yang dikalahkan untuk quest berburu. */
    public function killed(int $actor, int $monster, int $count): void
    {
        foreach (array_keys(Data::$quest) as $id) {
            $i = array_search($monster, array_column(self::hunts($id), 0), true);
            if ($i !== false) {
                $column = ['kills', 'kills2', 'kills3'][$i];
                $this->db->run("UPDATE quests SET $column=$column+? WHERE actor_id=? AND quest_id=? AND done=0", [$count, $actor, $id]);
            }
        }
    }
}
