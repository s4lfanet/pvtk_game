<?php
declare(strict_types=1);

/** Pemain lain di peta, gerak, dan chat. */
final class Social
{
    private const CH_WORLD = 1;
    private const CH_AREA = 2;
    private const CH_PRIVATE = 5;

    /** @var array<int,array{send:Closure,actor:array,gx:int,gy:int,chatAt:float,pet:?array}> connId => pemain di dunia */
    private array $players = [];

    public function join(int $conn, Closure $send, array $actor, ?array $pet = null): void
    {
        if (isset($this->players[$conn])) {
            return;
        }
        // karakter yang sama dari koneksi lama: keluarkan dulu
        foreach ($this->players as $id => $p) {
            if ((int)$p['actor']['id'] === (int)$actor['id']) {
                $this->leave($id);
            }
        }
        $me = ['send' => $send, 'actor' => $actor, 'gx' => (int)$actor['gx'], 'gy' => (int)$actor['gy'], 'chatAt' => 0.0, 'pet' => $pet];
        foreach ($this->players as $other) {
            if ($other['actor']['map'] === $actor['map']) {
                $send($this->appear($other));
                $other['send']($this->appear($me));
            }
        }
        $this->players[$conn] = $me;
    }

    public function leave(int $conn): void
    {
        $me = $this->players[$conn] ?? null;
        if (!$me) {
            return;
        }
        unset($this->players[$conn]);
        foreach ($this->players as $other) {
            if ($other['actor']['map'] === $me['actor']['map']) {
                $other['send']((new Packet(10502))->wInt((int)$me['actor']['id']));
            }
        }
    }

    /** Perlengkapan berganti: pakai kode penampilan baru. */
    public function dressed(int $conn, array $actor): void
    {
        if (isset($this->players[$conn])) {
            $this->players[$conn]['actor'] = $actor;
            $this->petChanged($conn, $this->players[$conn]['pet']);
        }
    }

    /** Pet dipasang atau diistirahatkan: gambar ulang pemain ini di layar pemain lain. */
    public function petChanged(int $conn, ?array $pet): void
    {
        if (!isset($this->players[$conn])) {
            return;
        }
        $this->players[$conn]['pet'] = $pet;
        $me = $this->players[$conn];
        foreach ($this->players as $id => $other) {
            if ($id !== $conn && $other['actor']['map'] === $me['actor']['map']) {
                $other['send']($this->appear($me));
            }
        }
    }

    public function moved(int $conn, int $gx, int $gy): void
    {
        if (isset($this->players[$conn])) {
            $this->players[$conn]['gx'] = $gx;
            $this->players[$conn]['gy'] = $gy;
        }
    }

    /** Balasan polling posisi (10505). */
    public function positions(int $conn): ?Packet
    {
        $me = $this->players[$conn] ?? null;
        $others = array_filter(array_diff_key($this->players, [$conn => true]),
            static fn($p) => $me && $p['actor']['map'] === $me['actor']['map']);
        if (!$others) {
            return null;
        }
        $out = (new Packet(10505))->wShort(count($others));
        foreach ($others as $p) {
            $out->wInt((int)$p['actor']['id'])->wByte($p['gx'])->wByte($p['gy'])->wByte(0);
        }
        return $out;
    }

    /** Model.fromBytes + pet, mercenary, remark, enchant, ikon pet. */
    private function appear(array $p): Packet
    {
        $a = $p['actor'];
        $out = (new Packet(10501))
            ->wByte(0)->wInt((int)$a['id'])->wStr($a['name'])->wStr('')->wStr('')
            ->wByte((int)$a['level'])->wByte(0)
            ->wInt((int)$a['icon1'])->wInt((int)$a['icon2'])->wInt((int)$a['icon3'])
            ->wInt(0)->wInt(0)->wByte(0)          // setting, status, mode
            ->wInt(-1)                            // tanpa negara
            ->wByte($p['gx'])->wByte($p['gy'])->wByte(0);
        if ($p['pet']) {
            $out->wByte(1)->wStr($p['pet'][0])->wInt($p['pet'][1]);
        } else {
            $out->wByte(-1);
        }
        return $out->wByte(0)->wStr('')->wInt(0)->wShort(0);
    }

    public function chat(int $conn, int $channel, string $text, int $target): void
    {
        $me = $this->players[$conn] ?? null;
        $text = mb_substr(trim($text), 0, 80);
        if (!$me || $text === '' || microtime(true) - $me['chatAt'] < 1.0) {
            return;
        }
        $this->players[$conn]['chatAt'] = microtime(true);
        $id = (int)$me['actor']['id'];
        $flag = (int)$me['actor']['sex'] === 1 ? 16 : 0;

        if ($channel === self::CH_WORLD || $channel === self::CH_AREA) {
            $type = $channel === self::CH_WORLD ? 13510 : 13511;
            foreach ($this->players as $p) {
                if ($channel === self::CH_AREA && $p['actor']['map'] !== $me['actor']['map']) {
                    continue;
                }
                $p['send']($this->message($type, $id, $me['actor']['name'], $flag, $text));
            }
        } elseif ($channel === self::CH_PRIVATE) {
            foreach ($this->players as $p) {
                if ((int)$p['actor']['id'] === $target) {
                    $p['send']($this->message(13514, $id, $me['actor']['name'], $flag, $text));
                    $me['send']($this->message(13514, $target, $p['actor']['name'], $flag | 2, $text));
                }
            }
        }
        // saluran negara/tim/aliansi belum ada
    }

    private function message(int $type, int $id, string $name, int $flag, string $text): Packet
    {
        return (new Packet($type))->wByte(1)->wInt($id)->wStr($name)->wShort($flag)
            ->wStr($text)->wByte(0)->wStr('');
    }
}
