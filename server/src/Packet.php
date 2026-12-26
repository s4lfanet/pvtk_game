<?php
declare(strict_types=1);

/** Format kabel PVTK: [u16 panjang total][u16 tipe][payload], big-endian, string UTF-16BE. */
final class Packet
{
    private int $pos = 0;

    public function __construct(public readonly int $type, private string $data = '') {}

    private function take(int $n): string
    {
        if ($this->pos + $n > strlen($this->data)) {
            throw new UnderflowException("Paket {$this->type} terlalu pendek");
        }
        $s = substr($this->data, $this->pos, $n);
        $this->pos += $n;
        return $s;
    }

    private function uint(int $n): int
    {
        $v = 0;
        foreach (str_split($this->take($n)) as $c) {
            $v = ($v << 8) | ord($c);
        }
        return $v;
    }

    public function byte(): int  { return $this->uint(1); }
    public function short(): int { return $this->uint(2); }
    public function int(): int   { $v = $this->uint(4); return $v >= 0x80000000 ? $v - 0x100000000 : $v; }
    public function long(): int  { return $this->uint(8); }
    public function str(): string
    {
        return mb_convert_encoding($this->take($this->uint(3) * 2), 'UTF-8', 'UTF-16BE');
    }

    public function wByte(int $v): static  { $this->data .= chr($v & 0xFF); return $this; }
    public function wShort(int $v): static { $this->data .= pack('n', $v & 0xFFFF); return $this; }
    public function wInt(int $v): static   { $this->data .= pack('N', $v & 0xFFFFFFFF); return $this; }
    public function wLong(int $v): static  { $this->data .= pack('J', $v); return $this; }
    public function wRaw(string $s): static { $this->data .= $s; return $this; }
    public function wStr(string $s): static
    {
        $u = mb_convert_encoding($s, 'UTF-16BE', 'UTF-8');
        $this->data .= substr(pack('N', intdiv(strlen($u), 2)), 1) . $u;
        return $this;
    }

    public function encode(): string
    {
        $len = strlen($this->data) + 4;
        if ($len > 0xFFFF) {
            throw new LengthException('Paket melebihi 65535 byte');
        }
        return pack('nn', $len, $this->type) . $this->data;
    }
}
