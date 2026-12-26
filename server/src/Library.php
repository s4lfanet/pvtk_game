<?php
declare(strict_types=1);

/**
 * Paket data lanjutan (Lv 9-50). Dari teks APK: nama dan pasangan monster, jumlah buruan, EXP dan silver quest, nama dan sebagian besar ID
 * perlengkapan, nama dan ID skill Warrior, Mage, dan pet. Dari versi Cina: urutan dan level dungeon.
 * Buatan sendiri: kekuatan monster dan skill, letak monster, bentuk peta, kalimat, harga.
 */
final class Library
{
    private const MOB = 0, ELITE = 1, BOSS = 2;

    // id => [nama, sprite (negatif = manusia), level, golongan]; kelompoknya memakai nomor yang sama
    private const FOES = [
        70 => ['行尸 Mayat Pengembara', 509, 9, self::MOB], 71 => ['恐惧骷髅 Tengkorak Mengerikan', 510, 10, self::MOB],
        72 => ['腐化巫师 Penyihir Busuk', -33, 11, self::ELITE], 73 => ['食人魔将军 Jenderal Ogre', 547, 12, self::BOSS], 74 => ['邪灵教主 Pemimpin Xieling', 536, 13, self::BOSS],
        75 => ['魔恶僧 Biksu Iblis', -43, 9, self::MOB], 76 => ['魔刺客 Pembunuh Iblis', -34, 9, self::MOB], 77 => ['白日子 Bai Rizi', -47, 11, self::BOSS],
        78 => ['魔剑客 Pendekar Pedang Iblis', -41, 11, self::MOB], 79 => ['魔教教主 Pemimpin Mojiao', 539, 13, self::BOSS],
        80 => ['驯狼 Serigala Jinak', 527, 14, self::MOB], 81 => ['山贼哨兵 Bandit Pengintai', 514, 14, self::MOB], 82 => ['巡逻山贼 Bandit Patroli', -41, 15, self::MOB],
        83 => ['刀枪 Dao Qiang', -40, 15, self::MOB], 84 => ['黑胡子山贼 Bandit Janggut Hitam', -44, 15, self::MOB],
        85 => ['精英刀枪 Dao Qiang Elit', -47, 16, self::ELITE], 86 => ['山贼首领 Pemimpin Bandit', -44, 17, self::BOSS],
        87 => ['骷髅射手 Tengkorak Pemanah', 509, 19, self::MOB], 88 => ['无头骷髅 Tengkorak Tanpa Kepala', 510, 20, self::MOB],
        89 => ['骷髅刽子手 Tengkorak Algojo', 510, 21, self::MOB], 91 => ['墓地守将 Jenderal Penjaga Makam', 518, 21, self::BOSS], 92 => ['骷髅王 Raja Tengkorak', 502, 22, self::BOSS],
        93 => ['魔鹰 Elang Iblis', 516, 22, self::MOB], 94 => ['鹰人 Manusia Elang', 503, 23, self::MOB], 95 => ['恶魔法师 Empu Iblis', 536, 24, self::ELITE],
        96 => ['魔尊 Mo Zun', 518, 25, self::BOSS], 97 => ['蛮妖王 Raja Barbar', 547, 26, self::BOSS],
        100 => ['使徒 Rasul', -43, 26, self::MOB], 101 => ['使魔 Hantu Pelayan', 525, 25, self::MOB], 102 => ['守墓者 Penjaga Makam', 509, 26, self::ELITE],
        103 => ['毒尸 Mayat Beracun', 510, 27, self::MOB], 105 => ['飞头蛮 Kepala Terbang', 534, 27, self::MOB], 106 => ['使徒小将 Perwira Rasul', -47, 28, self::BOSS],
        107 => ['利刃 Li Ren', 520, 29, self::BOSS], 108 => ['梦魇 Mimpi Buruk', 540, 30, self::BOSS],
        110 => ['雪狼 Serigala Salju', 535, 30, self::MOB], 111 => ['斧骷髅 Tengkorak Kapak', 509, 31, self::MOB], 112 => ['冰元素 Elemen Es', 525, 31, self::MOB],
        114 => ['骷髅法师 Tengkorak Penyihir', 536, 32, self::BOSS], 116 => ['蛇发妖 Siluman Rambut Ular', 529, 33, self::BOSS],
        120 => ['绿皮短刀 Golok Kulit Hijau', 508, 35, self::MOB], 121 => ['牛头怪 Kepala Kerbau', 531, 36, self::MOB], 122 => ['火灵 Arwah Api', 537, 36, self::MOB],
        113 => ['亡灵骷髅 Tengkorak Arwah', 510, 35, self::MOB], 123 => ['炎魔 Iblis Api', 504, 37, self::BOSS], 124 => ['火龙 Naga Api', 528, 38, self::BOSS],
        130 => ['沙漠游骑兵 Penunggang Gurun', -40, 40, self::MOB], 131 => ['女游骑兵 Penunggang Wanita', -46, 40, self::MOB], 132 => ['游牧民 Pengembara Gurun', -44, 41, self::MOB],
        133 => ['饥饿的秃鹫 Burung Bangkai Lapar', 516, 40, self::MOB], 135 => ['翼狮 Singa Bersayap', 532, 41, self::MOB], 136 => ['游骑将军 Jenderal Penunggang', 543, 43, self::BOSS],
        140 => ['亡灵射手 Pemanah Arwah', -42, 45, self::MOB], 141 => ['地灵恶魔 Iblis Bumi', 512, 45, self::MOB], 143 => ['翼族 Suku Bersayap', 520, 46, self::MOB],
        144 => ['恶魔利刃 Li Ren Iblis', 526, 48, self::BOSS],
        150 => ['黑鬼 Setan Hitam', 518, 50, self::MOB], 151 => ['业火 Api Karma', 537, 50, self::MOB], 152 => ['熔岩狮 Singa Lava', 540, 51, self::MOB],
        153 => ['黑鬼指挥官 Komandan Setan Hitam', 518, 51, self::ELITE], 154 => ['冥界腐狮 Singa Busuk Neraka', 532, 52, self::ELITE], 155 => ['米拉 Mila', 529, 52, self::ELITE],
        156 => ['黑鬼王 Raja Setan Hitam', 539, 54, self::BOSS],
    ];

