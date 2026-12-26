<?php
declare(strict_types=1);

final class GameServer
{
    private const MAX_ACTORS = 3;
    private const DELETE_DELAY_MIN = 60; // jeda sebelum karakter benar-benar dihapus

    /** @var array<int,array{account:int}> sesi: sessionID => data */
    private array $sessions = [];

    /** @var array<string,array{int,int}> ip => [jumlah gagal, waktu gagal pertama] */
    private array $failed = [];

    public readonly Social $social;
    private readonly Items $items;
    private readonly Quests $quests;
    private readonly Skills $skills;

    public function __construct(private Database $db, private array $config)
    {
        Data::load($db);
        $this->social = new Social();
        $this->items = new Items($db, new Pets($db), new Gear($db));
        $this->quests = new Quests($db, $this->items);
        $this->skills = new Skills($db);
    }

    /** @param array $conn state per koneksi  @return Packet|null balasan */
    public function handle(Packet $p, array &$conn): ?Packet
    {
        Data::refresh($this->db);
        return match ($p->type) {
            5000 => $this->checkEdition(),
            5001 => $this->register($p),
            5002 => $this->login($p, $conn),
            5003 => $this->tourist($conn),
            5007 => $this->serverList(),
            5008 => (new Packet(5008))->wByte(0),
            5009, 5010, 5011 => $this->fail($p->type, 'Reset password lewat admin server'),
            10003 => $this->deleteActor($p, $conn),
            10004 => $this->cancelDelete($p, $conn),
            10005 => $this->touristActor($p, $conn),
            1 => $this->enterLine($p, $conn),
            10001 => $this->actorList($conn),
            10002 => $this->createActor($p, $conn),
            2 => $this->enterWorld($p, $conn),
            10503 => $this->worldData($p, $conn),
            12501 => $this->battleStart($conn),
            12502 => $this->battleEnd($p, $conn),
            12001 => $this->bag($p, $conn),
            14501, 14502, 14503, 14504 => $this->quest($p, $conn),
            10506 => $this->jumpMap($p, $conn),
            10518 => $this->autoMove($p, $conn),
            10520 => Sprites::reply($p),
            11003 => $this->attributes($p, $conn),
            14001, 14002 => $this->skill($p, $conn),
            10535 => (new Packet(10535))->wByte(0),   // tidak ada sprite tambahan
            15502, 15511, 12022, 14004, 14005 => $this->pet($p, $conn),
            12003 => $this->tidyBag($p, $conn),
            12016 => $this->itemInfo($p),
            12004 => $this->shopList($p, $conn),
            12005 => $this->shopBuy($p, $conn),
            12006 => $this->shopSell($p, $conn),
            10504 => $this->move($p, $conn),
            10505 => $this->social->positions($conn['id']),
            13509 => $this->chat($p, $conn),
            16001 => null, // heartbeat
            default => $this->unknown($p),
        };
    }

    private function enterWorld(Packet $p, array &$conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        $a = $this->db->run('SELECT * FROM actors WHERE id=? AND account_id=?', [$p->int(), $conn['account']])->fetch();
        if (!$a || $a['delete_at']) {
            return (new Packet(2))->wByte(1)->wStr('Karakter tidak ditemukan');
        }
        $conn['actor'] = (int)$a['id'];
        // hasil, loginSetting, lalu 5 tarif (tipe uang + nilai) yang tidak dipakai dulu
        $out = (new Packet(2))->wByte(0)->wInt(0)
            ->wByte(0)->wInt(0)
            ->wByte(0)->wInt(0)->wInt(0)
            ->wByte(0)->wInt(0)
            ->wByte(0)->wShort(0)
            ->wByte(0)->wInt(0);
        $east = World::isEastern((int)$a['job']);
        if (!World::allowed((int)$a['map'], $east)              // peta milik faksi lain
            || !World::canWalk((int)$a['map'], (int)$a['gx'], (int)$a['gy'])) {  // posisi lama kini tertutup
            $map = World::VILLAGE;
            [$a['map'], $a['gx'], $a['gy']] = [$map, ...World::START];
            $this->db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE id=?', [$map, ...World::START, $a['id']]);
        }
        $this->items->gear->starter($a, $this->items->freeSlot((int)$a['id']));
        World::enter($out, ['map' => $a['map'], 'gx' => $a['gx'], 'gy' => $a['gy']] + $this->actor($conn), $this->items, $this->quests, $this->skills);
        return $out;
    }

