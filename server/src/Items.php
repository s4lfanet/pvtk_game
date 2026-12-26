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

    // id => [nama, keterangan, ikon, harga (silver), power (49=HP, 51=MP), nilai]
    public const CATALOG = [
        1 => ['Ramuan HP Kecil', 'Memulihkan 100 HP', 1, 10, 49, 100],
        2 => ['Ramuan HP Besar', 'Memulihkan 300 HP', 2, 30, 49, 300],
        3 => ['Ramuan MP', 'Memulihkan 80 MP', 3, 16, 51, 80],
    ];

    public function __construct(private Database $db) {}

    /** Item.fromBytesAtts2 untuk barang pakai (kelas 4). */
    private static function writeAttributes(Packet $p, int $id): void
    {
        [$name, $info, $icon, $price, $power, $value] = self::CATALOG[$id];
        $p->wByte(self::TYPE_USE)->wShort($id)->wStr($name)->wByte($icon)->wStr($info)
            ->wByte(0)->wByte(0)->wByte(self::STACK)          // grade, ikat, tumpukan
            ->wByte(1)->wShort(0)->wByte(0)                   // reqLv, masa berlaku, durabilitas
            ->wInt(intdiv($price, 4))->wByte(0)->wByte(0)     // harga jual, ronde, area
            ->wByte($power)->wShort($value)->wByte(0)->wShort(0)
            ->wByte(0);                                       // syarat VIP
    }

    public static function writeShop(Packet $p): void
    {
        $p->wByte(0)->wByte(count(self::CATALOG));            // hasil, jumlah
        foreach (self::CATALOG as $id => $item) {
            self::writeAttributes($p, $id);
            $p->wInt(0)->wInt(0)->wInt($item[3])              // harga: hanya silver
                ->wByte(0)->wShort(0)->wShort(0)->wByte(0);   // status, maxBuy, allCount, label
        }
    }

    /** Daftar isi tas untuk blok data 16. */
    public function writeBag(Packet $p, int $actor): void
    {
        $rows = $this->db->run('SELECT * FROM items WHERE actor_id=? ORDER BY slot', [$actor])->fetchAll();
        $p->wShort(count($rows));
        foreach ($rows as $r) {
            $p->wShort((int)$r['qty'])->wShort(0)->wByte(0)->wByte(0)->wShort(0)
                ->wShort((int)$r['slot'])->wByte(0);
            self::writeAttributes($p, (int)$r['item_id']);
        }
    }

    public function row(int $actor, int $slot): ?array
    {
        return $this->db->run('SELECT * FROM items WHERE actor_id=? AND slot=?', [$actor, $slot])->fetch() ?: null;
    }

    /** @return bool false bila tas penuh */
    public function add(int $actor, int $id, int $count): bool
    {
        $st = $this->db->run('SELECT slot FROM items WHERE actor_id=? AND item_id=? AND qty+?<=? ORDER BY slot LIMIT 1',
            [$actor, $id, $count, self::STACK]);
        $slot = $st->fetchColumn();
        if ($slot !== false) {
            $this->db->run('UPDATE items SET qty=qty+? WHERE actor_id=? AND slot=?', [$count, $actor, $slot]);
            return true;
        }
        $used = $this->db->run('SELECT slot FROM items WHERE actor_id=?', [$actor])->fetchAll(PDO::FETCH_COLUMN);
        for ($s = self::FIRST_SLOT; $s < self::FIRST_SLOT + self::SLOTS; $s++) {
            if (!in_array($s, array_map('intval', $used), true)) {
                $this->db->run('INSERT INTO items(actor_id,slot,item_id,qty) VALUES(?,?,?,?)', [$actor, $s, $id, $count]);
                return true;
            }
        }
        return false;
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