    // titik yang bisa diinjak di tiap bentuk peta; yang pertama untuk bos
    private const SPOTS = [
        World::GATE => [[13, 32], [7, 9], [19, 9], [9, 15], [18, 17], [5, 19], [23, 12], [6, 32], [13, 26], [17, 23], [4, 12], [21, 28]],
        World::HALL => [[14, 31], [7, 22], [20, 22], [12, 18], [8, 29], [19, 29], [6, 17], [21, 17], [14, 26], [5, 24], [22, 24], [13, 22]],
        World::SQUARE => [[13, 30], [9, 11], [18, 11], [13, 16], [9, 24], [18, 24], [6, 14], [21, 14], [13, 26], [9, 29], [18, 29], [22, 12], [13, 20]],
        World::FOREST => [[13, 30], [7, 11], [19, 13], [15, 18], [8, 23], [17, 25], [20, 9], [6, 16], [17, 18], [22, 19], [5, 21], [9, 28], [22, 25]],
    ];
    // peta => [nama, level, jatah harian, bonus EXP %, bentuk, aktif, [bos lalu monster lain, diulang sampai titiknya habis]]
    private const DUNGEONS = [
        100 => ['精灵之森 Hutan Peri', 15, 1, 0, World::FOREST, 1, [86, 81, 80, 82, 83, 84, 85, 60, 61, 81, 80, 82, 62]],
        101 => ['汉王古墓 Makam Raja Han', 20, 1, 0, World::SQUARE, 1, [65, 63, 64, 87, 88, 89, 63, 87, 91, 88, 89, 64, 92]],
        102 => ['月牙山 Gunung Sabit', 25, 1, 0, World::HALL, 1, [68, 66, 67, 93, 94, 95, 66, 93, 96, 94, 67, 97]],
        103 => ['封印墓地 Makam Tersegel', 27, 1, 0, World::HALL, 1, [108, 101, 100, 103, 105, 102, 101, 100, 106, 103, 105, 107]],
        104 => ['绝望冰原 Padang Es', 30, 1, 0, World::SQUARE, 1, [116, 110, 111, 112, 110, 111, 112, 110, 114, 111, 112, 110, 111]],
        105 => ['夜语森林 Hutan Bisikan Malam', 35, 1, 0, World::FOREST, 1, [124, 120, 121, 113, 122, 123, 120, 121, 113, 122, 120, 121, 113]],
        106 => ['失魂沙漠 Gurun Arwah', 40, 1, 0, World::GATE, 1, [136, 133, 130, 131, 132, 135, 133, 130, 131, 132, 135, 133]],
        107 => ['远古森林 Hutan Purba', 45, 1, 0, World::FOREST, 1, [144, 140, 141, 143, 140, 141, 143, 140, 141, 143, 140, 141, 143]],
        108 => ['黑月塔 Menara Bulan Hitam', 50, 1, 0, World::SQUARE, 1, [156, 150, 151, 152, 153, 150, 151, 152, 154, 150, 151, 152, 155]],
        110 => ['亡者之地 Tanah Arwah', 9, 0, 0, World::GATE, 1, [74, 70, 71, 70, 71, 72, 70, 71, 73, 70, 71]],
        111 => ['镇妖塔 Pagoda Penakluk Iblis', 9, 0, 0, World::SQUARE, 1, [79, 75, 76, 78, 75, 76, 78, 75, 77, 76, 78, 75, 76]],
    ];

