<?php

namespace App\Smpp;

/** Cursor over a PDU body; reading past the end throws rather than inventing zeros. */
final class Reader
{
    private int $pos = 0;

    public function __construct(private string $data)
    {
    }

    public function done(): bool
    {
        return $this->pos >= strlen($this->data);
    }

    public function byte(): int
    {
        return ord($this->bytes(1));
    }

    public function cstr(): string
    {
        $end = strpos($this->data, "\0", $this->pos);
        if ($end === false) {
            throw new \UnexpectedValueException('unterminated C-octet string');
        }
        $s = substr($this->data, $this->pos, $end - $this->pos);
        $this->pos = $end + 1;

        return $s;
    }

    public function bytes(int $n): string
    {
        if ($this->pos + $n > strlen($this->data)) {
            throw new \UnexpectedValueException('PDU body too short');
        }
        $s = substr($this->data, $this->pos, $n);
        $this->pos += $n;

        return $s;
    }

    /** @return array<string, int> */
    public function unpack(string $format, int $n): array
    {
        return unpack($format, $this->bytes($n));
    }
}