    private function chat(Packet $p, array $conn): ?Packet
    {
        $channel = $p->byte();
        $text = $p->str();
        $p->byte();
        $target = $channel === 5 ? $p->int() : 0;
        $this->social->chat($conn['id'], $channel, $text, $target);
        return null;
    }

    private function worldData(Packet $p, array &$conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $p->short();                                  // mapID klien
        $p->byte();                                   // cek battle
        $flag = $p->int() & (1024 | 2048 | 4096);     // NPC, grup monster, monster
        $a = $this->actor($conn);
        $reply = $this->block($a, $flag);
        $this->mapBlocks($reply, $a, $flag);
        $conn['send']($reply);                       // data dunia dulu,
        $this->social->join($conn['id'], $conn['send'], $a, $this->items->pets->brief((int)$a['id'])); // baru pemain lain
        return null;
    }

    /** Blok 1024 NPC, 2048 grup monster, 4096 monster. */
    private function mapBlocks(Packet $out, array $a, int $flag): void
    {
        $id = (int)$a['id'];
        if ($flag & 1024) {
            World::bytes($out, Monsters::npcData((int)$a['map'], $this->quests->signs($id), $this->quests->isNewbie($id),
                World::isEastern((int)$a['job'])));
        }
        if ($flag & 2048) {
            Monsters::writeGroups($out, (int)$a['map']);
        }
        if ($flag & 4096) {
            Monsters::writeTypes($out, (int)$a['map']);
        }
    }

    /** Pindah peta lewat portal (10506). Posisi tiba ditentukan server. */
    private function jumpMap(Packet $p, array &$conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $to = $p->short();
        $a = $this->actor($conn);
        $portal = Monsters::portal((int)$a['map'], $to, World::isEastern((int)$a['job']));
        if (!$portal) {
            return $this->fail(10506, 'Tidak bisa pindah ke sana');
        }
        [, , $map, $x, $y] = $portal;
        if (Data::isDungeon($map) && ($why = $this->dungeonClosed($a, $map))) {
            return $this->fail(10506, $why);
        }
        $this->social->leave($conn['id']);
        $this->db->run('UPDATE actors SET map=?, gx=?, gy=? WHERE id=?', [$map, $x, $y, $conn['actor']]);
        $a = $this->actor($conn);
        // pemain(64, kosong), peta(256), NPC, grup, monster
        $out = (new Packet(10506))->wByte(0)->wInt($map)->wByte($x)->wByte($y)->wInt(64 | 256 | 1024 | 2048 | 4096)
            ->wShort(0)->wShort(0);
        World::writeMap($out, $map);
        $this->mapBlocks($out, $a, 1024 | 2048 | 4096);
        $conn['send']($out);
        $this->social->join($conn['id'], $conn['send'], $a, $this->items->pets->brief((int)$a['id']));
        return null;
    }

    private function actor(array $conn): array
    {
        return $this->db->run('SELECT * FROM actors WHERE id=?', [$conn['actor']])->fetch();
    }

    /** Periksa level dan jatah harian; bila boleh, masuknya langsung dicatat. */
    private function dungeonClosed(array $a, int $map): ?string
    {
        [, $level, $limit] = Data::$dungeon[$map];
        if ((int)$a['level'] < $level) {
            return "Dungeon ini butuh level $level";
        }
        $today = date('Y-m-d');
        $run = $this->db->run('SELECT day, runs FROM dungeon_runs WHERE actor_id=? AND map=?', [$a['id'], $map])->fetch();
        $runs = $run && $run['day'] === $today ? (int)$run['runs'] : 0;
        if ($limit && $runs >= $limit) {
            return "Jatah masuk hari ini habis ($limit kali)";
        }
        $this->db->run('INSERT OR REPLACE INTO dungeon_runs(actor_id, map, day, runs) VALUES(?,?,?,?)', [$a['id'], $map, $today, $runs + 1]);
        return null;
    }

    private function registerOpen(): bool
    {
        $setting = Data::$settings['register'];
        return $setting === '' ? $this->config['open_register'] : $setting === '1';
    }

    /** Awal paket 10503: hasil, peta, posisi, flag blok. */
    private function block(array $a, int $flag): Packet
    {
        return (new Packet(10503))->wByte(0)->wInt((int)$a['map'])
            ->wByte((int)$a['gx'])->wByte((int)$a['gy'])->wInt($flag);
    }

    private function battleStart(array &$conn): ?Packet
    {
        if (isset($conn['actor'])) {
            $conn['battle'] = microtime(true);
        }
        return null;
    }