    // id => [judul, faksi, level minimum, syarat, NPC, tawaran, buruan [monster, jumlah], EXP, silver, perlengkapan]
    private const QUESTS = [
        150 => ['Barisan Arwah', 1, 8, 25, 21, 'Mayat bangkit di Tanah Arwah dan berjalan ke arah desa. Bantai mereka bersamaku!', [[70, 18]], 1000, 1000, [2218]],
        151 => ['Arwah Bangkit Lagi', 1, 9, 150, 21, 'Biar pasukanku memecah barisan mereka, kamu habisi sisanya.', [[71, 20]], 2000, 2000, [2210]],
        152 => ['Dalang Kebusukan', 1, 9, 151, 21, 'Penyihir Busuk adalah sumber semua ini. Hentikan dia.', [[72, 1]], 2000, 1000, []],
        153 => ['[Elit] Jenderal Ogre', 1, 10, 152, 21, 'Jenderal Ogre memimpin sisa pasukan mereka. Hati-hati, pukulannya berat.', [[73, 1]], 4000, 2000, [2202]],
        154 => ['[Elit] Pertempuran Penentuan', 1, 10, 153, 21, 'Pemimpin Xieling sendiri yang turun. Akhiri perang ini!', [[74, 1]], 5000, 3000, [2226, 45005]],
        160 => ['Bantu Li Sa', 2, 8, 34, 50, 'Li Sa terkepung di Pagoda Penakluk Iblis. Tolong pukul mundur para pengepungnya.', [[75, 10], [76, 10]], 1500, 1500, [2119]],
        161 => ['Bantu Yanfeng Lagi', 2, 8, 160, 50, 'Kali ini Yanfeng yang terkepung. Sekali lagi, tolong.', [[75, 10], [76, 10]], 2000, 2500, [2151]],
        162 => ['Hutan Pedang', 2, 9, 161, 50, 'Para pendekar pedang itu terus berdatangan. Tebas mereka!', [[78, 20]], 3000, 2500, [11304]],
        163 => ['Bai Rizi', 2, 9, 162, 50, 'Hanya dengan mengalahkan Bai Rizi, sihir badai ini bisa lenyap.', [[77, 1]], 2000, 2000, [20107]],
        164 => ['[Elit] Pemimpin Mojiao', 2, 10, 163, 50, 'Pemimpin Mojiao hampir membuka segel pagoda. Hentikan dia!', [[79, 1]], 3000, 3000, [2103, 10304]],
        170 => ['[Bayaran] Penjaga Sarang', 0, 14, 0, 28, 'Bandit Pengintai dan serigalanya menjaga gerbang sarang di Hutan Peri. Buka jalan untuk pasukan.', [[81, 14], [80, 14]], 4000, 500, []],
        171 => ['[Bayaran] Bandit Patroli', 0, 14, 170, 28, 'Kalahkan bandit yang berpatroli, jangan sampai mereka memberi peringatan.', [[82, 15]], 3000, 500, []],
        172 => ['[Bayaran] Jalan ke Sarang', 0, 15, 171, 28, 'Dao Qiang dan Bandit Janggut Hitam menghadang, dipimpin Dao Qiang Elit.', [[83, 14], [84, 14], [85, 1]], 3000, 1000, []],
        173 => ['[Bayaran] Pemimpin Bandit', 0, 15, 172, 28, 'Sekarang dia tidak bisa lari lagi. Serbu!', [[86, 1]], 3000, 2500, []],
        175 => ['Tengkorak Makam', 0, 18, 0, 28, 'Makam Raja Han terbuka. Tengkoraknya mulai berkeliaran.', [[63, 20]], 2600, 800, []],
        176 => ['Lorong yang Runtuh', 0, 18, 175, 28, 'Lorong ke lantai dua runtuh. Cari jalan lain sambil menghindari pemanahnya.', [[87, 15]], 3200, 1400, []],
        177 => ['Tanpa Kepala', 0, 19, 176, 28, 'Mereka datang lagi! Pukul mundur secepatnya!', [[88, 25]], 3000, 1000, []],
        178 => ['Para Algojo', 0, 20, 177, 28, 'Jangan buang waktu. Kalau Raja Han ikut bangkit, semuanya terlambat.', [[89, 20]], 3200, 1400, []],
        179 => ['Jenderal Penjaga Makam', 0, 20, 178, 28, '"Siapa yang berani mengganggu tidurku?"', [[91, 1]], 3500, 1500, []],
        180 => ['Raja Tengkorak', 0, 21, 179, 28, 'Cahaya di matanya harus padam malam ini.', [[92, 1]], 2600, 800, []],
        182 => ['Serigala yang Gila', 0, 21, 0, 28, 'Serigala bulan di Gunung Sabit menyerang kaumnya sendiri. Hentikan mereka.', [[66, 20]], 2600, 800, []],
        183 => ['Elang Iblis', 0, 21, 182, 28, 'Mereka memangsa siapa saja yang lewat. Kurangi jumlahnya.', [[93, 20]], 2400, 800, []],
        184 => ['Musuh di Langit', 0, 22, 183, 28, 'Suku binatang tidak bisa melawan musuh yang terbang. Bantulah mereka.', [[94, 15]], 2500, 800, []],
        185 => ['Empu Iblis', 0, 23, 184, 28, 'Mereka menyergap! Jumlah saja tidak cukup untuk mengalahkan mereka.', [[95, 2]], 2700, 900, []],
        186 => ['Mo Zun', 0, 24, 185, 28, 'Mari hadapi Mo Zun bersama-sama!', [[96, 1]], 2500, 800, []],
        187 => ['Raja Barbar', 0, 24, 186, 28, '"Rupanya kamu tidak kenal takut."', [[97, 1]], 2500, 800, []],
        188 => ['Raja Iblis', 0, 25, 187, 28, 'Dalang semua kekacauan di Gunung Sabit. Habisi dia.', [[68, 1]], 3200, 1000, []],
        189 => ['Kabar tentang Mimpi Buruk', 0, 25, 0, 28, 'Kabarnya Mimpi Buruk akan bangkit di Makam Tersegel. Singkirkan para hantu pelayannya.', [[101, 20]], 4500, 3000, []],
        190 => ['Para Rasul', 0, 25, 189, 28, 'Makam itu penuh Rasul. Selagi mereka di sana, habisi semuanya.', [[100, 18]], 4500, 2000, []],
        191 => ['Kepala Terbang', 0, 26, 190, 28, 'Cepat, bantu aku mengusir kepala-kepala itu!', [[105, 20]], 3800, 1500, []],
        192 => ['Mayat Beracun', 0, 26, 191, 28, 'Musnahkan mereka, lalu kita bertemu di ruang dalam.', [[103, 20]], 3500, 1000, []],
        193 => ['Perwira Rasul', 0, 27, 192, 28, '"Begitu Mimpi Buruk kami kuasai, dunia ini milik kami!"', [[106, 1]], 4000, 4000, []],
        194 => ['[Elit] Li Ren', 0, 28, 193, 28, 'Kekuatan iblis sudah menguasai Li Ren. Tidak ada jalan lain.', [[107, 1]], 5000, 3000, []],
        195 => ['[Elit] Mimpi Buruk', 0, 29, 194, 28, '"Kalau bisa mengalahkanku, lakukan sesukamu."', [[108, 1]], 6500, 3000, []],
        197 => ['Kawanan Serigala Salju', 0, 30, 0, 28, 'Padang Es dikuasai serigala salju. Buka jalan masuk.', [[110, 20]], 4500, 1000, []],
        198 => ['Pasukan Kapak', 0, 30, 197, 28, 'Tengkorak Penyihir terus membangkitkan pasukan. Kurangi dulu jumlahnya.', [[111, 15]], 5000, 1500, []],
        199 => ['[Elit] Tengkorak Penyihir', 0, 31, 198, 28, '"Sudah bosan hidup?"', [[114, 1]], 6500, 2000, []],
        200 => ['[Elit] Siluman Rambut Ular', 0, 32, 199, 28, '"Kamu memaksaku turun tangan sendiri."', [[116, 1]], 6500, 2000, []],
        202 => ['Balas Dendam', 0, 35, 0, 28, 'Golok Kulit Hijau merenggut nyawa kawan-kawan kita di Hutan Bisikan Malam.', [[120, 20]], 4000, 2000, []],
        203 => ['Menembus Makam Hutan', 0, 35, 202, 28, 'Kepala Kerbau dan Tengkorak Arwah menghalangi jalan.', [[121, 12], [113, 12]], 5000, 3500, []],
        204 => ['Arwah Api', 0, 36, 203, 28, 'Selama Iblis Api menyala, arwahnya terus bertambah. Padamkan mereka.', [[122, 15]], 5000, 1500, []],
        205 => ['Iblis Api', 0, 36, 204, 28, '"Akulah Iblis Api yang tersohor! Siapa menantangku?"', [[123, 1]], 5500, 1500, []],
        206 => ['[Elit] Naga Api', 0, 37, 205, 28, 'Naga Api kadang menjatuhkan perlengkapan langka. Siapkan ramuanmu.', [[124, 1]], 6500, 3000, []],
        208 => ['Burung Bangkai', 0, 40, 0, 28, 'Kalau lapar, mereka menyerang siapa pun yang melintasi Gurun Arwah.', [[133, 20]], 3000, 1000, []],
        209 => ['Penunggang Gurun', 0, 40, 208, 28, 'Mereka mengarahkan senjata kepadamu. Tidak ada pilihan selain melawan.', [[130, 10], [131, 10]], 4200, 1400, []],
        210 => ['Para Pengembara', 0, 40, 209, 28, 'Mereka menyerang tanpa ampun. Bertahanlah!', [[132, 20]], 4500, 1600, []],
        211 => ['Singa Bersayap', 0, 41, 210, 28, 'Binatang neraka itu dipanggil Setan Hitam. Singkirkan mereka.', [[135, 18]], 4000, 3000, []],
        212 => ['Jenderal Penunggang', 0, 42, 211, 28, 'Jenderal mereka turun sendiri. Hadapi dia!', [[136, 1]], 4500, 1500, []],
        214 => ['Sisa Pasukan Iblis', 0, 45, 0, 28, 'Li Ren sudah tiada, tetapi pasukannya masih bersembunyi di Hutan Purba.', [[140, 15], [141, 15]], 6000, 6000, []],
        215 => ['Suku Bersayap', 0, 45, 214, 28, '"Tidak lama lagi pusat hutan ini milikku."', [[143, 9]], 4500, 3000, []],
        216 => ['[Elit] Li Ren Iblis', 0, 46, 215, 28, '"Akan kutunjukkan kekuatan paling mengerikan di dunia!"', [[144, 1]], 6500, 3000, []],
        218 => ['Api dan Lava', 0, 50, 0, 28, 'Terlalu banyak untuk kuhadapi sendiri. Tolong bersihkan Menara Bulan Hitam.', [[151, 20], [152, 20]], 5000, 2000, []],
        219 => ['Pasukan Setan Hitam', 0, 50, 218, 28, 'Kalahkan pasukan beserta komandannya.', [[150, 12], [153, 1]], 4800, 1600, []],
        220 => ['Binatang Terkuat', 0, 51, 219, 28, 'Dua peliharaan terkuat Raja Setan Hitam menjaga puncak.', [[154, 1], [155, 1]], 4800, 1600, []],
        221 => ['[Elit] Raja Setan Hitam', 0, 52, 220, 28, 'Inilah akhir perjalanan panjang ini. Menangkan!', [[156, 1]], 6500, 3000, []],
    ];

