<?php
declare(strict_types=1);

/** Barang dan tas. Aturan slot meniru klien (core/PlayerBag.java): tumpuk dulu, lalu slot kosong terkecil. */
final class Items
{
    public const SHOP_ID = 1;
    private const FIRST_SLOT = 30;   // PlayerBag.BAG_START
    private const SLOTS = 60;             // 2 tas x 30, sama dengan klien
    private const STACK = 99;
    private const TYPE_USE = 27;     // ITEM_TYPE_ANYTIME_USE

    public const PET_EGG = 109;      // power telur pet; nilainya = jenis di Pets
    public const FALCON_EGG = 30100; // ID, ikon, dan kualitas asli dari APK

    // id => [nama, keterangan, ikon, harga (silver), power (49=HP, 51=MP), nilai, kualitas, tumpukan]
    public const CATALOG = [
        1 => ['Ramuan HP Kecil', 'Memulihkan 100 HP', 17, 10, 49, 100, 0, self::STACK],
        2 => ['Ramuan HP Besar', 'Memulihkan 300 HP', 17, 30, 49, 300, 0, self::STACK],
        3 => ['Ramuan MP', 'Memulihkan 80 MP', 17, 16, 51, 80, 1, self::STACK],
        self::FALCON_EGG => ['新手猎鹰蛋 Telur Elang', 'Gunakan untuk menetaskan elang yang ikut bertarung.', 7, 0, self::PET_EGG, 1, 2, 1],
        30201 => ['猎犬蛋 Telur Anjing Pemburu', 'Gunakan untuk menetaskan pet.', 7, 600, self::PET_EGG, 2, 0, 1],
        30202 => ['猎猫蛋 Telur Kucing Pemburu', 'Gunakan untuk menetaskan pet.', 7, 600, self::PET_EGG, 3, 0, 1],
        30203 => ['魔法精灵蛋 Telur Peri Sihir', 'Gunakan untuk menetaskan pet.', 7, 2500, self::PET_EGG, 6, 1, 1],
        30204 => ['熊战士蛋 Telur Beruang Petarung', 'Gunakan untuk menetaskan pet.', 7, 2500, self::PET_EGG, 9, 1, 1],
        30205 => ['熊猫蛋 Telur Panda', 'Gunakan untuk menetaskan pet.', 7, 6000, self::PET_EGG, 4, 2, 1],
        30015 => ['女仆蛋 Telur Pelayan Imut', 'Gunakan untuk menetaskan pet.', 7, 6000, self::PET_EGG, 5, 2, 1],
        30206 => ['火精灵蛋 Telur Roh Api', 'Gunakan untuk menetaskan pet.', 7, 6000, self::PET_EGG, 7, 2, 1],
        30207 => ['寒冰蛋 Telur Roh Es', 'Gunakan untuk menetaskan pet.', 7, 6000, self::PET_EGG, 8, 2, 1],
        30208 => ['雪犬蛋 Telur Serigala Salju', 'Gunakan untuk menetaskan pet.', 7, 15000, self::PET_EGG, 10, 3, 1],
        30209 => ['蒙面骑士蛋 Telur Ksatria Bertopeng', 'Gunakan untuk menetaskan pet.', 7, 15000, self::PET_EGG, 11, 3, 1],
        30210 => ['元素领主蛋 Telur Penguasa Elemen', 'Gunakan untuk menetaskan pet.', 7, 15000, self::PET_EGG, 14, 3, 1],
        30211 => ['小青龙蛋 Telur Naga Biru', 'Gunakan untuk menetaskan pet.', 7, 40000, self::PET_EGG, 12, 4, 1],
        30212 => ['九尾灵狐蛋 Telur Rubah Ekor Sembilan', 'Gunakan untuk menetaskan pet.', 7, 40000, self::PET_EGG, 13, 4, 1],
        1010 => ['宠物经验券 Tiket EXP Pet (300)', 'Menambah 300 EXP untuk pet.', 29, 120, Pets::EXP_TICKET, 300, 0, self::STACK],
        1011 => ['宠物经验券 Tiket EXP Pet (2000)', 'Menambah 2000 EXP untuk pet.', 29, 700, Pets::EXP_TICKET, 2000, 1, self::STACK],
        Pets::POTENTIAL_STONE => ['潜能石 Batu Potensi', 'Membuka dua bakat baru pada pet.', 36, 1200, 0, 0, 2, self::STACK],
        Pets::PURIFY_STONE => ['净化石 Batu Pemurni', 'Mengundi ulang pertumbuhan dan bakat pet. Pet kembali ke level 1!', 36, 800, 0, 0, 2, self::STACK],
    ];
    public const PET_SHOP = 4;
    public const GENERAL = [1, 2, 3];   // yang dijual pedagang

    public function __construct(private Database $db, public readonly Pets $pets, public readonly Gear $gear) {}

    /** Item.fromBytesAtts2 untuk barang pakai (kelas 4). */
    public static function writeAttributes(Packet $p, int $id): void
    {
        if (isset(Data::$equip[$id])) {
            Gear::writeAttributes($p, $id, Data::$equip[$id]);
            return;
        }
        [$name, $info, $icon, $price, $power, $value, $grade, $stack] = Data::$item[$id];
        $p->wByte(self::TYPE_USE)->wShort($id)->wStr($name)->wByte($icon)->wStr($info)
            ->wByte($grade)->wByte(0)->wByte($stack)          // grade, ikat, tumpukan
            ->wByte(1)->wShort(0)->wByte(0)                   // reqLv, masa berlaku, durabilitas
            ->wInt(intdiv($price, 4))->wByte(0)->wByte(0)     // harga jual, ronde, area
            ->wByte($power)->wShort($value)->wByte(0)->wShort(0)
            ->wByte(0);                                       // syarat VIP
    }