    /**
     * Pertarungan dihitung di klien; server hanya memeriksa hal dasar
     * (ada awal battle, durasi wajar, grup dikenal) lalu memberi hadiah.
     */
    private function battleEnd(Packet $p, array &$conn): ?Packet
    {
        $started = $conn['battle'] ?? null;
        unset($conn['battle']);
        if (!isset($conn['actor']) || $started === null) {
            return (new Packet(12502))->wByte(-1)->wStr('Battle tidak valid');
        }
        $p->int();                  // HP awal
        $p->int();                  // MP awal
        $hp = $p->int();
        $p->int();                  // MP akhir
        $p->short();                // seed
        $group = $p->short();
        $this->useInBattle($p, $conn['actor']);
        if (!isset(Data::$group[$group]) || microtime(true) - $started < 1.0) {
            return (new Packet(12502))->wByte(-1)->wStr('Battle ditolak');
        }
        [$type, $count] = Data::$group[$group];
        // buff, mercenary, pindah peta, buff negara
        $tail = static fn(Packet $o) => $o->wByte(1)->wByte(0)->wByte(0)->wByte(1);

        if ($hp <= 0) {             // kalah: tanpa hadiah, HP dipulihkan
            $conn['send']($tail((new Packet(12502))->wByte(0)));
            $a = $this->actor($conn);
            $restore = $this->block($a, 2 | 16);
            World::player($restore, $a, $this->skills->points((int)$a['id'], (int)$a['level']), $this->items);
            $this->items->writeBag($restore, $conn['actor']);
            return $restore;
        }

        $a = $this->actor($conn);
        $bonus = Data::isDungeon((int)$a['map']) ? Data::$dungeon[(int)$a['map']][3] : 0;
        $gainExp = Data::highExp(intdiv(Data::percent('exp', Data::$monster[$type][6] * $count) * (100 + $bonus), 100), (int)$a['level']);
        $money = Data::percent('silver', Data::$monster[$type][7] * $count);
        $level = (int)$a['level'];
        $exp = (int)$a['exp'] + $gainExp;
        $up = 0;
        while ($level < 60 && $exp >= Stats::expMax($level)) {
            $exp -= Stats::expMax($level);
            $level++;
            $up++;
        }
        $this->db->run('UPDATE actors SET level=?, exp=?, money=money+? WHERE id=?',
            [$level, $exp, $money, $conn['actor']]);

        $this->quests->killed($conn['actor'], $type, $count);

        $out = (new Packet(12502))->wByte(2)->wInt($money)->wInt($gainExp)->wByte($up);
        if ($up) {
            $out->wInt($exp)->wInt(Stats::expMax($level))->wShort($up * Skills::SP_PER_LEVEL)->wByte($up * Stats::POINTS_PER_LEVEL);
        }
        $out->wInt(0)->wByte(0)                               // magic exp, magic level
            ->wByte(0);                                       // tas penuh
        $this->items->pets->reward($out, $conn['actor'], $gainExp, $level);
        $out->wByte(1)->wShort($type)->wByte($count)          // monster terbunuh
            ->wByte(0);                                       // escort
        $drop = $this->drop($type, $count, $a);
        $out->wByte($drop ? 1 : 0);
        if ($drop) {
            $out->wByte(1)->wByte(1)->wByte(0);               // barang baru, jumlah, slot (dihitung klien)
            Items::writeItem($out, $drop, 1, 0);
        }
        $this->quests->writeSigns($out, $conn['actor']);      // status misi NPC
        return $tail($out);
    }

    /** Undi barang jatuhan; langsung masuk tas. */
    private function drop(int $monster, int $count, array $a): ?int
    {
        [, , $level, , , , , , $item, $chance] = Data::$monster[$monster];
        for ($won = false; $count > 0 && !$won; $count--) {
            $won = random_int(1, 100) <= $chance;
        }
        $item = !$won ? null : ($item === -1 ? Gear::random((int)$a['job'], $level) : ($item ?: null));
        return $item && $this->items->add((int)$a['id'], $item, 1) ? $item : null;
    }

    /** Ramuan yang dipakai saat battle ikut dikurangi dari tas (aksi 3 = pakai barang). */
    private function useInBattle(Packet $p, int $actor): void
    {
        try {
            $pet = $p->byte();
            $count = $p->byte() * ($pet ? 2 : 1);
            for ($i = 0; $i < $count; $i++) {
                $len = ($p->byte() << 16) | $p->short();
                $plan = [];
                for ($j = 0; $j < $len; $j++) {
                    $plan[] = $p->byte();
                }
                if (($plan[0] ?? 0) === 3 && isset($plan[2])) {
                    $this->items->remove($actor, $plan[2], 1);
                }
            }
        } catch (UnderflowException) {
            // laporan terpotong: abaikan sisanya
        }
    }