    // set tujuh bagian: level => [kualitas, job => [nomor, nama, gambar baju, bahu, topi]]; ID = 10000 + 100 x kelas + nomor + 500 x bagian
    private const SETS = [
        20 => [2, [4 => [31, 'White Moon', 6217, 4113, 10057], 3 => [31, 'Sea God', 6185, 4121, 10133], 1 => [31, 'Fierce Wind', 6009, 4057, 10073], 2 => [31, 'Cloud Soar', 6049, 4025, 10021]]],
        30 => [3, [4 => [35, 'Red Moon', 6193, 4105, 10117], 3 => [35, 'Dragon Roar', 6257, 4137, 10097], 1 => [36, 'Shadow', 6097, 4129, 10029], 2 => [35, 'Dragon Saint', 6273, 4081, 10141]]],
        40 => [3, [4 => [34, 'Death God', 6177, 4089, 10093], 3 => [38, 'Funerary', 6289, 4137, 10125], 1 => [37, 'Moon Tribe', 6241, 4129, 10145], 2 => [36, 'Heaven Cleaving', 6305, 4113, 10149]]],
        50 => [4, [4 => [40, 'Black Moon', 6281, 4137, 10153], 3 => [40, 'Dark Tomb', 6297, 4129, 10165], 1 => [40, 'Purple Cloud', 6313, 4113, 10157], 2 => [40, 'Burial', 6265, 4081, 10161]]],
    ];
    private const SERIES = [4 => 0, 3 => 1, 1 => 2, 2 => 3];                    // job => nomor kelas di dalam ID
    // [bagian ID, jenis, nama, gambar celana dari baju, ikon tas]
    private const PIECES = [[0, Gear::CHEST, 'Armor', 23], [1, Gear::LEGS, 'Pants', 10], [2, Gear::SHOULDER, 'Spaulders', 2], [3, Gear::HEAD, 'Helm', 21],
        [4, Gear::GLOVES, 'Gloves', 1], [5, Gear::BELT, 'Belt', 13], [6, Gear::BOOTS, 'Boots', 9]];
    // [ID, nama, jenis, level, kualitas, job, gambar, ikon tas]
    private const WEAPONS = [
        [45401, 'Seven Stars Sword', 13, 25, 2, 1, 8029, 24], [45402, 'Silver Sword', 13, 35, 3, 1, 8037, 24], [45403, 'Nightmare Sword', 13, 45, 3, 1, 8001, 24], [45404, 'Nightmare Demon Sword', 13, 50, 4, 1, 8045, 24],
        [20308, 'Nameless Sword', 13, 40, 3, 1, 8025, 24], [45405, 'Qiankun Sword', 14, 25, 1, 3, 8085, 6], [45406, 'Dark Sky', 14, 35, 2, 3, 8093, 6], [45407, 'Star Soul Sword', 14, 40, 3, 3, 8101, 6],
        [45408, 'Soul Iron', 14, 45, 3, 3, 8105, 6], [45409, 'Destruction Mace', 14, 50, 4, 3, 8089, 6], [45410, 'Tiger Fang Blade', 15, 20, 0, 3, 8133, 3], [45411, 'Snow Ice Blade', 15, 25, 1, 3, 8149, 3],
        [45412, 'Dragon Whirlwind', 15, 35, 1, 3, 8157, 3], [45413, 'Peerless Ring', 15, 45, 3, 3, 8169, 3], [45414, 'Mountain Guard Blade', 16, 20, 1, 3, 8201, 3], [45415, 'Bitter Water Blade', 16, 30, 1, 3, 8221, 3],
        [45416, 'Ebony Staff', 19, 25, 1, 5, 8417, 14], [45417, 'Jade Staff', 19, 30, 2, 5, 8393, 14], [45418, 'Sky Serpent Staff', 19, 35, 2, 5, 8433, 14], [45419, 'Fierce Wolf Staff', 19, 40, 3, 5, 8401, 14],
        [45420, 'Dream Tower', 19, 45, 3, 5, 8437, 14], [45421, 'Ancient Pillar', 19, 50, 4, 5, 8421, 14], [20810, 'Overlord Halberd', 20, 25, 2, 1, 8477, 12], [20842, 'Array Breaker Spear', 20, 30, 2, 1, 8457, 12],
        [20847, 'Soul Chasing Shadow', 20, 40, 3, 1, 8461, 12], [20848, 'Thunder King Spear', 20, 45, 3, 1, 8485, 12], [45422, 'Sunset Spear', 20, 20, 1, 1, 8465, 12], [20103, 'Silver Crossbow', 21, 10, 1, 1, 8513, 16],
        [20107, 'Dread Crossbow', 21, 12, 2, 1, 8517, 16], [20108, 'Albatross Crossbow', 21, 20, 0, 1, 8521, 16], [45423, 'Doomsday Crossbow', 21, 35, 2, 1, 8545, 16], [20203, 'Steel Eagle Crossbow', 22, 15, 1, 1, 8577, 15],
        [20208, 'Berserk Crossbow', 22, 25, 2, 1, 8585, 15], [45424, 'Roaring Dragon Fist', 22, 40, 3, 1, 8613, 15], [20508, 'Rapid Fire Bow', 23, 25, 1, 1, 8661, 5], [20529, 'Serpent Spine Bow', 23, 30, 2, 1, 8669, 5],
        [45425, 'Mind Shatterer', 23, 40, 3, 1, 8665, 5], [45426, 'Crystal Bow', 23, 50, 4, 1, 8649, 5],
    ];
    // baris utuh, lihat konstanta di Gear
    private const EXTRAS = [
        45451 => ['Flowing Light Ring', 9, 10, 0, 0, 400, 1, 0, 0, 0, 0, 0, 5, 5, 0, 0, 0, 27], 14593 => ['Wolf King Ring', 9, 20, 2, 0, 1800, 1, 0, 0, 0, 0, 0, 3, 8, 11, 80, 0, 27],
        45452 => ['Hell Ring', 9, 30, 2, 0, 4000, 1, 0, 0, 0, 0, 0, 57, 15, 11, 120, 0, 27], 45453 => ['Dark Magic Ring', 9, 40, 3, 0, 9000, 1, 0, 0, 0, 0, 0, 7, 20, 13, 200, 0, 27],
        14597 => ['Funerary Ring', 9, 45, 3, 0, 12000, 0, 0, 0, 0, 0, 0, 1, 20, 11, 220, 0, 27], 14286 => ['Astral Moon Ring', 9, 50, 4, 0, 20000, 0, 0, 0, 0, 0, 0, 5, 26, 57, 30, 0, 27],
        14805 => ['Torn Life Talisman', 10, 15, 1, 0, 900, 1, 0, 0, 0, 0, 0, 11, 90, 0, 0, 0, 20], 14833 => ['Shining Silver Moon Talisman', 10, 30, 2, 0, 4000, 1, 0, 0, 0, 0, 0, 11, 180, 13, 120, 0, 20],
        14835 => ['Sparkling Thanksgiving Talisman', 10, 45, 3, 0, 12000, 1, 0, 0, 0, 0, 0, 11, 320, 13, 220, 0, 20], 45454 => ['Leopard Pelt', 5, 15, 1, 0, 900, 1, 0, 0, 60, 60, 60, 11, 50, 0, 0, 5001, 18],
        45455 => ['Splendid Blood Smoke Cloak', 5, 35, 3, 0, 8000, 0, 0, 0, 160, 160, 160, 11, 160, 57, 12, 5017, 18], 45456 => ['Funerary Cloak', 5, 45, 3, 0, 14000, 0, 0, 0, 220, 220, 220, 11, 220, 13, 160, 5037, 18],
        31014 => ['白虎 Harimau Putih', 11, 20, 2, 0, 15000, 1, 0, 0, 0, 0, 0, 111, 12, 11, 100, 14009, 22], 31123 => ['圣狮鹫 Griffin Suci', 11, 35, 3, 0, 45000, 1, 0, 0, 0, 0, 0, 111, 12, 11, 250, 14077, 22],
        31099 => ['无名英雄剑 Pedang Terbang', 11, 45, 3, 0, 80000, 1, 0, 0, 0, 0, 0, 111, 24, 11, 350, 14081, 22], 45457 => ['熊猫 Panda Tunggangan', 11, 25, 2, 0, 25000, 1, 0, 0, 0, 0, 0, 111, 12, 3, 12, 14093, 22],
    ];
    // id => [nama, keterangan, ikon, harga, efek, nilai, kualitas]
    private const POTIONS = [
        350 => ['Healing Potion', 'Memulihkan 800 HP', 17, 80, 49, 800, 0], 351 => ['Mana Potion', 'Memulihkan 300 MP', 17, 60, 51, 300, 1], 615 => ['Vitality Herb', 'Memulihkan 2000 HP', 37, 220, 49, 2000, 2],
        616 => ['Spirit Herb', 'Memulihkan 800 MP', 37, 180, 51, 800, 0], 617 => ['生命精华 Sari Kehidupan', 'Memulihkan 5000 HP', 37, 650, 49, 5000, 3], 618 => ['魔力精华 Sari Mana', 'Memulihkan 2000 MP', 37, 500, 51, 2000, 3],
    ];

