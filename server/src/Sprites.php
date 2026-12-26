<?php
declare(strict_types=1);

/**
 * Penampilan warga. Klien meminta sprite ber-ID >= 4000 ke server (10520); server menjawab
 * susunan potongan gambar saja. Gambarnya sendiri (rambut, baju, topi) sudah ada di APK.
 */
final class Sprites
{
    public const BASE = 4000;                // ID sprite = BASE + ID NPC
    public const ENEMY = 4100;               // musuh manusia: ENEMY + ID monster

    // ID NPC => [perempuan?, rambut, baju, topi (0 = tanpa)]; celana selalu baju + 1000
    private const LOOKS = [
        6 => [false, 73, 6105, 0],           // Trưởng Thôn: rambut putih
        7 => [true, 77, 6013, 0],            // Vân Thường
        8 => [true, 61, 6093, 0],            // Tiểu Duyệt
        9 => [false, 57, 6113, 0],           // Chàng Sầu
        10 => [false, 49, 6065, 0],          // Penjaga Sumur
        11 => [true, 101, 6077, 0],          // Pedagang
        12 => [true, 37, 6061, 0],           // Hiên Tỷ
        13 => [false, 1, 6033, 10089],       // Đông Hải
        14 => [false, 89, 6169, 0],          // Thầy Hiệp Khách
        15 => [true, 21, 6109, 0],           // Thầy Tu Chân
        16 => [false, 9, 6121, 0],           // Thầy Chiến Sĩ
        17 => [false, 33, 6177, 10101],      // Thầy Pháp Sư
        20 => [false, 1, 6249, 10001],       // Quân Ca
        21 => [true, 45, 6237, 0],           // Trân Ni
        22 => [true, 101, 6077, 0],
        23 => [false, 1, 6233, 10029],       // Penjaga Gerbang
        30 => [true, 29, 6085, 0],           // Tử Yên
        31 => [false, 73, 6153, 0],          // Trưởng Lão
        32 => [false, 113, 6089, 0],         // Nghiêm Phong
        33 => [false, 17, 6025, 0],          // Hàn Tùng
        34 => [true, 101, 6077, 0],
        24 => [false, 1, 6233, 10029], 18 => [false, 1, 6249, 10029], 19 => [false, 9, 6065, 0], 25 => [true, 21, 6093, 0], 26 => [true, 37, 6109, 0], 27 => [false, 17, 6073, 0], 28 => [false, 113, 6057, 0], 60 => [false, 1, 6249, 10029],
        35 => [false, 17, 6169, 0], 36 => [false, 17, 6169, 0], 53 => [false, 17, 6169, 0],   // murid Shushan
        40 => [false, 73, 6105, 0],          // Lôi Ân Trưởng Lão
        41 => [true, 77, 6093, 0],           // Thủy Nhã
        42 => [true, 101, 6077, 0], 52 => [true, 101, 6077, 0],
        43 => [false, 1, 6233, 10029],
        50 => [false, 57, 6025, 0],          // Nghiêm Nhân Anh
        51 => [false, 89, 6153, 0],          // Lí Văn Diễn
        // musuh manusia (100 + ID monster)
        107 => [false, 113, 6113, 0], 108 => [false, 49, 6121, 10001], 109 => [false, 57, 6121, 0],
        133 => [false, 33, 6177, 10101], 134 => [false, 113, 6113, 10089],
        140 => [false, 49, 6121, 10001], 141 => [false, 57, 6121, 0], 142 => [false, 113, 6113, 0], 143 => [false, 33, 6177, 0],
        144 => [false, 9, 6249, 0], 145 => [false, 9, 6121, 0], 146 => [true, 29, 6085, 0], 147 => [false, 73, 6249, 10001],
        148 => [false, 1, 6033, 10089], 149 => [true, 45, 6237, 0],
    ];

    // potongan: [jenis, nomor potongan, x, y]; urutan = urutan gambar
    private const MALE = [['bayang', 0, 0, -6], ['sepatu', 1, -6, -13], ['sepatu', 2, 4, -12], ['tangan', 4, -9, -30],
        ['celana', 0, -3, -24], ['baju', 0, -2, -36], ['tangan', 3, 7, -28], ['muka', 0, -2, -50], ['rambut', 0, -2, -51], ['topi', 0, -1, -57]];
    private const FEMALE = [['bayang', 0, -1, -7], ['tangan', 4, -8, -26], ['sepatu', 0, -5, -16], ['sepatu', 1, 2, -12],
        ['celana', 0, -1, -23], ['baju', 0, -3, -33], ['muka', 0, -1, -47], ['rambut', 0, 0, -47], ['tangan', 3, 6, -27], ['topi', 0, 0, -53]];
    private const STILL = ['bayang', 'sepatu', 'celana'];   // tidak ikut bergerak saat bernapas

    public static function has(int $npc): bool
    {
        return isset(self::LOOKS[$npc]);
    }

    /** Format GameSprite.fromBytes: daftar gambar, 2 frame, animasi 0 (diam) dan 2 (jalan). */
    public static function data(int $npc): string
    {
        [$female, $hair, $clothes, $hat] = self::LOOKS[$npc];
        $images = ['bayang' => 11001, 'sepatu' => $female ? 3005 : 3001, 'tangan' => $female ? 2005 : 2001,
            'celana' => $clothes + 1000, 'baju' => $clothes, 'muka' => $female ? 1005 : 1001, 'rambut' => $hair];
        if ($hat) {
            $images['topi'] = $hat;
        }
        $index = array_flip(array_keys($images));
        $b = pack('C', count($images));
        foreach ($images as $kind => $id) {
            $b .= pack('Cn', $index[$kind], $id);
        }
        $parts = array_filter($female ? self::FEMALE : self::MALE, static fn($p) => isset($images[$p[0]]));
        $b .= pack('C', 2);
        foreach ([0, 1] as $breath) {
            $b .= pack('C', count($parts));
            foreach ($parts as [$kind, $piece, $x, $y]) {
                $b .= pack('C2c2C', $index[$kind], $piece, $x, $y + (in_array($kind, self::STILL, true) ? 0 : $breath), 0);
            }
        }
        $b .= pack('C', 2);
        foreach ([0, 2] as $animation) {
            $b .= pack('C4', 2, 0, $animation, 0xFF) . pack('C4', 0, 5, 1, 5);
        }
        return $b;
    }

    /** Balasan 10520. */
    public static function reply(Packet $p): Packet
    {
        $found = [];
        for ($n = $p->byte(); $n > 0; $n--) {
            $id = $p->short();
            if (self::has($id - self::BASE)) {
                $found[$id] = self::data($id - self::BASE);
            }
        }
        $b = pack('C', count($found));
        foreach ($found as $id => $data) {
            $b .= pack('n2', $id, strlen($data)) . $data;
        }
        $out = (new Packet(10520))->wByte(0);        // 0 = format biasa
        World::bytes($out, gzencode($b . "\0"));     // tanpa gambar tambahan
        return $out;
    }
}