    /** Operasi tas: 1 pasang, 2 lepas, 3 pakai, 4 buang, 8 pakai banyak. waitType 0 = klien tidak menunggu balasan. */
    private function bag(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $wait = $p->byte();
        $type = $p->byte();
        $slot = $p->short();
        $actor = $conn['actor'];
        $pets = $this->items->pets;
        if ($pets->at($actor, $slot)) {
            return $this->petBag($wait, $type, $slot, $conn);
        }
        $row = $this->items->row($actor, $slot);
        $done = false;
        if ($row && $type === 3 && (Data::$item[(int)$row['item_id']][4] ?? 0) === Items::PET_EGG) {
            $this->items->remove($actor, $slot, 1);        // telur habis lebih dulu, jadi selalu ada tempat
            $pet = $pets->create($actor, $this->items->freeSlot($actor), Data::$item[(int)$row['item_id']][5]);
            $out = (new Packet(12001))->wByte($wait)->wByte(0)  // tidak ada barang lain yang hilang
                ->wByte(1)->wByte(1)->wByte(1)->wByte(0);       // 1 barang baru, baru, jumlah, slot (diabaikan klien)
            Pets::writeItem($out, $pet);
            return $out;
        }
        $item = $row ? Data::$item[(int)$row['item_id']] ?? null : null;
        if ($item && ($type === 3 || $type === 8) && ($item[4] === Pets::EXP_TICKET
            || in_array((int)$row['item_id'], [Pets::POTENTIAL_STONE, Pets::PURIFY_STONE], true))) {
            return $this->petItem($p, $wait, $type, $row, $item, $conn);
        }
        if ($row && isset(Data::$equip[(int)$row['item_id']]) && $type !== 4) {
            $a = $this->actor($conn);
            $place = $type === 1 ? $p->byte() : 255;
            $done = match ($type) {
                1 => $this->items->gear->equip($a, $slot, $place, $this->items->freeSlot(...)),
                2 => $this->items->gear->unequip($a, $slot, $this->items->freeSlot($actor)),
                default => false,
            };
            if ($done) {
                $this->social->dressed($conn['id'], $this->actor($conn));
            }
        } elseif ($row && $slot < 30) {
            $done = false;                                 // yang sedang dipakai tidak bisa dibuang
        } elseif ($row && ($type === 4 || $type === 3)) {
            $done = $this->items->remove($actor, $slot, $type === 4 ? (int)$row['qty'] : 1);
        } elseif ($row && $type === 8) {
            $p->byte();                                    // flag upgrade
            $done = $this->items->remove($conn['actor'], $slot, $p->int());
        }
        if ($wait === 0) {
            return null;
        }
        return $done ? (new Packet(12001))->wByte($wait)
            : (new Packet(12001))->wByte(-1)->wStr('Barang tidak bisa dipakai');
    }

    /** 12003 rapikan tas: ramuan sejenis ditumpuk, lalu semua barang dirapatkan ke depan. */
    private function tidyBag(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $this->items->tidy($conn['actor']);
        $a = $this->actor($conn);
        $out = (new Packet(12003))->wByte(0)->wInt((int)$a['map'])->wByte((int)$a['gx'])->wByte((int)$a['gy'])->wInt(16);
        $this->items->writeBag($out, $conn['actor']);
        return $out;
    }

    /** 12016: rincian barang, misalnya hadiah quest yang diketuk. */
    private function itemInfo(Packet $p): Packet
    {
        $id = $p->int();
        if (!isset(Data::$goods[$id])) {
            return $this->fail(12016, 'Barang tidak dikenal');
        }
        $out = (new Packet(12016))->wByte(0);
        Items::writeAttributes($out, $id);
        return $out->wByte(0);                             // tanpa set
    }