    // [id, nama, level, efek, awal, tambahan, serangan]; efek seperti di Skills
    private const SKILLS = [
        1 => [[301, 'Sword Mastery', 1, 29, 4, 2], [302, 'Purple Lightning Art', 1, 5, 2, 2], [303, 'Ghost Shadow', 3, 25, 3, 2], [304, 'Carefree Sword', 1, 81, 12, 9, [2, 10, 8, 1338]], [305, 'Dragon Subduing', 4, 81, 10, 7, [2, 13, 15, 1342]],
            [306, 'Basic Sword Art', 5, 133, 5, 2], [307, 'Innate Qi', 5, 14, 5, 3], [308, 'Vajra Body', 7, 12, 4, 2], [309, 'Bright Spirit Art', 10, 27, 3, 2], [310, 'Cross Sword', 10, 81, 18, 12, [2, 16, 26, 1342]],
            [311, 'Flowing Stream Sword', 14, 81, 30, 16, [2, 11, 28, 1338]], [312, 'Xuanyuan Formula', 15, 29, 15, 3, [6, 30, 35, 1332, 3]], [313, 'Moonflower Sword', 20, 81, 45, 20, [2, 12, 40, 1338]], [314, 'Nine Heavens Sutra', 20, 5, 6, 4],
            [315, 'Nine Yang Sword', 25, 81, 90, 30, [2, 10, 55, 1341]], [316, 'Ten-Thousand Swords', 30, 81, 60, 24, [2, 19, 90, 1307]]],
        2 => [[401, 'Muscle-Changing Classic', 1, 12, 4, 2], [402, 'Qi Refining', 1, 14, 4, 2], [403, 'Way of Nature', 3, 9, 2, 2], [404, 'Thunder Spirit Curse', 1, 81, 14, 10, [4, 10, 10, 1308]], [405, 'Water Healing', 2, 49, 60, 35, [6, 20, 14, 1332]],
            [406, 'Vitality Dao', 5, 3, 3, 2], [407, 'Thunder Mastery', 5, 30, 4, 2], [408, 'Ice Heart Mantra', 7, 33, 5, 3], [409, 'Wind Spirit Curse', 8, 81, 16, 11, [4, 12, 20, 1382]], [410, 'Vajra Incantation', 10, 31, 15, 4, [6, 29, 40, 1332, 3]],
            [411, 'Three Flowers Gathering', 15, 49, 120, 60, [6, 29, 60, 1332]], [412, 'Heavenly Thunder Break', 15, 81, 24, 15, [4, 17, 38, 1308]], [413, 'Five Elements Power', 20, 7, 6, 4], [414, 'Demon-Breaking Curse', 25, 81, 95, 32, [4, 10, 60, 1382]],
            [415, 'Wind Array Art', 30, 81, 60, 24, [4, 19, 95, 1382]]],
        3 => [[601, 'Military Expert', 3, 1, 2, 2], [603, 'Heavy Weapon Mastery', 5, 135, 5, 2], [605, 'Weapon Mastery', 5, 134, 5, 2], [606, 'Precise Strike', 5, 54, 6, 4], [610, 'Dodge', 7, 25, 3, 2], [614, 'Iron Will', 8, 64, 8, 5],
            [617, 'Art of War', 10, 27, 3, 2], [618, 'Battle Roar', 10, 28, 12, 3, [6, 29, 35, 1332, 3]], [627, 'Execute', 10, 81, 34, 18, [0, 10, 22, 1341]], [630, 'Cleave', 12, 81, 24, 14, [0, 11, 24, 1329]], [643, 'Total Block', 15, 67, 10, 6],
            [635, 'Thunder Strike', 15, 81, 32, 17, [0, 12, 30, 1341]], [645, 'All-Out Guard', 18, 31, 20, 4, [6, 30, 40, 1332, 3]], [633, 'Combo Strike', 20, 81, 60, 24, [0, 10, 42, 1341]], [648, 'Extreme Berserk', 25, 28, 25, 5, [6, 30, 60, 1332, 3]],
            [637, 'Overlord Spear', 25, 81, 48, 22, [0, 14, 60, 1329]], [647, 'Divine Descent', 30, 81, 60, 25, [0, 19, 95, 1329]]],
        4 => [[500, 'Occultism', 3, 56, 5, 3], [501, 'Focus', 3, 9, 2, 2], [506, 'Staff Mastery', 5, 137, 5, 2], [509, 'Mana Circuit', 5, 13, 30, 20], [513, 'Focus Strike Art', 7, 81, 24, 14, [4, 10, 20, 1382]], [508, 'Rapid Casting', 8, 53, 6, 4],
            [536, 'Lightning Bolt', 10, 81, 22, 13, [4, 12, 26, 1308]], [529, 'Mage Armor', 12, 31, 15, 4, [6, 30, 35, 1332, 3]], [539, 'Ice Wall Art', 15, 81, 24, 14, [4, 14, 40, 1382]], [519, 'Web Art', 15, 81, 40, 20, [4, 11, 36, 1382]],
            [542, 'Poison Cloud Art', 20, 81, 36, 18, [4, 17, 52, 1354]], [543, 'Arcane Lore', 20, 7, 6, 4], [544, 'Chain Lightning', 25, 81, 48, 22, [4, 16, 65, 1308]], [545, 'Meteor Storm', 30, 81, 62, 26, [4, 19, 100, 1354]]],
    ];
    // sifat pet => daftar skill pelatih (ID asli)
    private const PET_SKILLS = [
        9 => [[800, 'Agility Training', 1, 5, 2, 2], [809, 'Pierce ATK Up', 3, 29, 3, 2], [807, 'Pierce Resistance', 3, 32, 4, 3], [810, 'Evasion Training', 5, 25, 2, 2], [813, 'Sharp Fangs & Claws', 5, 27, 2, 1], [802, 'Swift Combat', 7, 23, 3, 2],
            [804, 'Flash Strike', 5, 81, 16, 11, [2, 10, 6, 1338]], [815, 'Lightning Strike', 10, 81, 18, 12, [2, 12, 10, 1308]]],
        7 => [[900, 'INT Training', 1, 7, 2, 2], [902, 'Perception Training', 1, 9, 2, 2], [908, 'Boost Mana', 3, 14, 4, 3], [909, 'Boost Magic Attack', 3, 30, 3, 2], [907, 'Boost Magic Def', 3, 33, 4, 3], [904, 'Flame Bullet', 5, 81, 17, 12, [4, 10, 7, 1354]],
            [917, 'Glacial Aura', 10, 81, 15, 10, [4, 16, 12, 1382]], [929, 'Hymn of Courage', 12, 49, 40, 25, [6, 29, 16, 1332]]],
        8 => [[950, 'STR Training', 1, 1, 2, 2], [953, 'Life Enhancement', 3, 12, 3, 2], [959, 'Boost Slash Power', 3, 28, 3, 2], [958, 'Boost Slash Def', 3, 31, 4, 3], [961, 'Defensive Arts', 5, 32, 4, 3], [955, 'Berserk Strike', 5, 81, 18, 12, [0, 10, 6, 1341]],
            [956, 'Rend', 10, 81, 16, 11, [0, 11, 10, 1329]], [964, 'Battlefield Recovery', 8, 49, 50, 30, [6, 30, 10, 1332]]],
    ];

