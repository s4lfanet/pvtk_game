<?php
declare(strict_types=1);

/** Barang dan tas. Aturan slot meniru klien (core/PlayerBag.java): tumpuk dulu, lalu slot kosong terkecil. */
final class Items
{
    public const SHOP_ID = 1;
    private const FIRST_SLOT = 30;   // PlayerBag.BAG_START
    private const SLOTS = 20;
    private const STACK = 99;
    private const TYPE_USE = 27;     // ITEM_TYPE_ANYTIME_USE

    public const PET_EGG = 109;      // power telur pet; nilainya = jenis di Pets
    public const FALCON_EGG = 30100; // ID, ikon, dan kualitas asli dari APK

    // id => [nama, keterangan, ikon, harga (silver), power (49=HP, 51=MP), nilai, kualitas, tumpukan]
    public const CATALOG = [
        1 => ['Ramuan HP Kecil', 'Memulihkan 100 HP', 1, 10, 49, 100, 0, self::STACK],
        2 => ['Ramuan HP Besar', 'Memulihkan 300 HP', 2, 30, 49, 300, 0, self::STACK],
        3 => ['Ramuan MP', 'Memulihkan 80 MP', 3, 16, 51, 80, 0, self::STACK],
        self::FALCON_EGG => ['新手猎鹰蛋 Telur Elang', 'Gunakan untuk menetaskan elang yang ikut bertarung.', 7, 0, self::PET_EGG, 1, 3, 1],
    ];
    public const SHOP = [1, 2, 3];   // yang dijual pedagang

    public function __construct(private Database $db, public readonly Pets $pets) {}

    /** Item.fromBytesAtts2 untuk barang pakai (kelas 4). */
    private static function writeAttributes(Packet $p, int $id): void
    {
        [$name, $info, $icon, $price, $power, $value, $grade, $stack] = Data::$item[$id];
        $p->wByte(self::TYPE_USE)->wShort($id)->wStr($name)->wByte($icon)->wStr($info)
            ->wByte($grade)->wByte(0)->wByte($stack)          // grade, ikat, tumpukan
            ->wByte(1)->wShort(0)->wByte(0)                   // reqLv, masa berlaku, durabilitas
            ->wInt(intdiv($price, 4))->wByte(0)->wByte(0)     // harga jual, ronde, area
            ->wByte($power)->wShort($value)->wByte(0)->wShort(0)
            ->wByte(0);                                       // syarat VIP
    }

    public static function writeShop(Packet $p): void
    {
        $sold = array_filter(Data::$item, static fn($i) => $i[8]);
        $p->wByte(0)->wByte(count($sold));            // hasil, jumlah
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
        $p->wShort($count)->wShort(0)->wByte(0)->wByte(0)->wShort(0)->wShort($slot)->wByte(0);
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

    /** @return bool false bila tas penuh */
    public function add(int $actor, int $id, int $count): bool
    {
        $st = $this->db->run('SELECT slot FROM items WHERE actor_id=? AND item_id=? AND qty+?<=? ORDER BY slot LIMIT 1',
            [$actor, $id, $count, Data::$item[$id][7]]);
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