    /** Tiket EXP, Batu Potensi, dan Batu Pemurni; setelah slot, klien mengirim slot pet yang dituju. */
    private function petItem(Packet $p, int $wait, int $type, array $row, array $item, array $conn): Packet
    {
        $pets = $this->items->pets;
        $pet = $pets->at($conn['actor'], $p->short());
        $p->byte();                                        // flag upgrade
        $count = $type === 8 ? $p->int() : 1;
        if (!$pet || $count < 1 || $count > (int)$row['qty']) {
            return $this->fail(12001, 'Pilih pet dulu');
        }
        $id = (int)$row['item_id'];
        $out = (new Packet(12001))->wByte($wait);
        $this->db->pdo->beginTransaction();
        $done = true;
        if ($id === Pets::PURIFY_STONE) {
            $pets->purify($out, $pet);
        } elseif ($id === Pets::POTENTIAL_STONE) {
            $done = $pets->awaken($out, $pet);
        } else {
            $done = $pets->feed($out, $pet, $item[5] * $count, (int)$this->actor($conn)['level']);
        }
        if (!$done) {
            $this->db->pdo->rollBack();
            return $this->fail(12001, 'Pet sudah setara dengan levelmu');
        }
        $this->items->remove($conn['actor'], (int)$row['slot'], $id === Pets::PURIFY_STONE || $id === Pets::POTENTIAL_STONE ? 1 : $count);
        $this->db->pdo->commit();
        return $out;
    }

    /** Pet di dalam tas atau yang sedang aktif: pasang, istirahatkan, lepas. */
    private function petBag(int $wait, int $type, int $slot, array $conn): Packet
    {
        $actor = $conn['actor'];
        $pets = $this->items->pets;
        $out = (new Packet(12001))->wByte($wait);
        if ($type === 1 && $pets->equip($actor, $slot)) {
            $pets->writeDetail($out, $pets->at($actor, Pets::ACTIVE));
        } elseif ($type === 2 && $slot === Pets::ACTIVE && ($free = $this->items->freeSlot($actor)) !== null) {
            $pets->rest($actor, $free);
            $out->wShort($free);
        } elseif (!($type === 4 && $pets->release($actor, $slot))) {
            return $this->fail(12001, 'Pet tidak bisa diproses, periksa isi tas');
        }
        $this->social->petChanged($conn['id'], $pets->brief($actor));
        return $out;
    }

    /** 15502 lihat pet di tas, 15511 ganti nama (gratis), 12022 setuju bakat baru, 14004/14005 skill otomatis. */
    private function pet(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $pets = $this->items->pets;
        if ($p->type === 12022) {
            $number = $p->byte();
            return $p->byte() && $pets->confirm($conn['actor'], $number) ? (new Packet(12022))->wByte(0) : $this->fail(12022, 'Tidak ada bakat yang menunggu');
        }
        if ($p->type === 14004 || $p->type === 14005) {
            $done = $p->byte() !== 1 || $pets->auto($conn['actor'], $p->int(), $p->type === 14004);
            return $done ? (new Packet($p->type))->wByte(0) : $this->fail($p->type, 'Skill pet tidak ditemukan');
        }
        $slot = $p->short();
        if ($p->type === 15502) {
            $pet = $pets->at($conn['actor'], $slot);
            return $pet ? $pets->writeDetail((new Packet(15502))->wByte(0), $pet) : $this->fail(15502, 'Pet tidak ditemukan');
        }
        if (!$pets->rename($conn['actor'], $slot, $p->str())) {
            return $this->fail(15511, 'Nama pet 1-12 huruf');
        }
        if ($slot === Pets::ACTIVE) {
            $this->social->petChanged($conn['id'], $pets->brief($conn['actor']));
        }
        return (new Packet(15511))->wByte(0)->wInt(0)->wInt(0)->wInt((int)$this->actor($conn)['money']);
    }

    private function quest(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $actor = $conn['actor'];
        return match ($p->type) {
            14501 => $this->quests->offers($actor, $p->short()),
            14502 => $this->quests->accept($actor, $p->short(), $p->short()),
            14503 => $this->quests->submit($actor, $p->short(), $p->short()),
            14504 => $this->quests->abandon($actor, $p->short()),
        };
    }

    /** 11003: bagikan poin atribut; nilai negatif menarik kembali poin yang sudah dibagikan (gratis). */
    private function attributes(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $a = $this->actor($conn);
        $free = Stats::points($a);
        for ($n = $p->byte(); $n > 0; $n--) {
            $column = Stats::ADDED[$p->short() - 6] ?? null;
            $change = $p->int();
            if ($column === null || abs($change) > 1000) {
                return $this->fail(11003, 'Atribut tidak dikenal');
            }
            $a[$column] = (int)$a[$column] + $change;
            $free -= $change;
        }
        foreach (Stats::ADDED as $column) {
            if ((int)$a[$column] < 0) {
                return $this->fail(11003, 'Atribut dasar tidak bisa dikurangi');
            }
        }
        if ($free < 0) {
            return $this->fail(11003, 'Poin atribut kurang');
        }
        $this->db->run('UPDATE actors SET add_str=?, add_con=?, add_agi=?, add_int=?, add_wis=? WHERE id=?',
            [...array_map(static fn($c) => (int)$a[$c], Stats::ADDED), $conn['actor']]);
        $gear = $this->items->gear->bonus($conn['actor']);
        $out = (new Packet(11003))->wByte(0)->wShort($free)->wInt(Stats::hpMax($a, $gear))->wInt(Stats::mpMax($a, $gear));
        foreach (Stats::attributes($a) as $value) {
            $out->wShort($value);
        }
        return $out->wInt(0)->wInt(0)->wInt((int)$a['money'])->wInt(0);   // uang x3, kekuatan tempur
    }

