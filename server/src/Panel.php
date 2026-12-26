<?php
declare(strict_types=1);

/**
 * Pintu panel admin di dalam proses server game. Browser yang datang ke port game (atau port panel) dikenali dari byte pertamanya:
 * HTTPS dibuka di sini lalu isinya diteruskan ke PHP panel di 127.0.0.1, HTTP biasa dialihkan ke HTTPS.
 * Jadi panel tetap terbuka walau penyedia VPS menutup port 8443.
 */
final class Panel
{
    /** @return 'https'|'http'|null */
    public static function detect(string $first): ?string
    {
        if (str_starts_with($first, "\x16\x03")) {          // TLS ClientHello; paket game pertama selalu jauh lebih pendek dari 0x1603
            return 'https';
        }
        return preg_match('/^(GET|HEAD|POST) /', $first) ? 'http' : null;
    }

    public static function redirect(string $request, string $fallback, int $port): string
    {
        $host = preg_match('/^Host:\s*([A-Za-z0-9.-]+)(?::(\d{1,5}))?\s*$/mi', $request, $m) ? $m[1] . ':' . ($m[2] ?? $port) : "$fallback:$port";
        return "HTTP/1.1 302 Found\r\nLocation: https://$host/\r\nContent-Length: 0\r\nConnection: close\r\n\r\n";
    }

    /** Berkas berisi IP yang boleh membuka panel (dibuat buka-port-panel.sh); tanpa berkas = semua boleh. */
    public static function allowed(string $ip, string $file): bool
    {
        clearstatcache(true, $file);             // file bisa dihapus selagi server hidup
        if (!is_file($file)) {
            return true;
        }
        [$net, $bits] = explode('/', trim((string)file_get_contents($file)) . '/32');
        [$a, $b] = [ip2long($ip), ip2long($net)];
        $mask = (int)$bits === 0 ? 0 : -1 << (32 - (int)$bits);
        return $a !== false && $b !== false && ($a & $mask) === ($b & $mask);
    }

    /** Sertifikat buatan sendiri; dibuat bila belum ada atau rusak. @return string|null pesan kesalahan */
    public static function certificate(string $file, string $host): ?string
    {
        $pem = @file_get_contents($file);
        if ($pem && @openssl_x509_read($pem) && @openssl_pkey_get_private($pem)) {
            return null;
        }
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = $key ? openssl_csr_new(['commonName' => $host], $key, ['digest_alg' => 'sha256']) : false;
        $cert = $csr ? openssl_csr_sign($csr, null, $key, 3650, ['digest_alg' => 'sha256'], random_int(1, PHP_INT_MAX)) : false;
        if (!$cert || !openssl_pkey_export($key, $keyText) || !openssl_x509_export($cert, $certText)) {
            return 'sertifikat gagal dibuat: ' . openssl_error_string();
        }
        umask(0077);
        return @file_put_contents($file, $keyText . $certText) ? null : "tidak bisa menulis $file";
    }

    /** Halaman pengganti bila PHP panel tidak menjawab. */
    public static function down(): string
    {
        $body = '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Panel belum hidup</title>'
            . '<body style="font:17px/1.6 system-ui;max-width:36rem;margin:2rem auto;padding:0 1rem"><h1>Panel belum hidup</h1><p>Server game berjalan, tetapi layanan panelnya mati. Jalankan di VPS:</p>'
            . '<pre style="white-space:pre-wrap">sudo systemctl restart pvtk-admin
sudo journalctl -u pvtk-admin -n 20 --no-pager</pre><p>Lalu muat ulang halaman ini.</p></body></html>';
        return "HTTP/1.1 503 Service Unavailable\r\nContent-Type: text/html; charset=utf-8\r\nContent-Length: " . strlen($body) . "\r\nConnection: close\r\n\r\n$body";
    }
}
