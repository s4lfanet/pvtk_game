<?php
declare(strict_types=1);

/**
 * Pintu panel admin di dalam proses server game. Browser yang datang ke port game (atau port panel) dikenali dari byte pertamanya:
 * HTTPS diteruskan ke socat di 127.0.0.1, HTTP biasa dialihkan ke HTTPS. Jadi panel tetap terbuka walau penyedia VPS menutup port 8443.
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
        if (!is_file($file)) {
            return true;
        }
        [$net, $bits] = explode('/', trim((string)file_get_contents($file)) . '/32');
        [$a, $b] = [ip2long($ip), ip2long($net)];
        $mask = (int)$bits === 0 ? 0 : -1 << (32 - (int)$bits);
        return $a !== false && $b !== false && ($a & $mask) === ($b & $mask);
    }
}