    private function skill(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $a = $this->actor($conn);
        $shop = $p->short();
        if ($shop === Pets::SKILL_SHOP) {
            return $p->type === 14001 ? $this->items->pets->shop((int)$a['id']) : $this->items->pets->learn($a, $p->int(), $p->byte());
        }
        return $p->type === 14001 ? $this->skills->shop($a, $shop)
            : $this->skills->learn($a, $shop, $p->int(), $p->byte());
    }

    private function autoMove(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $mode = $p->byte();
        $arg = $p->short();                          // mode 1: peta, mode 2: ID quest
        $npc = $mode === 1 ? $p->byte() : 0;
        return $this->quests->route($conn['actor'], (int)$this->actor($conn)['map'], $mode, $arg, $npc);
    }

    private function shopList(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $shop = $p->short();
        if ($shop < Items::SHOP_ID || $shop > Items::PET_SHOP) {
            return (new Packet(12004))->wByte(1)->wStr('Toko belum tersedia');
        }
        $out = new Packet(12004);
        Items::writeShop($out, $shop, (int)$this->actor($conn)['job']);
        return $out;
    }

    private function shopBuy(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $shop = $p->short();
        $id = $p->int();
        $count = $p->byte();
        if ($shop < Items::SHOP_ID || (Data::$goods[$id][8] ?? 0) !== $shop || $count < 1 || $count > 99) {
            return $this->fail(12005, 'Pembelian tidak valid');
        }
        if ($count > Data::$goods[$id][7]) {
            return $this->fail(12005, 'Beli paling banyak ' . Data::$goods[$id][7] . ' sekaligus');
        }
        $price = Data::$goods[$id][3] * $count;
        $a = $this->actor($conn);
        if ($a['money'] < $price) {
            return $this->fail(12005, 'Silver tidak cukup');
        }
        $this->db->pdo->beginTransaction();
        if (!$this->items->add($conn['actor'], $id, $count)) {
            $this->db->pdo->rollBack();
            return $this->fail(12005, 'Tas penuh');
        }
        $this->db->run('UPDATE actors SET money=money-? WHERE id=?', [$price, $conn['actor']]);
        $this->db->pdo->commit();
        return (new Packet(12005))->wByte(0)->wInt($id)->wShort(0)->wByte($count)
            ->wInt(0)->wInt(0)->wInt($a['money'] - $price)->wShort(0)->wShort(0);
    }

