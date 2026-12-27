<?php
declare(strict_types=1);
// Surat, teman, gudang, peringkat, lupakan skill. Server kosong: PVTK_OPEN_REGISTER=1 pvtk-server
require __DIR__ . '/../src/Packet.php';

function check(string $l, bool $ok): void { echo ($ok ? 'OK   ' : 'GAGAL') . " $l\n"; if (!$ok) exit(1); }
/** Kirim, lalu tunggu balasan bertipe sama (atau $want). */
function ask($s, ?Packet $p, int $want): Packet
{
    if ($p) fwrite($s, $p->encode());
    while (true) {
        $h = stream_get_contents($s, 4);
        if (strlen($h) < 4) { echo "GAGAL menunggu $want\n"; exit(1); }
        ['len' => $len, 'type' => $type] = unpack('nlen/ntype', $h);
        $body = $len > 4 ? stream_get_contents($s, $len - 4) : '';
        if ($type === $want) {
            file_put_contents(sys_get_temp_dir() . "/pvtk_f$type.bin", $h . $body);
            return new Packet($type, $body);
        }
    }
}
function player(string $u, bool $new = true): array
{
    $s = stream_socket_client('tcp://127.0.0.1:30000') ?: exit("server mati\n");
    stream_set_timeout($s, 3);
    if ($new) ask($s, (new Packet(5001))->wStr($u)->wStr('rahasia1'), 5001);
    $r = ask($s, (new Packet(5002))->wStr($u)->wStr('rahasia1'), 5002); $r->byte();
    ask($s, (new Packet(1))->wLong($r->long())->wInt($r->int()), 1);
    if ($new) {
        $c = ask($s, (new Packet(10002))->wByte(0)->wByte(1)->wByte(3)->wInt(1)->wInt(2)->wInt(3)->wStr("N$u")->wStr('dev'), 10002); $c->byte();
        $d = new PDO('sqlite:' . getenv('PVTK_DB'), null, null, [PDO::ATTR_TIMEOUT => 5]);
        check('pemain baru mendapat surat sambutan', (int)$d->query("SELECT COUNT(*) FROM mails WHERE title='Gift from admin' AND silver=500")->fetchColumn() === 1);
        $d->exec('DELETE FROM mails'); // sebelum masuk dunia, supaya pemberitahuannya tidak ikut terkirim
    } else {
        $c = ask($s, new Packet(10001), 10001); $c->byte();
    }
    $id = $c->int();
    ask($s, (new Packet(2))->wInt($id), 2);
    ask($s, (new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0), 10503);
    return [$s, $id];
}
$db = new PDO('sqlite:' . getenv('PVTK_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
$one = fn(string $sql) => (int)$db->query($sql)->fetchColumn();
$n = random_int(1000, 99999);
[$a, $idA] = player("a$n");
[$b, $idB] = player("b$n");
check('nomor karakter dikenali klien', $idA > 1000 && $idB > 1000);
$db->exec("UPDATE actors SET money=1000 WHERE id IN ($idA,$idB)");
$db->exec("DELETE FROM items WHERE actor_id IN ($idA,$idB)");
$db->exec("INSERT INTO items VALUES($idA,30,1,10),($idA,31,45101,1),($idA,32,2,5)");
$money = fn(int $id) => $one("SELECT money FROM actors WHERE id=$id");
$have = fn(int $id, int $item) => $one("SELECT COALESCE(SUM(qty),0) FROM items WHERE actor_id=$id AND item_id=$item");

// surat
$kirim = static function (string $text, int $silver, int $ask, array $items, string $to) use ($a): int {
    $p = (new Packet(11009))->wStr($text)->wInt(0)->wInt(0)->wInt($silver)->wInt(0)->wInt(0)->wInt($ask)->wByte(count($items));
    foreach ($items as [$slot, $id, $count]) $p->wShort($slot)->wInt($id)->wByte($count);
    return ask($a, $p->wByte(2)->wStr($to), 11009)->byte();
};
check('surat ke nama asing ditolak', $kirim('hai', 0, 0, [], 'tidakada') === 255);
check('surat ke diri sendiri ditolak', $kirim('hai', 0, 0, [], "Na$n") === 255);
check('silver melebihi milik ditolak', $kirim('hai', 5000, 0, [], "Nb$n") === 255);
check('silver minus ditolak', $kirim('hai', -5, 0, [], "Nb$n") === 255 && $money($idA) === 1000);
check('barang palsu ditolak', $kirim('hai', 0, 0, [[30, 2, 1]], "Nb$n") === 255);
check('jumlah berlebih ditolak dan tas utuh', $kirim('hai', 0, 0, [[30, 1, 4], [32, 2, 9]], "Nb$n") === 255 && $have($idA, 1) === 10);
check('slot yang sama dua kali tidak menggandakan', $kirim('hai', 0, 0, [[30, 1, 6], [30, 1, 6]], "Nb$n") === 255 && $have($idA, 1) === 10);
check('kirim silver dan barang', $kirim('hadiah untukmu', 200, 0, [[30, 1, 4], [31, 45101, 1]], "Nb$n") === 0);
check('pengirim berkurang', $money($idA) === 800 && $have($idA, 1) === 6 && $have($idA, 45101) === 0);
$r = ask($b, null, 11014);
$mail = $r->long();
check('penerima diberi tahu', $r->str() === "Na$n");
$r = ask($b, new Packet(11031), 11031);
check('jumlah belum dibaca', $r->byte() === 0 && $r->byte() === 1);
$r = ask($b, (new Packet(11007))->wByte(32)->wByte(8)->wShort(1), 11007);
check('daftar surat', $r->short() === 1 && $r->byte() === 1 && $r->long() === $mail && $r->str() === "Na$n" && $r->byte() === 2);
$r = ask($b, (new Packet(11008))->wLong($mail), 11008);
check('isi surat', $r->byte() === 0 && $r->int() === $idA && $r->int() === 32 && $r->byte() === 0 && $r->str() === 'hadiah untukmu');
check('rincian barang surat', ask($b, (new Packet(11034))->wLong($mail)->wByte(1), 11034)->byte() === 0);
check('hapus surat berisi ditolak', ask($b, (new Packet(11013))->wLong($mail), 11013)->byte() === 255);
$ambil = fn($s, int $id) => ask($s, (new Packet(11011))->wLong($id)->wByte(0)->wByte(1)->wInt(0), 11011);
check('orang lain tidak bisa mengambil', $ambil($a, $mail)->byte() === 255);
$r = $ambil($b, $mail);
check('ambil isi surat', $r->byte() === 0 && $r->int() === 0 && $r->int() === 0 && $r->int() === 1200 && $r->byte() === 2);
check('barang pindah', $have($idB, 1) === 4 && $have($idB, 45101) === 1 && $money($idB) === 1200);
check('ambil dua kali ditolak', $ambil($b, $mail)->byte() === 255);

check('kirim dengan tagihan', $kirim('beli ya', 0, 300, [[32, 2, 5]], "Nb$n") === 0);
$mail = ask($b, null, 11014)->long();
check('bayar tagihan', $ambil($b, $mail)->byte() === 0 && $money($idB) === 900 && $have($idB, 2) === 5);
$paid = ask($a, null, 11014)->long();
check('pembayaran sampai', $ambil($a, $paid)->byte() === 0 && $money($idA) === 1100);
check('kirim lalu dikembalikan', $kirim('salah', 100, 0, [[30, 1, 1]], "Nb$n") === 0);
$mail = ask($b, null, 11014)->long();
check('kembalikan', ask($b, (new Packet(11012))->wLong($mail), 11012)->byte() === 0);
$back = ask($a, null, 11014)->long();
check('barang kembali', $ambil($a, $back)->byte() === 0 && $money($idA) === 1100 && $have($idA, 1) === 6);
check('surat teks', $kirim('halo', 0, 0, [], "Nb$n") === 0);
$mail = ask($b, null, 11014)->long();
check('hapus surat', ask($b, (new Packet(11013))->wLong($mail), 11013)->byte() === 0 && $one('SELECT COUNT(*) FROM mails') === 0);

// teman dan blokir
$daftar = static function (int $kind) use ($a): Packet { return ask($a, (new Packet(13529))->wByte($kind)->wByte(8)->wShort(1), 13529); };
check('daftar teman kosong', $daftar(0)->short() === 0);
check('tambah teman', ask($a, (new Packet(13530))->wByte(0)->wByte(2)->wStr("Nb$n"), 13530)->byte() === 0);
$r = $daftar(0);
check('teman tampil online', $r->short() === 1 && $r->byte() === 1 && $r->int() === $idB && $r->str() === "Nb$n" && $r->byte() === 1 && $r->byte() === 0 && $r->byte() === 1);
$r = ask($a, (new Packet(13532))->wInt($idB), 13532);
check('lihat pemain lain', $r->byte() === 1 && $r->int() === $idB);
check('pemain offline tidak bisa dilihat', ask($a, (new Packet(13532))->wInt(999999), 13532)->byte() === 0);
check('pet pemain tanpa pet', ask($a, (new Packet(15512))->wByte(4)->wInt($idB), 15512)->byte() === 255);
check('B memblokir A', ask($b, (new Packet(13530))->wByte(1)->wByte(1)->wInt($idA), 13530)->byte() === 0);
check('surat dari yang diblokir ditolak', $kirim('halo', 0, 0, [], "Nb$n") === 255);
fwrite($a, (new Packet(13509))->wByte(5)->wStr('kena blokir')->wByte(0)->wInt($idB)->encode());
sleep(2);
check('hapus blokir', ask($b, (new Packet(13531))->wByte(1)->wInt($idA), 13531)->byte() === 0);
fwrite($a, (new Packet(13509))->wByte(5)->wStr('sudah boleh')->wByte(0)->wInt($idB)->encode());
$c = ask($b, null, 13514); $c->byte(); $c->int(); $c->str(); $c->short();
check('hanya chat setelah blokir dihapus yang sampai', $c->str() === 'sudah boleh');

// gudang
$geser = fn(int $put, int $slot) => ask($a, (new Packet(12018))->wByte($put)->wShort($slot), 12018)->byte();
check('gudang kosong', ($r = ask($a, new Packet(12017), 12017))->byte() === 0 && $r->byte() === 0);
check('simpan ke gudang', $geser(1, 30) === 0 && $one("SELECT slot FROM items WHERE actor_id=$idA AND item_id=1") === 90);
check('gudang berisi', ($r = ask($a, new Packet(12017), 12017))->byte() === 0 && $r->byte() === 1 && $r->short() === 6);
check('simpan slot kosong ditolak', $geser(1, 30) === 255);
check('rapikan tas tidak menyentuh gudang', ask($a, new Packet(12003), 12003)->byte() === 0 && $one("SELECT slot FROM items WHERE actor_id=$idA AND item_id=1") === 90);
check('barang gudang tidak bisa dikirim', $kirim('x', 0, 0, [[90, 1, 1]], "Nb$n") === 255);
$db->exec("INSERT INTO items VALUES($idA,30,1,2)");
check('ambil dari gudang ditumpuk', $geser(0, 90) === 0 && $one("SELECT qty FROM items WHERE actor_id=$idA AND slot=30") === 8);

// peringkat, skill, bantuan
check('jenis peringkat', ask($a, new Packet(13541), 13541)->byte() === 4);
$db->exec("UPDATE actors SET level=30 WHERE id=$idB");
$r = ask($a, (new Packet(13542))->wByte(1)->wByte(0)->wByte(10)->wShort(1), 13542);
check('peringkat level', $r->short() >= 2 && $r->byte() === 2 && $r->str() === 'Name' && $r->str() === 'Level');
check('halaman jauh kosong', ($r = ask($a, (new Packet(13542))->wByte(1)->wByte(0)->wByte(10)->wShort(50), 13542))->short() >= 2 && $r->byte() === 2);
check('peringkat sendiri', str_contains(ask($b, (new Packet(13543))->wByte(1), 13543)->str(), 'your rank is '));
$r = ask($a, (new Packet(14001))->wShort(3), 14001); $r->short(); $r->byte(); $r->byte();
$skill = $r->short();
$db->exec("INSERT INTO skills VALUES($idA,$skill,2)");
$r = ask($a, (new Packet(14006))->wInt($skill)->wByte(0), 14006);
check('turunkan skill satu level', $r->byte() === 0 && $r->int() === $skill && $one("SELECT level FROM skills WHERE actor_id=$idA") === 1);
check('lupakan skill', ask($a, (new Packet(14003))->wInt($skill)->wByte(0), 14003)->byte() === 0 && $one("SELECT COUNT(*) FROM skills WHERE actor_id=$idA") === 0);
check('bantuan', ($r = ask($a, (new Packet(16005))->wInt(0), 16005))->int() === 0 && $r->str() === 'Help' && $r->byte() > 3);

// menu yang belum ada tetap dijawab supaya layar tidak beku
foreach ([15506 => 0, 11024 => 255, 13523 => 255, 11020 => 0, 14512 => 0, 15503 => 0, 11519 => 255, 13002 => 255, 15034 => 255] as $kind => $first) {
    check("menu $kind dijawab", ask($a, new Packet($kind), $kind)->byte() === $first);
}

// keluar ke daftar karakter, lalu surat menunggu saat masuk lagi
fclose($b); usleep(200000);
check('surat ke pemain offline', $kirim('sampai nanti', 0, 0, [], "Nb$n") === 0);
[$b] = player("b$n", false);
check('kabar surat saat masuk', ($r = ask($b, null, 11014))->long() > 0 && $r->str() === "Na$n");
// --- peti hadiah ---
$db->exec("INSERT INTO items(actor_id,slot,item_id,qty) VALUES($idA,80,40048,1)");
$r = ask($a, (new Packet(12001))->wByte(4)->wByte(3)->wShort(80)->wByte(0), 12001);
check('buka peti: dua barang baru', $r->byte() === 4 && $r->byte() === 0 && $r->byte() === 2 && $r->byte() === 1 && $r->byte() === 20);
check('peti habis, isinya masuk tas', $one("SELECT COUNT(*) FROM items WHERE actor_id=$idA AND item_id=40048") === 0 && $one("SELECT SUM(qty) FROM items WHERE actor_id=$idA AND item_id=3") >= 10);
// --- hadiah waktu online ---
check('hadiah online belum waktunya', ($r = ask($a, new Packet(11109), 11109))->byte() === 1 && $r->long() > 500000);
$db->exec("UPDATE online_gifts SET since=0 WHERE actor_id=$idA");
$r = ask($a, new Packet(11109), 11109);
check('hadiah online pertama masuk tas', $r->byte() === 0 && $r->byte() === 1 && $one("SELECT COUNT(*) FROM items WHERE actor_id=$idA AND item_id=40106") === 1 && $one("SELECT stage FROM online_gifts WHERE actor_id=$idA") === 1);
$r = ask($a, (new Packet(3))->wByte(1), 3);
check('keluar ke daftar karakter', $r->byte() === 1 && $r->byte() === 0 && ask($a, new Packet(10001), 10001)->byte() === 1);
check('teman kini offline', ($r = ask($b, (new Packet(13532))->wInt($idA), 13532))->byte() === 0);
