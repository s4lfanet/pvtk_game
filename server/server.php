<?php
declare(strict_types=1);

require __DIR__ . '/src/Packet.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/World.php';
require __DIR__ . '/src/Social.php';
require __DIR__ . '/src/Stats.php';
require __DIR__ . '/src/Monsters.php';
require __DIR__ . '/src/Data.php';
require __DIR__ . '/src/Pets.php';
require __DIR__ . '/src/Gear.php';
require __DIR__ . '/src/Library.php';
require __DIR__ . '/src/Items.php';
require __DIR__ . '/src/Quests.php';
require __DIR__ . '/src/Sprites.php';
require __DIR__ . '/src/Skills.php';
require __DIR__ . '/src/Unsupported.php';
require __DIR__ . '/src/Panel.php';
require __DIR__ . '/src/GameServer.php';

$config = require __DIR__ . '/config.php';
$game = new GameServer(new Database($config['db']), $config);

$listen = stream_socket_server("tcp://0.0.0.0:{$config['port']}", $errno, $errstr);
if (!$listen) {
    fwrite(STDERR, "Gagal listen: $errstr\n");
    exit(1);
}
echo "PVTK server listen di port {$config['port']}\n";

$doors = [$listen];
if ($config['panel_port']) {
    if ($door = @stream_socket_server("tcp://0.0.0.0:{$config['panel_port']}", $errno, $errstr)) {
        $doors[] = $door;
        echo "Panel admin di port {$config['panel_port']}, dan juga lewat port {$config['port']}\n";
    } else {
        echo "Port panel {$config['panel_port']} tidak bisa dibuka: $errstr\n";
    }
}
$panelFile = dirname($config['db']) . '/panel-ip';
$panelCert = dirname($config['db']) . '/panel.pem';
$panelOn = $config['panel_backend'] > 0;
if ($panelOn && ($why = Panel::certificate($panelCert, $config['public_ip']))) {
    $panelOn = false;
    echo "Panel admin mati: $why\n";
}
$peer = [];                                  // koneksi browser <=> koneksi ke panel

$socks = $buf = $state = $queue = [];
$close = function (int $id) use (&$close, &$peer, &$socks, &$buf, &$state, &$queue, $game) {
    if (!isset($socks[$id])) {
        return;
    }
    fclose($socks[$id]);
    unset($socks[$id], $buf[$id], $state[$id], $queue[$id]);
    $game->social->leave($id);
    if (isset($peer[$id])) {
        $other = $peer[$id];
        unset($peer[$id], $peer[$other]);
        if (($queue[$other] ?? '') === '') {
            $close($other);
        } else {
            $state[$other]['last'] = true;       // kirim sisanya dulu, baru tutup
        }
    }
};
$send = function (int $id, Packet $p) use (&$socks, &$queue) {
    if (isset($socks[$id])) {
        $queue[$id] .= $p->encode();
    }
};

