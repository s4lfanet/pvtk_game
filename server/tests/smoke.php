<?php
declare(strict_types=1);
// Meniru urutan paket klien. Jalankan saat server hidup: php tests/smoke.php
require __DIR__ . '/../src/Packet.php';

$s = stream_socket_client('tcp://127.0.0.1:30000', $n, $m, 5) ?: exit("server mati\n");
stream_set_timeout($s, 5);

function call(Packet $p): Packet
{
    global $s;
    fwrite($s, $p->encode());
    do {
        $r = baca();
    } while (in_array($r->type, [12049, 11108, 10527], true)); // kiriman CP, hadiah online, dan jalan otomatis, bukan balasan
    return $r;
}
function baca(): Packet
{
    global $s;
    ['len' => $len, 'type' => $type] = unpack('nlen/ntype', stream_get_contents($s, 4));
    return new Packet($type, $len > 4 ? stream_get_contents($s, $len - 4) : '');
}
function check(string $label, bool $ok): void
{
    echo ($ok ? 'OK   ' : 'GAGAL') . " $label\n";
    if (!$ok) exit(1);
}

$u = 'uji' . random_int(1000, 999999);
check('cek versi', call((new Packet(5000)))->byte() === 0);
check('registrasi', call((new Packet(5001))->wStr($u)->wStr('rahasia1'))->byte() === 0);
check('password salah ditolak', call((new Packet(5002))->wStr($u)->wStr('salah'))->byte() === 255);
$r = call((new Packet(5002))->wStr($u)->wStr('rahasia1'));
check('login', $r->byte() === 0);
$ukey = $r->long(); $sid = $r->int();
check('daftar server', call(new Packet(5007))->byte() === 1);
check('masuk line', call((new Packet(1))->wLong($ukey)->wInt($sid))->byte() === 0);
check('karakter kosong', call(new Packet(10001))->byte() === 0);
$c = (new Packet(10002))->wByte(0)->wByte(1)->wByte(3)->wInt(1)->wInt(2)->wInt(3)->wStr("T$u")->wStr('dev');
$hapusSurat = static fn() => (new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite'), null, null, [PDO::ATTR_TIMEOUT => 5]))->exec('DELETE FROM mails'); // surat sambutan pemain baru diuji di fitur.php
check('buat karakter', call($c)->byte() === 0);
$hapusSurat();
check('karakter tersimpan', call(new Packet(10001))->byte() === 1);

$r = call(new Packet(10001));
$r->byte(); $actor = $r->int();
$w = call((new Packet(2))->wInt($actor));
check('masuk dunia', $w->byte() === 0);
file_put_contents(sys_get_temp_dir() . '/pvtk_enter.bin', $w->encode());
fwrite($s, (new Packet(10504))->wByte(10)->wByte(12)->encode());
$d = call((new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_world.bin', $d->encode());
$d->byte(); $d->int();
check('posisi tersimpan', $d->byte() === 10 && $d->byte() === 12);
check('data NPC, grup, monster', $d->int() === 7168);

$report = fn(int $hp, int $group) => (new Packet(12502))->wInt(195)->wInt(100)->wInt($hp)->wInt(100)
    ->wShort(1)->wShort($group)->wByte(0)->wByte(0);
check('hadiah tanpa battle ditolak', call($report(100, 1))->byte() === 255);
$battle = function (int $hp, int $group) use ($s, $report): Packet {
    fwrite($s, (new Packet(12501))->encode());
    usleep(1100000);
    return call($report($hp, $group));
};
for ($i = 1; $i <= 5; $i++) {
    $r = $battle(150, 1);
    if ($i === 1) {
        file_put_contents(sys_get_temp_dir() . '/pvtk_menang.bin', $r->encode());
        check('menang dapat hadiah', $r->byte() === 2 && $r->int() === 5 && $r->int() === 20 && $r->byte() === 0);
    }
}
file_put_contents(sys_get_temp_dir() . '/pvtk_naik.bin', $r->encode());
check('naik level setelah 5 menang', $r->byte() === 2 && $r->int() === 5 && $r->int() === 20 && $r->byte() === 1
    && $r->int() === 0 && $r->int() === 220);
check('hadiah dobel ditolak', call($report(100, 1))->byte() === 255);
check('kalah tanpa hadiah', $battle(0, 1)->byte() === 0);
['len' => $len, 'type' => $type] = unpack('nlen/ntype', stream_get_contents($s, 4));
$h = new Packet($type, stream_get_contents($s, $len - 4));
file_put_contents(sys_get_temp_dir() . '/pvtk_pulih.bin', $h->encode());
check('HP dipulihkan setelah kalah', $type === 10503 && $h->byte() === 0);

$shop = call((new Packet(12004))->wShort(1));
file_put_contents(sys_get_temp_dir() . '/pvtk_toko.bin', $shop->encode());
check('daftar toko', $shop->byte() === 0 && $shop->byte() === 9);
// uang: 50 awal + 5 menang x 5 = 75 silver
check('beli ditolak bila kurang', call((new Packet(12005))->wShort(1)->wInt(2)->wByte(9)->wByte(0))->byte() === 255);
$r = call((new Packet(12005))->wShort(1)->wInt(1)->wByte(3)->wByte(0));
check('beli ramuan', $r->byte() === 0 && $r->int() === 1 && $r->short() === 0 && $r->byte() === 3
    && $r->int() === 0 && $r->int() === 0 && $r->int() === 45);
fwrite($s, (new Packet(12001))->wByte(0)->wByte(3)->wShort(30)->wByte(0)->encode());   // pakai 1
fwrite($s, (new Packet(12501))->encode());
usleep(1100000);
call($report(150, 1)->wRaw('')); // menang (tanpa ronde)
$w = call((new Packet(2))->wInt($actor));
file_put_contents(sys_get_temp_dir() . '/pvtk_enter.bin', $w->encode());
$r = call((new Packet(12006))->wShort(1)->wInt(1)->wShort(30)->wByte(2));
check('jual sisa 2 (berarti 1 sudah terpakai)', $r->byte() === 0 && $r->int() === 54);
check('tidak bisa jual lagi', call((new Packet(12006))->wShort(1)->wInt(1)->wShort(30)->wByte(1))->byte() === 255);
call((new Packet(12005))->wShort(1)->wInt(1)->wByte(2)->wByte(0));
fwrite($s, (new Packet(12501))->encode());
usleep(1100000);
$plan = (new Packet(12502))->wInt(195)->wInt(100)->wInt(100)->wInt(100)->wShort(1)->wShort(1)
    ->wByte(0)->wByte(1)->wRaw("\x00\x00\x03\x03\x04\x1e");           // ronde 1: pakai barang slot 30
call($plan);
$r = call((new Packet(12006))->wShort(1)->wInt(1)->wShort(30)->wByte(2));
check('ramuan yang dipakai di battle berkurang', $r->byte() === 255);
call((new Packet(12006))->wShort(1)->wInt(1)->wShort(30)->wByte(1));
call((new Packet(12005))->wShort(1)->wInt(3)->wByte(1)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_enter.bin', call((new Packet(2))->wInt($actor))->encode());

// --- rantai quest ---
$sql = new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite'), null, null, [PDO::ATTR_TIMEOUT => 5]);
$siapkan = static function (int $quest) use ($s, $sql): void {
    global $actor, $q;
    if ($quest === 3 || $quest === 15) { // wajib memakai senjata hadiah quest
        check("quest $quest: senjata belum dipakai, ditolak", $q(14503, $quest === 3 ? 13 : 30, $quest)->byte() === 1);
        $slot = (int)$sql->query("SELECT slot FROM items WHERE actor_id=$actor AND item_id IN (45101,20005,20400) AND slot>=30")->fetchColumn();
        check("quest $quest: senjata hadiah ada di tas", $slot >= 30);
        fwrite($s, (new Packet(12001))->wByte(0)->wByte(1)->wShort($slot)->wByte(255)->encode());
    }
};
$q = static fn(int $t, int $npc, int $id) => $t === 14503
    ? call((new Packet($t))->wShort($npc)->wShort($id)->wInt([15 => 2101, 18 => 2125, 19 => 20303, 27 => 2109][$id] ?? -1))
    : call((new Packet($t))->wShort($npc)->wShort($id));
$rantai = [[1, 6, 7, 0, 0], [248, 7, 7, 0, 0], [2, 7, 13, 0, 0], [3, 13, 13, 11, 1], [4, 13, 8, 0, 0], [5, 8, 8, 12, 1], [252, 8, 37, 0, 0], [6, 37, 10, 0, 0], [13, 10, 6, 0, 0]];
$desa = static function (array $steps, string $label) use ($q, $s, $report): void {
    foreach ($steps as [$id, $from, $to, $group, $need]) {
        check("$label ambil quest $id", $q(14502, $from, $id)->byte() === 0);
        if ($id === 3) {
            global $siapkan;
            $siapkan(3);
        }
        if ($group) {
            check("$label quest $id belum berburu ditolak", $q(14503, $to, $id)->byte() === 1);
            fwrite($s, (new Packet(12501))->encode());
            usleep(1100000);
            call($report(150, $group));
            // keluar battle: jalan otomatis ke NPC penerima, lalu CP
            fwrite($s, (new Packet(11004))->encode());
            $w = baca();
            check("$label quest $id selesai diburu: jalan otomatis", $w->type === 10527 && $w->int() === 1);
            $w->byte(); $w->byte();
            check("$label quest $id rute dalam peta yang sama", $w->int() === 0 && $w->byte() === 0 && $w->byte() === 0);
            $cp = baca();
            check("$label CP tidak nol", $cp->type === 12049 && $cp->int() > 0);
            fwrite($s, (new Packet(11004))->encode());
            check("$label jalan otomatis hanya sekali", baca()->type === 12049);
        }
        if ($id === 13) { // wajib punya 1 skill; dipinjam lewat database supaya uji toko skill tetap dari nol
            global $sql, $actor;
            check("$label belum belajar skill, ditolak", $q(14503, $to, $id)->byte() === 1);
            $r = call((new Packet(10518))->wByte(2)->wShort($id));
            check("$label auto-track ke guru skill", $r->byte() === 0);
            $sql->exec("INSERT INTO skills VALUES($actor,1,1)");
        }
        check("$label selesai quest $id", $q(14503, $to, $id)->byte() === 0);
        if ($id === 13) $sql->exec("DELETE FROM skills WHERE actor_id=$actor AND skill_id=1");
    }
};
$offer = call((new Packet(14501))->wShort(6)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_quest.bin', $offer->encode());
check('Trưởng Thôn menawarkan 2 quest', $offer->byte() === 2);
check('quest berantai tidak bisa dilompati', $q(14502, 7, 2)->byte() === 1);
$r = $q(14502, 6, 1);
check('tanda NPC dikirim setelah ambil', $r->byte() === 0 && $r->byte() === 18);
check('batalkan quest', call((new Packet(14504))->wShort(1))->byte() === 0);
$desa($rantai, 'desa:');

// --- guru skill (job 3 = Chiến Sĩ) dan penampilan warga ---
$toko = call((new Packet(14001))->wShort(3));
file_put_contents(sys_get_temp_dir() . '/pvtk_skill.bin', $toko->encode());
check('guru skill: 22 skill', $toko->short() === 3 && $toko->byte() === 22);
check('guru faksi lain menolak', ($r = call((new Packet(14001))->wShort(1)))->short() === 1 && $r->byte() === 255);
$belajar = static fn(int $id, int $level) => call((new Packet(14002))->wShort(3)->wInt($id)->wByte($level)->wByte(0));
$uang = static fn() => (int)(new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite')))->query("SELECT money FROM actors WHERE id=$GLOBALS[actor]")->fetchColumn();
$sebelum = $uang();
check('level skill tidak bisa dilompati', $belajar(632, 2)->byte() === 255);
$r = $belajar(632, 1);
file_put_contents(sys_get_temp_dir() . '/pvtk_belajar.bin', $r->encode());
check('belajar Heroic Strike', $r->byte() === 0 && $r->int() === 632 && $r->int() >= 15);
// byte ketiga dari belakang = kelas skill; harus sama dengan kelas karakter (3), kalau tidak klien menulis "(Overstep rank)"
check('kelas skill dikirim', ord(substr($r->encode(), -3, 1)) === 3);
check('biaya skill dipotong', $uang() === $sebelum - 40);
check('skill level tinggi ditolak', $belajar(628, 1)->byte() === 255);
// --- poin atribut (karakter sudah naik level lewat quest desa) ---
$db = new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite'));
$punya = 3 * ((int)$db->query("SELECT level FROM actors WHERE id=$actor")->fetchColumn() - 1);
$bagi = static fn(int $id, int $n) => call((new Packet(11003))->wByte(1)->wShort($id)->wInt($n));
check('ada poin atribut', $punya >= 3);
check('melebihi poin ditolak', $bagi(6, $punya + 1)->byte() !== 0);
check('atribut dasar tidak bisa dikurangi', $bagi(7, -1)->byte() !== 0);
$r = $bagi(6, 2);
check('bagi 2 poin ke STR', $r->byte() === 0 && $r->short() === $punya - 2 && $r->int() > 0 && $r->int() > 0 && $r->short() === 17);
check('tarik kembali 1 poin', ($r = $bagi(6, -1))->byte() === 0 && $r->short() === $punya - 1);
$r = call((new Packet(10520))->wByte(2)->wShort(4006)->wShort(4016)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_sprite.bin', $r->encode());
check('sprite warga dikirim', $r->byte() === 0);
$r = call((new Packet(10520))->wByte(1)->wShort(4006)->wByte(0));
$isi = gzdecode(substr($r->encode(), strpos($r->encode(), "\x1f\x8b")));
check('kakek: gambar buatan sendiri ikut dikirim', $r->byte() === 0 && strpos($isi, "\x89PNG") !== false);
check('quest tidak bisa diulang', $q(14502, 6, 1)->byte() === 1);
file_put_contents(sys_get_temp_dir() . '/pvtk_enter.bin', call((new Packet(2))->wInt($actor))->encode());

// --- Cổng Làng: portal, auto-track lintas peta, quest lanjutan ---
check('ambil quest 7', $q(14502, 6, 7)->byte() === 0);
check('quest beda peta: karakter langsung dijalankan', baca()->type === 10527);
$r = call((new Packet(10518))->wByte(2)->wShort(7));
check('auto-track lewat portal', $r->byte() === 0 && $r->byte() === 1 && $r->byte() === 4 && $r->byte() === 31
    && $r->short() === 2 && $r->byte() === 14 && $r->byte() === 6 && $r->byte() === 13 && $r->byte() === 23);
$r = call((new Packet(10506))->wShort(2)->wByte(0)->wByte(0)->wInt(64));
file_put_contents(sys_get_temp_dir() . '/pvtk_lompat.bin', $r->encode());
check('pindah ke Cổng Làng', $r->byte() === 0 && $r->int() === 2 && $r->byte() === 14 && $r->byte() === 6);
check('selesai quest 7', $q(14503, 20, 7)->byte() === 0);
// pembantu: hanya quest tertentu dan hanya di bawah level 10 (kelompok dikirim ulang di balasan 14501)
$pembantu = static function () use ($actor): array {
    $r = call((new Packet(14501))->wShort(21)->wByte(0)->wByte(0));
    for ($n = $r->byte(); $n > 0; $n--) {
        for ($len = ($r->byte() << 16) | $r->short(); $len > 0; $len--) $r->byte();
    }
    $hasil = [];
    for ($n = $r->byte(); $n > 0; $n--) {
        $id = $r->short(); $r->byte(); $r->short(); $flag = $r->byte();
        for ($i = 0; $i < 10; $i++) $r->short();
        $hasil[$id] = 0;
        if ($flag & 2) { $hasil[$id] = $r->short(); $r->short(); $r->short(); $r->short(); }
    }
    return $hasil;
};
$lv = new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite'));
$asal = (int)$lv->query("SELECT level FROM actors WHERE id=$actor")->fetchColumn();
$g = $pembantu();
check('Jenny membantu quest 10, bukan quest 9', $g[5] === 20 && $g[4] === 0 && $g[6] === 0);
$lv->exec("UPDATE actors SET level=10 WHERE id=$actor");
check('mulai Lv 10 tidak ada pembantu', array_sum($pembantu()) === 0);
$lv->exec("UPDATE actors SET level=$asal WHERE id=$actor");
foreach ([[8, 20, 21, 0, 0], [9, 21, 21, 4, 5], [10, 21, 21, 5, 4], [11, 21, 20, 6, 3]] as [$id, $from, $to, $group, $need]) {
    check("ambil quest $id", $q(14502, $from, $id)->byte() === 0);
    for ($i = 0; $i < $need; $i++) {
        fwrite($s, (new Packet(12501))->encode());
        usleep(1050000);
        call((new Packet(12502))->wInt(150)->wInt(100)->wInt(100)->wInt(100)->wShort(1)->wShort($group)->wByte(0)->wByte(0));
    }
    check("selesai quest $id", $q(14503, $to, $id)->byte() === 0);
}
// --- lanjutan Barat: Fengshu Lin, telur elang, pet ---
$menang = static function (int $group, int $times) use ($s): Packet {
    for ($i = 0; $i < $times; $i++) {
        fwrite($s, (new Packet(12501))->encode());
        usleep(1050000);
        $r = call((new Packet(12502))->wInt(150)->wInt(100)->wInt(100)->wInt(100)->wShort(1)->wShort($group)->wByte(0)->wByte(0));
    }
    return $r;
};
$lompat = static fn(int $map) => call((new Packet(10506))->wShort($map)->wByte(0)->wByte(0)->wInt(64));
$rute = static function (int $quest): array {       // [jumlah portal, peta terakhir]
    $r = call((new Packet(10518))->wByte(2)->wShort($quest));
    check("auto-track quest $quest", $r->byte() === 0);
    $n = $r->byte();
    for ($i = 0, $map = 0; $i < $n; $i++) {
        $r->short(); $map = $r->short(); $r->short();
    }
    return [$n, $map];
};
$tas = static fn(int $wait, int $type, int $slot) => (new Packet(12001))->wByte($wait)->wByte($type)->wShort($slot);
$telur = static fn() => (int)$db->query("SELECT slot FROM items WHERE item_id=30100 AND actor_id=$GLOBALS[actor]")->fetchColumn();
check('ambil quest 20', $q(14502, 20, 20)->byte() === 0);
check('rute ke Fengshu Lin: 1 portal', $rute(20) === [1, 5]);
check('Barat tidak bisa ke peta Timur', $lompat(4)->byte() !== 0 && $lompat(3)->byte() !== 0);
$r = $lompat(5);
file_put_contents(sys_get_temp_dir() . '/pvtk_hutan.bin', $r->encode());
check('pindah ke Fengshu Lin', $r->byte() === 0 && $r->int() === 5);
check('selesai quest 20', $q(14503, 41, 20)->byte() === 0);
$o = call((new Packet(14501))->wShort(41)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_quest.bin', $o->encode());
check('ambil quest 21', $q(14502, 41, 21)->byte() === 0);
$menang(30, 3);
check('dua target: baru satu selesai, ditolak', $q(14503, 41, 21)->byte() === 1);
$menang(31, 3);
$r = $q(14503, 41, 21);
file_put_contents(sys_get_temp_dir() . '/pvtk_telur.bin', $r->encode());
check('selesai quest 21, dapat telur', $r->byte() === 0 && $telur() >= 30);
check('telur tidak bisa dibeli', call((new Packet(12005))->wShort(1)->wInt(30100)->wByte(1)->wByte(0))->byte() === 255);
check('telur tidak bisa dijual', call((new Packet(12006))->wShort(1)->wInt(30100)->wShort($telur())->wByte(1))->byte() === 255);
$slot = $telur();
$r = call($tas(1, 3, $slot)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_menetas.bin', $r->encode());
check('telur menetas', $r->byte() === 1 && $r->byte() === 0 && $r->byte() === 1 && !$telur());
$pet = static fn() => $db->query("SELECT * FROM pets WHERE actor_id=$GLOBALS[actor]")->fetch(PDO::FETCH_ASSOC);
$slot = (int)$pet()['slot'];
$r = call((new Packet(15502))->wShort($slot));
check('lihat pet di tas', $r->byte() === 0 && $r->byte() < 128);
$r = call($tas(2, 1, $slot)->wByte(255)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_pasang.bin', $r->encode());
check('pet dipasang', $r->byte() === 2 && (int)$pet()['slot'] === 1);
check('pet aktif tidak bisa dilepas-bebaskan', call($tas(20, 4, 1)->wInt(24)->wByte(0))->byte() === 255);
$r = call($tas(3, 2, 1)->wByte(0));
check('pet istirahat', $r->byte() === 3 && $r->short() === (int)$pet()['slot'] && (int)$pet()['slot'] >= 30);
call($tas(2, 1, (int)$pet()['slot'])->wByte(255)->wByte(0));
check('ganti nama pet', call((new Packet(15511))->wShort(1)->wStr('Rajawali'))->byte() === 0 && $pet()['name'] === 'Rajawali');
// --- perlengkapan ---
$milik = static fn(int $item) => (int)$db->query("SELECT slot FROM items WHERE item_id=$item AND actor_id=$GLOBALS[actor]")->fetchColumn();
$pakai = static function (int $item) use ($s, $tas, $milik): int {
    fwrite($s, $tas(0, 1, $milik($item))->wByte(255)->wByte(0)->encode());      // klien tidak menunggu balasan
    call(new Packet(5008));
    return $milik($item);
};
$ikon = static fn(string $c) => (int)$db->query("SELECT $c FROM actors WHERE id=$GLOBALS[actor]")->fetchColumn();
check('hadiah quest sesuai kelas (Warrior)', $milik(20400) === 8 && !$milik(20005) && $milik(45301) >= 30 && $milik(2225) >= 30 && $milik(2201) >= 30 && !$milik(45001));
fwrite($s, $tas(0, 2, 8)->wByte(0)->encode());
call(new Packet(5008));
check('lepas pedang awal', $milik(20400) >= 30);
check('pasang pedang', $pakai(20400) === 8 && ($ikon('icon2') >> 6 & 255) === 17);
check('pasang topi', $pakai(45301) === 7);
check('ganti topi: yang lama kembali ke tas', $pakai(2225) === 7 && $milik(45301) >= 30);
check('pasang baju', $pakai(2201) === 5 && ($ikon('icon3') >> 6 & 63) === 16);
check('yang dipakai tidak bisa dijual atau dibuang', call((new Packet(12006))->wShort(2)->wInt(20400)->wShort(8)->wByte(1))->byte() === 255
    && call($tas(20, 4, 8)->wInt(20400)->wByte(0))->byte() === 255);
$db->exec("UPDATE actors SET money=9000 WHERE id=$actor");
$r = call((new Packet(12004))->wShort(3));
file_put_contents(sys_get_temp_dir() . '/pvtk_toko_baju.bin', $r->encode());
check('toko baju', $r->byte() === 0 && $r->byte() > 10);
$r = call((new Packet(12004))->wShort(2));
file_put_contents(sys_get_temp_dir() . '/pvtk_toko_senjata.bin', $r->encode());
check('toko senjata', $r->byte() === 0 && $r->byte() > 5);
$beli = static fn(int $shop, int $item) => call((new Packet(12005))->wShort($shop)->wInt($item)->wByte(1)->wByte(0))->byte();
check('barang toko lain ditolak', $beli(2, 2209) === 255);
check('beli dua golok dan serigala', $beli(2, 20608) === 0 && $beli(2, 45201) === 0 && $beli(2, 31000) === 0);
check('golok menggantikan pedang dua tangan', $pakai(20608) === 8 && $milik(20400) >= 30);
check('golok kedua ke tangan kanan', $pakai(45201) === 10 && $milik(20608) === 8);
check('pedang dua tangan melepas keduanya', $pakai(20400) === 8 && $milik(20608) >= 30 && $milik(45201) >= 30);
check('naik serigala putih', $pakai(31000) === 15 && ($ikon('icon3') >> 22 & 15) === 5);
check('level kurang ditolak', $beli(2, 20408) === 0 && $pakai(20408) >= 30);
fwrite($s, $tas(0, 2, 7)->wByte(0)->encode());
check('lepas topi', call(new Packet(5008))->byte() === 0 && $milik(2225) >= 30);
$pakai(2225);
$r = call((new Packet(12003))->wInt(16));
file_put_contents(sys_get_temp_dir() . '/pvtk_rapi.bin', $r->encode());
check('rapikan tas', $r->byte() === 0 && $milik(20400) === 8);
$r = call((new Packet(12016))->wInt(2201));
file_put_contents(sys_get_temp_dir() . '/pvtk_rincian.bin', $r->encode());
check('rincian barang', $r->byte() === 0 && $r->byte() === 1);
// --- pet lengkap ---
$db->exec("UPDATE actors SET money=100000, level=20 WHERE id=$actor");
$r = call((new Packet(12004))->wShort(4));
file_put_contents(sys_get_temp_dir() . '/pvtk_toko_pet.bin', $r->encode());
check('toko pet', $r->byte() === 0 && $r->byte() === 33);
$beliPet = static fn(int $item, int $n = 1) => call((new Packet(12005))->wShort(4)->wInt($item)->wByte($n)->wByte(0))->byte();
check('beli telur, tiket, batu', $beliPet(30205) === 0 && $beliPet(1011, 3) === 0 && $beliPet(40020, 3) === 0 && $beliPet(40004) === 0);
$aktif = static fn() => $db->query("SELECT * FROM pets WHERE slot=1 AND actor_id=$GLOBALS[actor]")->fetch(PDO::FETCH_ASSOC);
$pakaiPet = static fn(int $wait, int $item) => call($tas($wait, 3, $milik($item))->wShort(1)->wByte(0));
$r = $pakaiPet(12, 1011);
file_put_contents(sys_get_temp_dir() . '/pvtk_tiket.bin', $r->encode());
check('tiket EXP menaikkan level pet', $r->byte() === 12 && $r->int() === 2000 && $r->byte() > 0 && (int)$aktif()['level'] >= 4);
$r = call($tas(12, 8, $milik(1011))->wShort(1)->wByte(0)->wInt(2));
check('dua tiket sekaligus', $r->byte() === 12 && $r->int() === 4000 && !$milik(1011));
$r = $pakaiPet(19, 40020);
file_put_contents(sys_get_temp_dir() . '/pvtk_potensi.bin', $r->encode());
check('Batu Potensi pertama: dua bakat langsung', $r->byte() === 19 && $r->byte() === 0 && $r->byte() === 2 && count(json_decode($aktif()['innate'], true)) === 2);
$lama = $aktif()['innate'];
$r = $pakaiPet(19, 40020);
file_put_contents(sys_get_temp_dir() . '/pvtk_potensi2.bin', $r->encode());
check('Batu Potensi kedua menunggu persetujuan', $r->byte() === 19 && $r->byte() === 2 && $aktif()['innate'] === $lama && $aktif()['pending'] !== '{}');
$baru = $aktif()['pending'];
check('setuju bakat baru', call((new Packet(12022))->wByte((int)$aktif()['id'] % 100)->wByte(1))->byte() === 0 && $aktif()['innate'] === $baru);
check('persetujuan tidak bisa diulang', call((new Packet(12022))->wByte((int)$aktif()['id'] % 100)->wByte(1))->byte() === 255);
$r = call((new Packet(14001))->wShort(2100));
file_put_contents(sys_get_temp_dir() . '/pvtk_pelatih.bin', $r->encode());
check('pelatih pet', $r->short() === 2100 && $r->byte() === 10);
$latih = static fn(int $id, int $level) => call((new Packet(14002))->wShort(2100)->wInt($id)->wByte($level)->wByte(0));
check('latih CON dan HP', $latih(5402, 1)->byte() === 0 && $latih(5402, 2)->byte() === 0 && $latih(5405, 1)->byte() === 0);
check('skill khas tidak bisa dilatih', $latih(5000, 2)->byte() === 255);
check('matikan skill otomatis', call((new Packet(14005))->wByte(1)->wInt(5000))->byte() === 0 && $aktif()['off'] === '[5000]');
check('nyalakan lagi', call((new Packet(14004))->wByte(1)->wInt(5000))->byte() === 0 && $aktif()['off'] === '[]');
$r = call((new Packet(15502))->wShort(1));
file_put_contents(sys_get_temp_dir() . '/pvtk_petlengkap.bin', $r->encode());
check('rincian pet', $r->byte() === 0);
$r = call($tas(1, 3, $milik(30205))->wByte(0));
check('telur panda menetas', $r->byte() === 1 && (int)$db->query("SELECT COUNT(*) FROM pets WHERE species=4 AND actor_id=$actor")->fetchColumn() === 1);
$panda = (int)$db->query("SELECT slot FROM pets WHERE species=4 AND actor_id=$actor")->fetchColumn();
$r = call($tas(13, 3, $milik(40004))->wShort($panda)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_pemurni.bin', $r->encode());
check('Batu Pemurni untuk pet di tas', $r->byte() === 13 && !$milik(40004));
check('batu tanpa pet tujuan ditolak', call($tas(19, 3, $milik(40020))->wShort(77)->wByte(0))->byte() === 255 && $milik(40020));
$db->exec("UPDATE pets SET level=1, exp=0 WHERE slot=1 AND actor_id=$actor");
$db->exec("UPDATE actors SET level=8 WHERE id=$actor");
check('ambil quest 22', $q(14502, 41, 22)->byte() === 0);
$r = $menang(32, 1);
file_put_contents(sys_get_temp_dir() . '/pvtk_petnaik.bin', $r->encode());
check('pet ikut naik level', (int)$pet()['level'] > 1);
check('selesai quest 22', $q(14503, 40, 22)->byte() === 0);
check('ambil quest 23', $q(14502, 40, 23)->byte() === 0);
$menang(36, 5);
check('selesai quest 23', $q(14503, 41, 23)->byte() === 0);
check('ambil quest 24', $q(14502, 41, 24)->byte() === 0);
$lompat(2);
check('selesai quest 24', $q(14503, 21, 24)->byte() === 0);
check('ambil quest 25', $q(14502, 21, 25)->byte() === 0);
$menang(33, 4); $menang(34, 4); $menang(35, 2);
check('selesai quest 25', $q(14503, 21, 25)->byte() === 0);
// --- paket lanjutan: Kapten Tentara Bayaran, dungeon, dan quest tanpa faksi ---
$tawar = static function (int $npc): int { $r = call((new Packet(14501))->wShort($npc)->wByte(0)->wByte(0)); return $r->byte(); };
$db->exec("UPDATE actors SET level=10 WHERE id=$actor");
check('kapten belum menawarkan quest di Lv 10', $tawar(28) === 0 && $q(14502, 28, 170)->byte() === 1);
$db->exec("UPDATE actors SET level=30 WHERE id=$actor");
check('kapten menawarkan awal tiap rangkaian dan buruan', $tawar(28) === 7);
check('ambil quest bandit', $q(14502, 28, 170)->byte() === 0);
$lompat(1);
check('rute quest ke dungeon', $rute(170) === [1, 100]);
$r = $lompat(100);
check('masuk Hutan Peri', $r->byte() === 0);
$d = call((new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_dungeon.bin', $d->encode());
$menang(81, 5); $menang(80, 5);
$lompat(1);
check('selesai quest bandit', $q(14503, 28, 170)->byte() === 0);
$db->exec("UPDATE actors SET exp=0, level=30 WHERE id=$actor");
$r = $menang(82, 1);
check('EXP Lv 30 ke atas tiga kali lipat', $r->byte() === 2 && $r->int() > 0 && $r->int() === 3 * 3 * (int)(1.35 * 15 * 15));
check('sambungan quest Barat (150)', $q(14502, 21, 150)->byte() === 0);
$r = call((new Packet(14001))->wShort(3));
file_put_contents(sys_get_temp_dir() . '/pvtk_skill.bin', $r->encode());
check('guru Warrior: 22 skill', $r->short() === 3 && $r->byte() === 22);
$lompat(2);
$w = call((new Packet(2))->wInt($actor));
file_put_contents(sys_get_temp_dir() . '/pvtk_enter.bin', $w->encode());
$d = call((new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0));
file_put_contents(sys_get_temp_dir() . '/pvtk_world.bin', $d->encode());
check('pulang ke desa', call((new Packet(10506))->wShort(1)->wByte(0)->wByte(0)->wInt(64))->byte() === 0);

// --- faksi Timur: mulai di Desa, lanjut ke Shushan ---
check('buat karakter Timur', call((new Packet(10002))->wByte(0)->wByte(0)->wByte(1)->wInt(1)->wInt(2)->wInt(3)->wStr("E$u")->wStr('dev'))->byte() === 0);
$hapusSurat();
$r = call(new Packet(10001));
$r->byte();
$barat = $actor;
$dbh = new PDO('sqlite:' . (getenv('PVTK_DB') ?: '/tmp/t.sqlite'));
$actor = (int)$dbh->query("SELECT id FROM actors WHERE name='E$u'")->fetchColumn();
$w = call((new Packet(2))->wInt($actor));
file_put_contents(sys_get_temp_dir() . '/pvtk_timur.bin', $w->encode());
check('karakter Timur masuk dunia', $w->byte() === 0);
check('peta awal Timur: Desa', (int)$dbh->query("SELECT map FROM actors WHERE id=$actor")->fetchColumn() === 1);
$desa($rantai, 'Timur desa:');
$senjata = static fn() => (int)$sql->query("SELECT COUNT(*) FROM items WHERE actor_id=$actor AND item_id IN (45101,20005,20400)")->fetchColumn();
check('Timur: satu senjata dari quest desa', $senjata() === 1);
check('Timur: ambil quest penghubung', $q(14502, 6, 253)->byte() === 0);
check('quest beda peta: karakter langsung dijalankan', baca()->type === 10527);
check('Timur: portal ke Shushan', $lompat(3)->byte() === 0);
check('Timur: lapor ke Guest Hall', $q(14503, 31, 253)->byte() === 0);
$o = call((new Packet(14501))->wShort(31)->wByte(0)->wByte(0));
check('Greeter menawarkan quest sambutan', $o->byte() >= 1);
check('guru Hero ada di Shushan', ($r = call((new Packet(14001))->wShort(1)))->short() === 1 && $r->byte() > 0);
check('Timur tidak bisa ke Cổng Làng', call((new Packet(10506))->wShort(2)->wByte(0)->wByte(0)->wInt(64))->byte() !== 0);
foreach ([[14, 31, 31, 0, 0], [249, 31, 30, 0, 0], [15, 30, 30, 7, 2], [16, 30, 30, 0, 0], [18, 30, 30, 9, 2], [250, 30, 30, 0, 0], [251, 30, 30, 0, 0], [19, 30, 30, 10, 1]] as [$id, $from, $to, $group, $need]) {
    check("Timur: ambil quest $id", $q(14502, $from, $id)->byte() === 0);
    for ($i = 0; $group && $i < $need; $i++) {
        fwrite($s, (new Packet(12501))->encode());
        usleep(1050000);
        call((new Packet(12502))->wInt(150)->wInt(100)->wInt(100)->wInt(100)->wShort(1)->wShort($group)->wByte(0)->wByte(0));
    }
    if ($id === 15) {
        check('Timur: hadiah belum dipilih, ditolak', call((new Packet(14503))->wShort($to)->wShort($id)->wInt(-1))->byte() === 1);
        check('Timur: hadiah di luar daftar ditolak', call((new Packet(14503))->wShort($to)->wShort($id)->wInt(20303))->byte() === 1);
    }
    check("Timur: selesai quest $id", $q(14503, $to, $id)->byte() === 0);
    if ($id === 14) {
        check('Timur: quest 14 tidak memberi senjata kedua', $senjata() === 1);
    }
}
foreach ([[26, 30, 50, []], [27, 50, 50, [[40, 5]]], [28, 50, 51, [[41, 5]]], [29, 51, 51, [[42, 5], [43, 5]]], [30, 51, 51, [[44, 1]]],
    [31, 51, 50, [[45, 5], [46, 5], [47, 1]]], [32, 50, 50, [[48, 5]]], [33, 50, 50, [[49, 3]]], [34, 50, 50, [[50, 7]]]] as [$id, $from, $to, $hunts]) {
    check("Timur: ambil quest $id", $q(14502, $from, $id)->byte() === 0);
    if ($id === 26) {
        check('Timur: rute ke Shenjian Guangchang', $rute(26) === [1, 4]);
        $r = $lompat(4);
        file_put_contents(sys_get_temp_dir() . '/pvtk_lapangan.bin', $r->encode());
        check('Timur: pindah ke Shenjian Guangchang', $r->byte() === 0 && $r->int() === 4);
    }
    foreach ($hunts as [$group, $times]) {
        $menang($group, $times);
    }
    check("Timur: selesai quest $id", $q(14503, $to, $id)->byte() === 0);
}
check('Timur: dapat telur', $telur() >= 30);
check('Timur: dapat serigala putih', (int)$dbh->query("SELECT COUNT(*) FROM items WHERE item_id=31000 AND actor_id=$actor")->fetchColumn() === 1);
check('Timur: pulang dua portal', $lompat(3)->byte() === 0 && $lompat(1)->byte() === 0);
$actor = $barat;
call((new Packet(2))->wInt($actor));

$r = call((new Packet(10535))->wInt(0));
check('sumber daya sprite: kosong', $r->byte() === 0);
check('fitur belum ada dijawab error', call(new Packet(11028))->byte() === 255);

check('cek http', call(new Packet(5008))->byte() === 0);
check('reset password diarahkan ke admin', call((new Packet(5009))->wStr('a')->wStr('b'))->byte() === 255);
check('hapus karakter', call((new Packet(10003))->wInt($actor))->byte() === 0);
$l = call(new Packet(10001));
file_put_contents(sys_get_temp_dir() . '/pvtk_list.bin', $l->encode());
check('yang dihapus tidak bisa masuk', call((new Packet(2))->wInt($actor))->byte() === 1);
check('batal hapus', call((new Packet(10004))->wInt($actor))->byte() === 0);
file_put_contents(sys_get_temp_dir() . '/pvtk_area.bin', call(new Packet(5007))->encode());
$t = call(new Packet(5003));
check('mode tamu', $t->byte() === 0);
file_put_contents(sys_get_temp_dir() . '/pvtk_tamu.bin', $t->encode());
check('karakter tamu', call((new Packet(10005))->wByte(0)->wByte(1))->byte() === 0);