    /** Barang di sebuah toko; perlengkapan hanya yang cocok untuk kelas ini, diurutkan menurut level. @return array<int,array> */
    public static function sold(int $shop, int $job): array
    {
        $sold = array_filter(Data::$goods, static fn($i, $id) => $i[8] === $shop
            && (!isset(Data::$equip[$id]) || Gear::fits(Data::$equip[$id], $job)), ARRAY_FILTER_USE_BOTH);
        uksort($sold, static fn($x, $y) => [Data::$equip[$x][Gear::LEVEL] ?? 0, $sold[$x][4], $sold[$x][3]] <=> [Data::$equip[$y][Gear::LEVEL] ?? 0, $sold[$y][4], $sold[$y][3]]);
        return $sold;
    }

    /** Toko 1 ramuan, 2 senjata, 3 baju, 4 pet. */
    public static function writeShop(Packet $p, int $shop, int $job): void
    {
        $sold = self::sold($shop, $job);
        $p->wByte(0)->wByte(count($sold));                    // hasil, jumlah
        foreach ($sold as $id => $item) {
            self::writeAttributes($p, $id);
            $p->wInt(0)->wInt(0)->wInt($item[3])              // harga: hanya silver
                ->wByte(0)->wShort(0)->wShort(0)->wByte(0);   // status, maxBuy, allCount, label
        }
    }

    /** Daftar isi tas untuk blok data 16. */
    public function writeBag(Packet $p, int $actor): void
    {
        $rows = $this->db->run('SELECT * FROM items WHERE actor_id=? ORDER BY slot', [$actor])->fetchAll();
        $pets = $this->pets->all($actor);
        $p->wShort(count($rows) + count($pets));
        foreach ($rows as $r) {
            self::writeItem($p, (int)$r['item_id'], (int)$r['qty'], (int)$r['slot']);
        }
        foreach ($pets as $pet) {
            Pets::writeItem($p, $pet);
        }
    }

    /** Item.fromBytes. */
    public static function writeItem(Packet $p, int $id, int $count, int $slot): void
    {
        $p->wShort($count)->wShort(isset(Data::$equip[$id]) ? 200 : 0)->wByte(0)->wByte(0)->wShort(0)->wShort($slot)->wByte(0);
        self::writeAttributes($p, $id);
    }

    /** Slot tas kosong terkecil (urutan klien), null bila penuh. */
    public function freeSlot(int $actor): ?int
    {
        $used = array_map('intval', $this->db->run('SELECT slot FROM items WHERE actor_id=? UNION SELECT slot FROM pets WHERE actor_id=?',
            [$actor, $actor])->fetchAll(PDO::FETCH_COLUMN));
        for ($s = self::FIRST_SLOT; $s < self::FIRST_SLOT + self::SLOTS; $s++) {
            if (!in_array($s, $used, true)) {
                return $s;
            }
        }
        return null;
    }

    public function row(int $actor, int $slot): ?array
    {
        return $this->db->run('SELECT * FROM items WHERE actor_id=? AND slot=?', [$actor, $slot])->fetch() ?: null;
    }

    public function tidy(int $actor): void
    {
        $this->db->pdo->beginTransaction();
        $rows = $this->db->run('SELECT item_id, SUM(qty) AS qty FROM items WHERE actor_id=? AND slot>=30 GROUP BY item_id ORDER BY MIN(slot)', [$actor])->fetchAll();
        $this->db->run('DELETE FROM items WHERE actor_id=? AND slot>=30', [$actor]);
        foreach ($rows as $r) {
            $stack = Data::$goods[(int)$r['item_id']][7];
            for ($left = (int)$r['qty']; $left > 0; $left -= $stack) {
                $this->db->run('INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)',
                    [$actor, $this->freeSlot($actor), $r['item_id'], min($left, $stack)]);
            }
        }
        $this->db->pdo->commit();
    }

    public function free(int $actor): int
    {
        return self::SLOTS - (int)$this->db->run('SELECT (SELECT COUNT(*) FROM items WHERE actor_id=? AND slot>=30) + (SELECT COUNT(*) FROM pets WHERE actor_id=? AND slot>=30)',
            [$actor, $actor])->fetchColumn();
    }

    /** @return bool false bila tas penuh */
    public function add(int $actor, int $id, int $count): bool
    {
        $st = $this->db->run('SELECT slot FROM items WHERE actor_id=? AND item_id=? AND qty+CAST(? AS INTEGER)<=CAST(? AS INTEGER) ORDER BY slot LIMIT 1',
            [$actor, $id, $count, Data::$goods[$id][7]]);
        $slot = $st->fetchColumn();
        if ($slot !== false) {
            $this->db->run('UPDATE items SET qty=qty+? WHERE actor_id=? AND slot=?', [$count, $actor, $slot]);
            return true;
        }
        $free = $this->freeSlot($actor);
        if ($free === null) {
            return false;
        }
        $this->db->run('INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)', [$actor, $free, $id, $count]);
        return true;
    }

    public function remove(int $actor, int $slot, int $count): bool
    {
        $r = $this->row($actor, $slot);
        if (!$r || $count < 1 || $count > $r['qty']) {
            return false;
        }
        if ($count === (int)$r['qty']) {
            $this->db->run('DELETE FROM items WHERE actor_id=? AND slot=?', [$actor, $slot]);
        } else {
            $this->db->run('UPDATE items SET qty=qty-? WHERE actor_id=? AND slot=?', [$count, $actor, $slot]);
        }
        return true;
    }
}