while (true) {
    $e = null;
    foreach ($state as $id => $st) {
        if (time() - $st['seen'] > 300) {
            $close($id); // putuskan koneksi menganggur
        }
    }
    $w = [];
    foreach ($queue as $id => $data) {
        if (strlen($data) > 262144 && !isset($peer[$id]) && empty($state[$id]['last'])) {
            $close($id); // klien tidak membaca
        } elseif ($data !== '') {
            $w[] = $socks[$id];
        }
    }
    $read = $doors;
    foreach ($socks as $id => $s) {
        if (empty($state[$id]['last']) && (!isset($peer[$id]) || strlen($queue[$peer[$id]] ?? '') < 262144)) {
            $read[] = $s;                        // berhenti membaca bila sisi seberang belum menghabiskan antrean
        }
    }
    if (stream_select($read, $w, $e, 30) === false) {
        break;
    }
    foreach ($w ?? [] as $s) {
        $id = (int)$s;
        if (!isset($socks[$id]) || !empty($state[$id]['handshake'])) {
            continue;
        }
        // TLS menuntut percobaan ulang dengan potongan yang persis sama
        $state[$id]['part'] ??= isset($state[$id]['tls']) ? substr($queue[$id], 0, 8192) : null;
        $n = @fwrite($s, $state[$id]['part'] ?? $queue[$id]);
        if ($n) {
            $state[$id]['part'] = null;
        }
        if ($n === false) {
            $close($id);
            continue;
        }
        $queue[$id] = substr($queue[$id], $n);
        if ($queue[$id] === '' && !empty($state[$id]['last'])) {
            $close($id);
        }
    }
    foreach ($read as $s) {
        if (in_array($s, $doors, true)) {
            if ($c = @stream_socket_accept($s, 0, $from)) {
                if (count($socks) >= 200) {
                    fclose($c);
                    continue;
                }
                stream_set_blocking($c, false);
                $id = (int)$c;
                $socks[$id] = $c;
                $buf[$id] = '';
                $queue[$id] = '';
                $state[$id] = ['ip' => preg_replace('/:\d+$/', '', $from), 'seen' => time(),
                    'id' => $id, 'send' => fn (Packet $p) => $send($id, $p), 'door' => $s, 'new' => true];
            }
            continue;
        }
        $id = (int)$s;
        if (!isset($socks[$id])) {
            continue;
        }
        if (!empty($state[$id]['new']) && $panelOn) {
            $kind = Panel::detect((string)stream_socket_recvfrom($s, 8, STREAM_PEEK));
            if ($kind === 'https') {
                $state[$id]['new'] = false;
                if (!Panel::allowed($state[$id]['ip'], $panelFile)) {
                    $close($id);
                    continue;
                }
                stream_context_set_option($s, ['ssl' => ['local_cert' => $panelCert, 'verify_peer' => false]]);
                $state[$id]['tls'] = $state[$id]['handshake'] = true;
            }
        }
        if (!empty($state[$id]['handshake'])) {
            $ready = @stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_SERVER | STREAM_CRYPTO_METHOD_TLSv1_3_SERVER);
            if ($ready === false) {
                $close($id);
            } elseif ($ready === true) {
                $state[$id]['handshake'] = false;
                $up = @stream_socket_client("tcp://127.0.0.1:{$config['panel_backend']}", $errno, $errstr, 1);
                if ($up) {
                    stream_set_blocking($up, false);
                    $other = (int)$up;
                    $socks[$other] = $up;
                    $buf[$other] = $queue[$other] = '';
                    $state[$other] = ['ip' => '', 'seen' => time(), 'id' => $other, 'send' => static fn () => null];
                    $peer[$id] = $other;
                    $peer[$other] = $id;
                } else {
                    echo "Panel admin tidak menjawab di 127.0.0.1:{$config['panel_backend']}: $errstr\n";
                    $state[$id]['down'] = true;
                }
            }
            continue;
        }
        $chunk = fread($s, 8192);
        if (isset($state[$id]['tls']) && is_string($chunk)) {
            while (is_string($more = fread($s, 8192)) && $more !== '') {   // sisa satu rekaman TLS tidak terlihat oleh stream_select
                $chunk .= $more;
            }
            if ($chunk === '' && !feof($s)) {
                continue;                        // hanya pesan TLS, belum ada isi
            }
        }
        if ($chunk === '' || $chunk === false) {
            $close($id);
            continue;
        }
        $state[$id]['seen'] = time();
        if (!empty($state[$id]['down'])) {
            $queue[$id] = Panel::down();
            $state[$id]['last'] = true;
            continue;
        }
        if (isset($peer[$id])) {
            $queue[$peer[$id]] .= $chunk;
            continue;
        }
        if (!empty($state[$id]['new'])) {
            $state[$id]['new'] = false;
            $kind = $panelOn ? Panel::detect($chunk) : null;
            if ($kind === 'http') {
                $queue[$id] = Panel::redirect($chunk, $config['public_ip'], $state[$id]['door'] === $listen ? $config['port'] : $config['panel_port']);
                $state[$id]['last'] = true;
                continue;
            }
            if ($kind || $state[$id]['door'] !== $listen) {     // port panel hanya untuk panel
                $close($id);
                continue;
            }
        }
        $buf[$id] .= $chunk;
        while (strlen($buf[$id]) >= 4) {
            ['len' => $len, 'type' => $type] = unpack('nlen/ntype', $buf[$id]);
            if ($len < 4) {
                $close($id);
                continue 2;
            }
            if (strlen($buf[$id]) < $len) {
                break;
            }
            $payload = substr($buf[$id], 4, $len - 4);
            $buf[$id] = substr($buf[$id], $len);
            echo "<- $type (" . ($len - 4) . " byte)\n"; // payload tidak dicatat: berisi password
            try {
                if ($reply = $game->handle(new Packet($type, $payload), $state[$id])) {
                    $send($id, $reply);
                    echo "-> {$reply->type}\n";
                }
            } catch (Throwable $t) {
                echo "  error: {$t->getMessage()}\n";
                $close($id);
                continue 2;
            }
        }
    }
}
