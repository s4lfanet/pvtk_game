<?php
declare(strict_types=1);
// Dua pemain sekaligus. Server: PVTK_OPEN_REGISTER=1 php server.php
require __DIR__ . '/../src/Packet.php';

function send($s, Packet $p): void { fwrite($s, $p->encode()); }
function recv($s, int $want): Packet
{
    while (true) {
        $h = stream_get_contents($s, 4);
        if (strlen($h) < 4) { echo "GAGAL menunggu $want\n"; exit(1); }
        ['len' => $len, 'type' => $type] = unpack('nlen/ntype', $h);
        $body = $len > 4 ? stream_get_contents($s, $len - 4) : '';
        if ($type === $want) {
            file_put_contents(sys_get_temp_dir() . "/pvtk_$type.bin", $h . $body);
            return new Packet($type, $body);
        }
    }
}
function player(string $u): array
{
    $s = stream_socket_client('tcp://127.0.0.1:30000') ?: exit("server mati\n");
    stream_set_timeout($s, 3);
    send($s, (new Packet(5001))->wStr($u)->wStr('rahasia1')); recv($s, 5001);
    send($s, (new Packet(5002))->wStr($u)->wStr('rahasia1'));
    $r = recv($s, 5002); $r->byte();
    send($s, (new Packet(1))->wLong($r->long())->wInt($r->int())); recv($s, 1);
    send($s, (new Packet(10002))->wByte(0)->wByte(1)->wByte(3)->wInt(1)->wInt(2)->wInt(3)->wStr("N$u")->wStr('dev'));
    $c = recv($s, 10002); $c->byte(); $id = $c->int();
    (new PDO('sqlite:' . getenv('PVTK_DB'), null, null, [PDO::ATTR_TIMEOUT => 5]))->exec('DELETE FROM mails');
    send($s, (new Packet(2))->wInt($id)); recv($s, 2);
    send($s, (new Packet(10503))->wShort(1)->wByte(0)->wInt(15360)->wByte(0)->wByte(0)); recv($s, 10503);
    return [$s, $id];
}
function check(string $l, bool $ok): void { echo ($ok ? 'OK   ' : 'GAGAL') . " $l\n"; if (!$ok) exit(1); }

$n = random_int(1000, 99999);
[$a, $idA] = player("a$n");
[$b, $idB] = player("b$n");
$x = recv($a, 10501); $x->byte();
check('A melihat B muncul', $x->int() === $idB);
$x = recv($b, 10501); $x->byte();
check('B melihat A', $x->int() === $idA);
send($a, (new Packet(10504))->wByte(3)->wByte(4));
usleep(100000);                            // dua koneksi dilayani bersamaan, jadi tunggu gerakan A tercatat
send($b, new Packet(10505));
$m = recv($b, 10505);
check('B menerima posisi A', $m->short() === 1 && $m->int() === $idA && $m->byte() === 3 && $m->byte() === 4);
send($a, (new Packet(13509))->wByte(1)->wStr('halo semua')->wByte(0));
$c = recv($b, 13510); $c->byte(); $c->int(); $c->str(); $c->short();
check('chat dunia sampai', $c->str() === 'halo semua');
sleep(2);
send($b, (new Packet(13509))->wByte(5)->wStr('pm')->wByte(0)->wInt($idA));
recv($a, 13514);
check('chat pribadi sampai', true);
fclose($a);
check('B diberi tahu A keluar', recv($b, 10502)->int() === $idA);
