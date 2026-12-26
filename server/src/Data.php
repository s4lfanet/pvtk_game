<?php
declare(strict_types=1);

/**
 * Data permainan yang bisa diatur dari panel admin. Isi bawaan berasal dari konstanta di tiap kelas;
 * perubahan disimpan di tabel game_data (satu baris JSON per entri) dan menimpa bawaan.
 */
final class Data
{
    public const KINDS = ['item', 'equip', 'monster', 'group', 'spawn', 'npc', 'quest', 'skill', 'dungeon', 'pet', 'petskill'];
    public const DUNGEON_FROM = 100, DUNGEON_TO = 139;      // ID peta dungeon

    public const HIGH_LEVEL = 30;                           // mulai level ini EXP memakai pengali sendiri

    public static array $item = [];      // id => [nama, info, ikon, harga, power, nilai, kualitas, tumpukan, dijual]
    public static array $equip = [];     // id => lihat konstanta di Gear
    public static array $goods = [];     // semua barang: $item + $equip dalam bentuk $item
    public static array $monster = [];   // id => [nama, sprite (negatif = manusia), level, hp, atkMin, atkMax, exp, silver, jatuhan (-1 acak), peluang %]
    public static array $group = [];     // id => [monster, jumlah, pembantu]
    public static array $spawn = [];     // peta => [[grup, x, y], ...]
    public static array $npc = [];       // id => [peta, nama, x, y, tipe, ucapan]
    public static array $quest = [];     // id => [judul .. silver, buruan[], hadiah barang, syarat, faksi (0 semua, 1 Barat, 2 Timur), perlengkapan[], level minimum]
    public static array $skill = [];     // id => [nama, info, level, efek, nilai, tambahan, [jenis, sasaran, MP, animasi]|null, job]
    public static array $dungeon = [];   // peta => [nama, level, jatah harian, bonus EXP %, tema peta, aktif, [[grup, x, y], ...]]
    public static array $pet = [];       // jenis pet; lihat Pets::SPECIES
    public static array $petskill = [];  // lihat Pets::SKILLS
    public static array $settings = [];

    private const SETTINGS = ['exp' => '100', 'exp_high' => '300', 'silver' => '100', 'notice' => '', 'register' => '', 'version' => '0'];
    private const ADDED = ['monster' => [8 => 0, 9 => 0], 'quest' => [12 => [], 13 => 1], 'petskill' => [8 => 0]];   // kolom yang ditambahkan belakangan
    private static float $checked = 0.0;

    /** @return array<string,array> isi bawaan */
    public static function defaults(): array
    {
        $item = [];
        foreach (Items::CATALOG as $id => $i) {
            $item[$id] = [...$i, in_array($id, Items::GENERAL, true) ? 1 : ($id === Items::FALCON_EGG ? 0 : Items::PET_SHOP)];
        }
        $monster = array_map(static fn($m, $id) => [...array_replace($m, [1 => $m[1] ?: -$id]), ...(Monsters::DROPS[$id] ?? [0, 0])], Monsters::TYPES, array_keys(Monsters::TYPES));
        $group = [];
        foreach (Monsters::GROUPS as $id => [$type, $positions]) {
            $group[$id] = [$type, count($positions), Monsters::HELPERS[$id] ?? 0];
        }
        $quest = [];
        foreach (Quests::LIST as $id => $q) {
            $hunt = $q[8] ?? [];
            $quest[$id] = [...array_slice($q, 0, 8), $hunt && !is_array($hunt[0]) ? [$hunt] : $hunt, $q[9] ?? 0, Quests::PREV[$id],
                in_array($id, Quests::WEST, true) ? 1 : (in_array($id, Quests::EAST, true) ? 2 : 0), Quests::GEAR[$id] ?? [], 1];
        }
        $skill = [];
        foreach (Skills::SHOPS as $job => $list) {
            foreach ($list as $id => $s) {
                $skill[$id] = [...$s, $job];
            }
        }
        return Library::extend(['item' => $item, 'equip' => Gear::defaults(), 'monster' => array_combine(array_keys(Monsters::TYPES), $monster), 'group' => $group,
            'spawn' => Monsters::SPAWNS, 'npc' => Monsters::PEOPLE, 'quest' => $quest, 'skill' => $skill, 'dungeon' => [], 'pet' => Pets::SPECIES, 'petskill' => Pets::SKILLS]);
    }

