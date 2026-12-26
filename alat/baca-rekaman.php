<?php
declare(strict_types=1);
/**
 * Baca rekaman jaringan (.pcap) milik sendiri, mis. dari PCAPdroid, dan ambil paket game-nya.
 * Pakai: php baca-rekaman.php rekaman.pcap [port, bawaan 30000]
 * Hasil: rekaman.txt (ringkasan) dan rekaman.jsonl (isi paket, aman dikirim untuk dipelajari).
 * Paket login, sesi, daftar karakter, chat, dan surat TIDAK disimpan.
 */
if ($argc < 2 || !is_file($argv[1])) {
    exit("Pakai: php baca-rekaman.php rekaman.pcap [port]\n");
}
$port = (int)($argv[2] ?? 30000);
$private = static fn(int $t): bool => $t === 1 || ($t >= 5000 && $t < 5100) || ($t >= 10001 && $t <= 10005)
    || ($t >= 11007 && $t <= 11020) || $t === 13509;

$f = fopen($argv[1], 'rb');
$head = fread($f, 24);
$magic = bin2hex(substr($head, 0, 4));
$int = match ($magic) {
    'd4c3b2a1', '4d3cb2a1' => 'V',
    'a1b2c3d4', 'a1b23c4d' => 'N',
    default => exit("Bukan file .pcap (format pcapng belum didukung)\n"),
};
$link = unpack($int, $head, 20)[1] & 0xFFFF;
$streams = [];       // "ip:port>ip:port" => [awal seq, [offset => data]]
while (strlen($h = (string)fread($f, 16)) === 16) {
    $size = unpack($int, $h, 8)[1];
    if ($size < 1 || $size > 0x100000) {
        break;
    }
    $p = (string)fread($f, $size);
    $p = match ($link) { 1 => substr($p, 14), 113 => substr($p, 16), 276 => substr($p, 20), default => $p };
    if (strlen($p) < 40 || ord($p[0]) >> 4 !== 4 || ord($p[9]) !== 6) {
        continue;                                    // hanya IPv4 TCP
    }
    $ip = (ord($p[0]) & 15) * 4;
    $p = substr($p, 0, unpack('n', $p, 2)[1]);
    if (strlen($p) < $ip + 20) {
        continue;
    }
    ['a' => $from, 'b' => $to, 'seq' => $seq] = unpack('na/nb/Nseq', $p, $ip);
    if ($from !== $port && $to !== $port) {
        continue;
    }
    $key = inet_ntop(substr($p, 12, 4)) . ":$from>" . inet_ntop(substr($p, 16, 4)) . ":$to";
    $flags = ord($p[$ip + 13]);
    if ($flags & 2) {                                // SYN: koneksi baru
        $n = count($streams);
        $streams["$key#$n"] = [($seq + 1) & 0xFFFFFFFF, []];
        $current[$key] = "$key#$n";
        continue;
    }
    $data = substr($p, $ip + (ord($p[$ip + 12]) >> 4) * 4);
    if ($data !== '' && isset($current[$key])) {     // tanpa SYN batas paket tidak diketahui
        $s = &$streams[$current[$key]];
        $at = ($seq - $s[0]) & 0xFFFFFFFF;
        if ($at < 0x7FFFFFFF && strlen($data) > strlen($s[1][$at] ?? '')) {
            $s[1][$at] = $data;
        }
        unset($s);
    }
}
$base = preg_replace('/\.pcap$/i', '', $argv[1]);
$out = fopen("$base.jsonl", 'wb');
$count = [];
$hidden = 0;
foreach ($streams as $key => [, $parts]) {
    ksort($parts);
    $data = '';
    foreach ($parts as $at => $chunk) {
        $have = strlen($data);
        if ($at > $have) {
            echo "Peringatan: ada bagian hilang di $key, sisanya dilewati\n";
            break;
        }
        $data .= substr($chunk, $have - $at);
    }
    $way = str_contains(explode('>', $key)[0], ":$port") ? 'server' : 'klien';
    for ($i = 0; $i + 4 <= strlen($data); $i += $len) {
        ['len' => $len, 'type' => $type] = unpack('nlen/ntype', $data, $i);
        if ($len < 4 || $i + $len > strlen($data)) {
            break;
        }
        if ($private($type)) {
            $hidden++;
            continue;
        }
        fwrite($out, json_encode(['dari' => $way, 'tipe' => $type, 'isi' => base64_encode(substr($data, $i + 4, $len - 4))]) . "\n");
        $count["$way $type"][] = $len - 4;
    }
}
ksort($count);
$text = "Paket pribadi yang tidak disimpan: $hidden\n";
foreach ($count as $k => $sizes) {
    $text .= sprintf("%-14s %4dx  terbesar %d byte\n", $k, count($sizes), max($sizes));
}
file_put_contents("$base.txt", $text);
echo $text, $count ? "Jadi: $base.jsonl\n" : "Tidak ada paket game di port $port\n";
