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
require __DIR__ . '/src/Items.php';
require __DIR__ . '/src/Quests.php';
require __DIR__ . '/src/Sprites.php';
require __DIR__ . '/src/Skills.php';
require __DIR__ . '/src/Unsupported.php';
require __DIR__ . '/src/GameServer.php';

$config = require __DIR__ . '/config.php';
$game = new GameServer(new Database($config['db']), $config);

$listen = stream_socket_server("tcp://0.0.0.0:{$config['port']}", $errno, $errstr);
if (!$listen) {
    fwrite(STDERR, "Gagal listen: $errstr\n");
    exit(1);
}
echo "PVTK server listen di port {$config['port']}\n";

$socks = $buf = $state = $queue = [];
$close = function (int $id) use (&$socks, &$buf, &$state, &$queue, $game) {
    if (!isset($socks[$id])) {
        return;
    }
    fclose($socks[$id]);
    unset($socks[$id], $buf[$id], $state[$id], $queue[$id]);
    $game->social->leave($id);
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
    $read = [...array_values($socks), $listen];
    $w = [];
    foreach ($queue as $id => $data) {
        if (strlen($data) > 262144) {
            $close($id); // klien tidak membaca
        } elseif ($data !== '') {
            $w[] = $socks[$id];
        }
    }
    $read = [...array_values($socks), $listen];
    if (stream_select($read, $w, $e, 30) === false) {
        break;
    }
    foreach ($w ?? [] as $s) {
        $id = (int)$s;
        if (!isset($socks[$id])) {
            continue;
        }
        $n = @fwrite($s, $queue[$id]);
        if ($n === false) {
            $close($id);
            continue;
        }
        $queue[$id] = substr($queue[$id], $n);
    }
    foreach ($read as $s) {
        if ($s === $listen) {
            if ($c = stream_socket_accept($listen, 0, $peer)) {
                if (count($socks) >= 100) {
                    fclose($c);
                    continue;
                }
                stream_set_blocking($c, false);
                $id = (int)$c;
                $socks[$id] = $c;
                $buf[$id] = '';
                $queue[$id] = '';
                $state[$id] = ['ip' => preg_replace('/:\d+$/', '', $peer), 'seen' => time(),
                    'id' => $id, 'send' => fn (Packet $p) => $send($id, $p)];
            }
            continue;
        }
        $id = (int)$s;
        if (!isset($socks[$id])) {
            continue;
        }
        $chunk = fread($s, 8192);
        if ($chunk === '' || $chunk === false) {
            $close($id);
            continue;
        }
        $buf[$id] .= $chunk;
        $state[$id]['seen'] = time();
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