    private const EFFECTS = [1 => 'STR', 3 => 'CON', 5 => 'AGI', 7 => 'INT', 9 => 'WIS', 12 => 'HP maksimum', 13 => 'MP maksimum', 14 => 'MP maksimum', 23 => 'kecepatan', 25 => 'peluang menghindar', 27 => 'peluang kritis',
        28 => 'serangan tebas', 29 => 'serangan tusuk', 30 => 'serangan sihir', 31 => 'tahan tebas', 32 => 'tahan tusuk', 33 => 'tahan sihir', 53 => 'kecepatan', 54 => 'akurasi', 56 => 'akurasi sihir', 64 => 'ketahanan status', 67 => 'tangkisan',
        133 => 'kerusakan pedang', 134 => 'kerusakan golok', 135 => 'kerusakan senjata berat', 137 => 'kerusakan tongkat'];
    private const TARGETS = [10 => 'satu musuh', 11 => 'dua musuh depan-belakang', 12 => 'dua musuh berjajar', 13 => 'tiga musuh sejajar', 14 => 'empat musuh sejajar', 16 => 'musuh berbentuk salib', 17 => 'area kotak', 19 => 'semua musuh',
        20 => 'satu kawan', 29 => 'semua kawan', 30 => 'diri sendiri'];

    private static function describe(int $effect, ?array $attack): string
    {
        if (!$attack) {
            return 'Menambah ' . self::EFFECTS[$effect] . '.';
        }
        $on = self::TARGETS[$attack[1]];
        return match ($effect) {
            81 => [0 => 'Tebasan', 2 => 'Tusukan', 4 => 'Sihir'][$attack[0]] . " ke $on.",
            49 => "Memulihkan HP $on.",
            default => 'Menaikkan ' . self::EFFECTS[$effect] . " $on selama {$attack[4]} ronde.",
        };
    }