    public static function load(Database $db): void
    {
        $all = self::defaults();
        foreach ($db->run('SELECT kind, id, json FROM game_data ORDER BY id')->fetchAll() as $r) {
            $value = json_decode($r['json'], true);
            if (isset($all[$r['kind']]) && is_array($value)) {
                $all[$r['kind']][(int)$r['id']] = $value + (self::ADDED[$r['kind']] ?? []);
            }
        }
        foreach (self::KINDS as $kind) {
            self::$$kind = $all[$kind];
        }
        self::$goods = self::$item;
        foreach (self::$equip as $id => $g) {
            self::$goods[$id] = [$g[Gear::NAME], '', $g[Gear::ICON], $g[Gear::PRICE], 0, 0, $g[Gear::GRADE], 1,
                $g[Gear::SOLD] ? (Gear::isWeapon($g[Gear::TYPE]) || $g[Gear::TYPE] === Gear::MOUNT ? Gear::WEAPON_SHOP : Gear::ARMOR_SHOP) : 0];
        }
        self::$settings = array_column($db->run('SELECT k, v FROM settings')->fetchAll(), 'v', 'k') + self::SETTINGS;
    }

    /** Dipanggil tiap paket: muat ulang bila panel mengubah data (diperiksa paling sering tiap 2 detik). */
    public static function refresh(Database $db): void
    {
        if (microtime(true) - self::$checked < 2) {
            return;
        }
        self::$checked = microtime(true);
        $version = $db->run("SELECT v FROM settings WHERE k='version'")->fetchColumn();
        if (($version === false ? '0' : $version) !== (self::$settings['version'] ?? null)) {
            self::load($db);
        }
    }