    private function shopSell(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['actor'])) {
            return null;
        }
        $p->short();
        $id = $p->int();
        $slot = $p->short();
        $count = $p->byte();
        $row = $this->items->row($conn['actor'], $slot);
        if (!$row || $slot < 30 || (int)$row['item_id'] !== $id || Data::$goods[$id][3] === 0 || !$this->items->remove($conn['actor'], $slot, $count)) {
            return $this->fail(12006, 'Barang tidak bisa dijual');
        }
        $this->db->run('UPDATE actors SET money=money+? WHERE id=?',
            [intdiv(Data::$goods[$id][3], 4) * $count, $conn['actor']]);
        return (new Packet(12006))->wByte(0)->wInt((int)$this->actor($conn)['money']);
    }

    private function move(Packet $p, array $conn): ?Packet
    {
        [$gx, $gy] = [$p->byte(), $p->byte()];
        if (isset($conn['actor']) && World::canWalk((int)$this->actor($conn)['map'], $gx, $gy)) {
            $this->db->run('UPDATE actors SET gx=?, gy=? WHERE id=?', [$gx, $gy, $conn['actor']]);
            $this->social->moved($conn['id'], $gx, $gy);
        }
        return null;
    }

    private function unknown(Packet $p): ?Packet
    {
        echo "  [belum diimplementasi] opcode {$p->type}\n";
        return in_array($p->type, Unsupported::WAITING, true)
            ? $this->fail($p->type, 'Fitur ini belum tersedia')
            : null;
    }

    private function fail(int $type, string $msg): Packet
    {
        return (new Packet($type))->wByte(-1)->wStr($msg);
    }

    private function checkEdition(): Packet
    {
        $out = (new Packet(5000))->wByte(0)->wByte(0);   // isPass, flag
        $notice = Data::$settings['notice'] ?: $this->config['notice'];
        if ($notice === '') {
            $out->wByte(0);
        } else {
            $out->wByte(1)->wStr($this->config['name'])->wStr($notice)->wStr('');
        }
        return $out->wStr('');                            // IP baru: tidak diganti
    }

    private function register(Packet $p): Packet
    {
        if (!$this->registerOpen()) {
            return $this->fail(5001, 'Registrasi ditutup, minta akun ke admin');
        }
        $user = trim($p->str());
        $pass = $p->str();
        if (!preg_match('/^\w{4,20}$/u', $user) || strlen($pass) < 4) {
            return $this->fail(5001, 'Username 4-20 huruf/angka, password minimal 4');
        }
        if ($this->db->run('SELECT 1 FROM accounts WHERE username=?', [$user])->fetch()) {
            return $this->fail(5001, 'Username sudah dipakai');
        }
        $this->db->run('INSERT INTO accounts(username,password) VALUES(?,?)',
            [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        return (new Packet(5001))->wByte(0);
    }

    private function login(Packet $p, array &$conn): Packet
    {
        $user = trim($p->str());
        $pass = $p->str();
        $ip = $conn['ip'] ?? '?';
        [$n, $since] = $this->failed[$ip] ?? [0, time()];
        if (time() - $since > 600) {
            [$n, $since] = [0, time()];
        }
        if ($n >= 10) {
            return $this->fail(5002, 'Terlalu banyak percobaan, coba lagi 10 menit');
        }
        $acc = $this->db->run('SELECT * FROM accounts WHERE username=?', [$user])->fetch();
        if (!$acc || !password_verify($pass, $acc['password'])) {
            $this->failed[$ip] = [$n + 1, $since];
            return $this->fail(5002, 'Username atau password salah');
        }
        $sid = $this->newSession((int)$acc['id'], $conn);
        return (new Packet(5002))->wByte(0)
            ->wLong((int)$acc['id'])   // ukey
            ->wInt($sid)
            ->wStr($this->config['public_ip'])
            ->wInt(0);                 // loginSetting
    }

    private function newSession(int $account, array &$conn): int
    {
        $sid = random_int(1, 0x7FFFFFFF);
        $this->sessions[$sid] = ['account' => $account];
        $conn['account'] = $account;
        return $sid;
    }

    /** "Main tanpa akun": hanya bila registrasi dibuka. */
    private function tourist(array &$conn): Packet
    {
        if (!$this->registerOpen()) {
            return $this->fail(5003, 'Mode tamu ditutup, minta akun ke admin');
        }
        $user = 'tamu' . random_int(100000, 999999);
        $pass = bin2hex(random_bytes(4));
        $this->db->run('INSERT INTO accounts(username,password) VALUES(?,?)',
            [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        $id = (int)$this->db->pdo->lastInsertId();
        $sid = $this->newSession($id, $conn);
        $out = (new Packet(5003))->wByte(0)->wStr($user)->wStr($pass)
            ->wLong($id)->wInt($sid)->wStr($this->config['public_ip']);
        $this->writeArea($out);
        $this->writeLine($out);
        return $out;
    }

    private function touristActor(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        [$sex] = [$p->byte(), $p->byte()];
        if ($this->db->run('SELECT COUNT(*) FROM actors WHERE account_id=?', [$conn['account']])->fetchColumn() > 0) {
            return $this->fail(10005, 'Akun tamu sudah punya karakter');
        }
        $this->db->run('INSERT INTO actors(account_id,name,sex,race,job,icon1,icon2,icon3,money) VALUES(?,?,?,0,0,0,0,0,50)',
            [$conn['account'], 'Tamu' . random_int(10000, 99999), $sex]);
        return (new Packet(10005))->wByte(0)->wInt((int)$this->db->pdo->lastInsertId());
    }

    private function deleteActor(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        $st = $this->db->run('UPDATE actors SET delete_at=? WHERE id=? AND account_id=? AND delete_at=0',
            [time() + self::DELETE_DELAY_MIN * 60, $p->int(), $conn['account']]);
        return $st->rowCount()
            ? (new Packet(10003))->wByte(0)->wShort(self::DELETE_DELAY_MIN)
            : (new Packet(10003))->wByte(1)->wStr('Karakter tidak bisa dihapus');
    }

    private function cancelDelete(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        $st = $this->db->run('UPDATE actors SET delete_at=0 WHERE id=? AND account_id=? AND delete_at>?',
            [$p->int(), $conn['account'], time()]);
        return $st->rowCount()
            ? (new Packet(10004))->wByte(0)
            : (new Packet(10004))->wByte(1)->wStr('Karakter tidak bisa dipulihkan');
    }

    private function writeArea(Packet $out): void
    {
        $out->wShort(1)->wStr($this->config['name'])->wByte(0)->wByte(0)->wStr('')->wStr('')->wByte(0);
    }

    private function writeLine(Packet $out): void
    {
        $url = "socket://{$this->config['public_ip']}:{$this->config['port']}";
        $out->wShort(1)->wStr('Line 1')->wStr($url)->wStr($url)
            ->wStr("http://{$this->config['public_ip']}:8079/A?")->wByte(0)->wStr('');
    }

    private function serverList(): Packet
    {
        $out = (new Packet(5007))->wByte(1);   // jumlah area
        $this->writeArea($out);
        $out->wByte(1);                        // jumlah line
        $this->writeLine($out);
        return $out;
    }

    private function enterLine(Packet $p, array &$conn): Packet
    {
        $ukey = $p->long();
        $sid = $p->int();
        if (($this->sessions[$sid]['account'] ?? null) !== $ukey) {
            return $this->fail(1, 'Sesi tidak valid, silakan login ulang');
        }
        $conn['account'] = $ukey;
        return (new Packet(1))->wByte(0);
    }

    private function writeActor(Packet $out, array $a): void
    {
        $out->wInt((int)$a['id'])->wStr($a['name'])
            ->wByte((int)$a['sex'])->wByte((int)$a['race'])->wByte((int)$a['job'])
            ->wByte((int)$a['level'])->wByte(0)->wStr($this->config['start_map_name'])
            ->wInt((int)$a['icon1'])->wInt((int)$a['icon2'])->wInt((int)$a['icon3'])
            ->wInt($a['delete_at'] ? 4 : 0); // status: bit 4 = menunggu dihapus
        if ($a['delete_at']) {
            $out->wShort(max(0, (int)ceil(($a['delete_at'] - time()) / 60)));
        }
    }

    private function actorList(array $conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        $this->social->leave($conn['id']); // kembali ke layar pilih karakter
        $this->db->run('DELETE FROM items WHERE actor_id IN (SELECT id FROM actors WHERE delete_at>0 AND delete_at<=?)', [time()]);
        $this->db->run('DELETE FROM actors WHERE delete_at>0 AND delete_at<=?', [time()]);
        $this->db->dropOrphans();
        $rows = $this->db->run('SELECT * FROM actors WHERE account_id=? ORDER BY id LIMIT ' . self::MAX_ACTORS,
            [$conn['account']])->fetchAll();
        $out = (new Packet(10001))->wByte(count($rows));
        foreach ($rows as $a) {
            $this->writeActor($out, $a);
        }
        return $out;
    }

    private function createActor(Packet $p, array $conn): ?Packet
    {
        if (!isset($conn['account'])) {
            return null;
        }
        [$sex, $race, $job] = [$p->byte(), $p->byte(), $p->byte()];
        [$i1, $i2, $i3] = [$p->int(), $p->int(), $p->int()];
        $name = trim($p->str());
        $count = $this->db->run('SELECT COUNT(*) FROM actors WHERE account_id=?', [$conn['account']])->fetchColumn();
        if ($count >= self::MAX_ACTORS) {
            return $this->fail(10002, 'Slot karakter penuh');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 12
            || $this->db->run('SELECT 1 FROM actors WHERE name=?', [$name])->fetch()) {
            return $this->fail(10002, 'Nama tidak valid atau sudah dipakai');
        }
        $this->db->run('INSERT INTO actors(account_id,name,sex,race,job,icon1,icon2,icon3,money) VALUES(?,?,?,?,?,?,?,?,50)',
            [$conn['account'], $name, $sex, $race, $job, $i1, $i2, $i3]);
        $a = $this->db->run('SELECT * FROM actors WHERE id=?', [$this->db->pdo->lastInsertId()])->fetch();
        $out = (new Packet(10002))->wByte(0);
        $this->writeActor($out, $a);
        return $out;
    }
}