    /** @return array<int,array> baris skill: nama, keterangan, level, efek, awal, tambahan, serangan */
    private static function skillRows(array $list, int $last): array
    {
        $out = [];
        foreach ($list as $s) {
            $out[$s[0]] = [$s[1], self::describe($s[3], $s[6] ?? null), $s[2], $s[3], $s[4], $s[5], $s[6] ?? null, $last];
        }
        return $out;
    }

    /** Tambahkan paket ini ke data bawaan. */
    public static function extend(array $all): array
    {
        foreach (self::FOES as $id => [$name, $sprite, $level, $rank]) {
            // garis pertumbuhan yang sama dengan monster dungeon Lv 14-27
            $hp = $level < 14 ? 60 * $level - 250 : 140 * $level - 950 + max(0, $level - 25) * 40;
            $attack = $level < 14 ? 3 * $level : 7 * $level - 22;
            [$hpRate, $attackRate, $gain] = [[$level < 14 ? 1 : 0.6, 1, 1], [2.2, 1.2, 3], [4.5, 1.5, 9]][$rank];
            $exp = $level < 14 ? 13 * $level : 1.35 * $level * $level;
            $all['monster'][$id] = [$name, $sprite, $level, (int)($hp * $hpRate), (int)($attack * $attackRate), (int)($attack * $attackRate * 1.4),
                (int)($exp * $gain), (int)($exp * $gain / 4.5), -1, [6, 35, 100][$rank]];
            $all['group'][$id] = [$id, $rank === self::MOB ? ($level < 14 ? 2 : 3) : 1, $level < 14 ? ($sprite < 0 && $id !== 72 ? 23 : 22) : 0];
        }
        foreach (self::DUNGEONS as $map => [$name, $level, $limit, $bonus, $theme, $open, $who]) {
            $spawns = [];
            foreach ($who as $i => $group) {
                $spawns[] = [$group, ...self::SPOTS[$theme][$i]];
            }
            $all['dungeon'][$map] = [$name, $level, $limit, $bonus, $theme, $open, $spawns];
        }
        foreach (self::QUESTS as $id => [$title, $faction, $level, $prev, $npc, $offer, $hunts, $exp, $silver, $gear]) {
            $targets = [];
            foreach ($hunts as [$monster, $count]) {
                $targets[] = [$monster, trim(preg_replace('/^.*\p{Han}\s*/u', '', $all['monster'][$monster][0])), $count];
            }
            $summary = 'Kalahkan ' . implode(', ', array_map(static fn($t) => "$t[2] $t[1]", $targets)) . '.';
            $all['quest'][$id] = [$title, $npc, $npc, $summary, $offer, 'Kerja bagus! Ini bagianmu.', $exp, $silver, $targets, 0, $prev, $faction, $gear, $level];
        }
        foreach (self::SETS as $level => [$grade, $jobs]) {
            foreach ($jobs as $job => [$number, $name, $chest, $shoulder, $helm]) {
                $look = [Gear::CHEST => $chest, Gear::LEGS => $chest + 1000, Gear::SHOULDER => $shoulder, Gear::HEAD => $helm];
                foreach (self::PIECES as [$part, $type, $label, $icon]) {
                    $all['equip'][10000 + 100 * self::SERIES[$job] + $number + 500 * $part] = Gear::piece("$name $label", $type, $level, $grade, $job, $look[$type] ?? 0, $icon);
                }
            }
        }
        foreach (self::WEAPONS as [$id, $name, $type, $level, $grade, $job, $look, $icon]) {
            $all['equip'][$id] = Gear::weapon($name, $type, $level, $grade, $job, $look, $icon);
        }
        $all['equip'] = self::EXTRAS + $all['equip'];
        ksort($all['equip']);
        foreach (self::POTIONS as $id => $p) {
            $all['item'][$id] = [...$p, 99, 1];
        }
        foreach (self::SKILLS as $job => $list) {
            $all['skill'] = self::skillRows($list, $job) + $all['skill'];
        }
        $all['petskill'] = array_map(static fn($s) => $s + [8 => 0], $all['petskill']);
        foreach (self::PET_SKILLS as $trait => $list) {
            foreach (self::skillRows($list, 0) as $id => $row) {
                $all['petskill'][$id] = [...$row, $trait];
            }
        }
        foreach (['skill', 'petskill', 'monster', 'group'] as $kind) {
            ksort($all[$kind]);
        }
        return $all;
    }
}