    public static function set(Database $db, string $key, string $value): void
    {
        $db->run('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$key, $value]);
    }

    /** Tandai data berubah supaya server memuat ulang. */
    public static function touch(Database $db): void
    {
        $db->run("INSERT INTO settings(k,v) VALUES('version','1') ON CONFLICT(k) DO UPDATE SET v=CAST(v AS INTEGER)+1");
    }

    /** EXP dengan pengali level atas. */
    public static function highExp(int $exp, int $level): int
    {
        return $level >= self::HIGH_LEVEL ? self::percent('exp_high', $exp) : $exp;
    }

    public static function percent(string $key, int $value): int
    {
        return intdiv($value * (int)self::$settings[$key], 100);
    }

    public static function isDungeon(int $map): bool
    {
        return isset(self::$dungeon[$map]) && self::$dungeon[$map][5];
    }

    /** @return list<array{int,int,int}> monster di sebuah peta */
    public static function spawns(int $map): array
    {
        return self::$spawn[$map] ?? (self::isDungeon($map) ? self::$dungeon[$map][6] : []);
    }

    /** Periksa seluruh data yang sedang dimuat. @return string|null pesan kesalahan pertama */
    public static function problem(Database $db): ?string
    {
        foreach (self::$item as $id => $i) {
            if ($i[4] === Items::PET_EGG && !Pets::exists($i[5])) {
                return "Barang $id: untuk telur, kolom nilai harus berisi nomor jenis pet yang ada.";
            }
            if ($i[8] && $i[3] < 1) {
                return "Barang $id: harga harus lebih dari 0 kalau dijual di toko.";
            }
        }
        foreach ($db->run('SELECT DISTINCT item_id FROM items')->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if (!isset(self::$goods[$id])) {
                return "Barang $id masih dimiliki pemain, jadi belum bisa dihapus.";
            }
        }
        foreach ($db->run('SELECT DISTINCT species FROM pets')->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if (!isset(self::$pet[$id])) {
                return "Jenis pet $id masih dimiliki pemain, jadi belum bisa dihapus.";
            }
        }
        foreach (self::$pet as $id => $p) {
            if (array_diff($p[Pets::SKILL], array_keys(self::$petskill))) {
                return "Jenis pet $id memakai skill yang tidak ada.";
            }
        }
        foreach (self::$equip as $id => $g) {
            if (isset(self::$item[$id])) {
                return "Nomor $id dipakai barang dan perlengkapan sekaligus.";
            }
            if ($g[Gear::ATK_MIN] > $g[Gear::ATK_MAX]) {
                return "Perlengkapan $id: serangan minimum lebih besar daripada maksimum.";
            }
            if ($g[Gear::SOLD] && $g[Gear::PRICE] < 1) {
                return "Perlengkapan $id: harga harus lebih dari 0 kalau dijual.";
            }
        }
        foreach ([1, 2, 3, 4] as $job) {
            foreach ([Items::SHOP_ID, Gear::WEAPON_SHOP, Gear::ARMOR_SHOP, Items::PET_SHOP] as $shop) {
                if (count(Items::sold($shop, $job)) > 120) {
                    return 'Terlalu banyak barang di satu toko (maksimum 120 untuk tiap kelas).';
                }
            }
        }
        foreach (self::$monster as $id => $m) {
            if ($m[8] > 0 && !isset(self::$goods[$m[8]])) {
                return "Monster $id menjatuhkan barang yang tidak ada.";
            }
            if ($m[4] > $m[5]) {
                return "Monster $id: serangan minimum lebih besar daripada maksimum.";
            }
        }
        foreach (self::$group as $id => [$monster, , $helper]) {
            if (!isset(self::$monster[$monster]) || ($helper && !isset(Monsters::FIGHTERS[$helper]))) {
                return "Kelompok $id memakai monster atau pembantu yang tidak ada.";
            }
        }
        $places = [];
        foreach (array_keys(World::NAMES) as $map) {
            $places[$map] = [World::NAMES[$map], $map === World::VILLAGE ? 5 : 19];
        }
        foreach (self::$dungeon as $map => $d) {
            $places[$map] = [$d[0], 40];
        }
        foreach ($places as $map => [$name, $max]) {
            $list = self::$spawn[$map] ?? self::$dungeon[$map][6] ?? [];
            if (count($list) > $max) {
                return "$name: maksimum $max kelompok monster.";
            }
            foreach ($list as [$group, $x, $y]) {
                if (!isset(self::$group[$group])) {
                    return "$name memakai kelompok $group yang tidak ada.";
                }
                if (World::blocked($map, $x, $y)) {
                    return "$name: titik ($x, $y) terhalang, pilih kotak lain.";
                }
            }
        }
        foreach (self::$npc as $id => $n) {
            if (World::blocked($n[0], $n[2], $n[3])) {
                return "NPC {$n[1]}: titik ($n[2], $n[3]) terhalang.";
            }
        }
        $people = Quests::people();
        foreach (self::$quest as $id => $q) {
            if (!in_array($q[1], $people, true) || !in_array($q[2], $people, true)) {
                return "Quest $id: NPC pemberi atau tujuan tidak ada.";
            }
            foreach ($q[8] as [$monster]) {
                if (!isset(self::$monster[$monster])) {
                    return "Quest $id memburu monster yang tidak ada.";
                }
            }
            if (array_diff(array_filter([$q[9], ...$q[12]]), array_keys(self::$goods))) {
                return "Quest $id memberi barang yang tidak ada.";
            }
            if ($q[11]) {                                     // NPC dan syarat harus bisa dicapai faksinya
                foreach ([$q[1], $q[2]] as $npc) {
                    if (!World::allowed(self::$npc[$npc][0], $q[11] === 2)) {
                        return "Quest $id: NPC-nya berada di peta faksi lain.";
                    }
                }
            } elseif (array_filter([$q[1], $q[2]], static fn($npc) => self::$npc[$npc][0] !== World::VILLAGE)) {
                return "Quest $id untuk semua faksi, jadi NPC-nya harus di desa.";
            }
            for ($seen = [], $at = $id; $at; $at = self::$quest[$at][10]) {
                if (isset($seen[$at]) || !isset(self::$quest[$at])) {
                    return "Quest $id: syarat quest sebelumnya berputar atau tidak ada.";
                }
                $faction = self::$quest[$at][11];
                if ($faction && $faction !== $q[11]) {
                    return "Quest $id: syaratnya quest milik faksi lain.";
                }
                $seen[$at] = true;
            }
        }
        foreach (array_count_values(array_column(self::$skill, 7)) as $count) {
            if ($count > 40) {
                return 'Maksimum 40 skill per kelas.';
            }
        }
        return null;
    }
}
