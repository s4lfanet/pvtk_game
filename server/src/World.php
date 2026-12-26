<?php
declare(strict_types=1);

/** Data dunia yang dikirim ke klien. Format mengikuti parser di APK. */
final class World
{
    public const MAP_ID = 1;
    public const SIZE = 20;                 // 20x20 tile @24px
    private const IMG_GRASS = 444;          // ID gambar di /map/1.pd
    private const IMG_STONE = 162;

    /** Byte peta untuk GameMap.fromBytes (di-gzip). */
    public static function map(): string
    {
        $name = 'Desa Awal';
        $b = pack('n', strlen($name)) . $name;              // DataInputStream.readUTF
        $b .= pack('C2', self::SIZE, self::SIZE);           // kolom, baris
        $b .= pack('C', 2) . pack('nC', self::IMG_GRASS, 0) . pack('nC', self::IMG_STONE, 0);
        $b .= pack('C2', 8, 2);                             // 8 tile, 2 tileset
        $b .= pack('C4', 0, 0, 2, 2) . pack('C4', 1, 0, 2, 2); // gambar, transform, kolom, baris
        $b .= pack('C', 0);                                 // tanpa data tabrakan: semua bisa dilewati
        $b .= pack('C', 2);                                 // 2 layer
        $b .= pack('C', 2);                                 // layer tile
        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                $path = $x === 9 || $x === 10 || $y === 9 || $y === 10;
                $b .= pack('C', ($path ? 4 : 0) + ($y % 2) * 2 + ($x % 2));
            }
        }
        $b .= pack('C', 4) . pack('C', 0) . pack('n', 0);   // layer pemain, tanpa objek
        return gzencode($b);
    }

    private static function bytes(Packet $p, string $data): void
    {
        $p->wRaw(substr(pack('N', strlen($data)), 1) . $data);
    }

    /** Balasan masuk dunia: blok detail pemain(2), item(16), skill(32), peta(256). */
    public static function enter(Packet $out, array $a, Items $items): void
    {
        $out->wInt(self::MAP_ID)->wByte((int)$a['gx'])->wByte((int)$a['gy'])->wInt(2 | 16 | 32 | 256);
        self::player($out, $a);

        $items->writeBag($out, (int)$a['id']);
        $out->wShort(0);   // skill

        self::bytes($out, self::map());
        $out->wStr('Desa Awal')->wStr('')->wByte(0); // nama, tip, cuaca
    }

    /** Blok detail pemain; HP/MP selalu penuh. */
    public static function player(Packet $out, array $a): void
    {
        // --- Player.fromBytes ---
        $out->wInt((int)$a['id'])->wStr($a['name'])->wStr('')->wStr('')
            ->wByte((int)$a['sex'])->wByte((int)$a['race'])->wByte((int)$a['job'])
            ->wByte((int)$a['level'])->wByte(0)->wInt(0)->wInt(0)        // level2, exp2, expMax2
            ->wInt((int)$a['icon1'])->wInt((int)$a['icon2'])->wInt((int)$a['icon3'])
            ->wInt(0)->wInt(0)->wByte(0)                                 // setting, status, mode
            ->wInt(-1)                                                   // tanpa negara
            ->wInt((int)$a['exp'])->wInt(Stats::expMax((int)$a['level']))
            ->wInt(Stats::hpMax($a))->wInt(Stats::mpMax($a))
            ->wShort(0)->wInt(0);                                        // cp, sp
        foreach (Stats::attributes((int)$a['job']) as $value) {
            $out->wShort($value);                                        // str con agi int wis
        }
        $out->wInt(0)->wInt(0)->wInt((int)$a['money'])->wByte(20)->wByte(0); // uang x3, slot tas, gudang
        for ($i = 0; $i < 5; $i++) {
            $out->wInt(0);                                               // honor, city, kill, pk menang/kalah
        }
        $out->wByte(0)->wInt(-1)->wStr('')->wStr('');                    // master, pasangan, helpCountry, lovePlayer
        for ($i = 0; $i < 10; $i++) {
            $out->wInt(0);                                               // poin dan ignore_*
        }
        $out->wByte(0)->wByte(0)->wByte(0)                               // vip
            ->wByte(0)->wShort(0)                                        // auto skill
            ->wByte(0)                                                   // item set
            ->wByte(0)->wShort(0)->wByte(0)->wShort(0)->wByte(0)->wShort(0) // power, gelar
            ->wByte(0)->wInt(0);                                         // negara, enchant
        // --- pet, mercenary, notifikasi surat ---
        $out->wByte(-1)->wByte(0)->wByte(0);
    }
}
