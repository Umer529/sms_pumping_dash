<?php

namespace App\Smpp;

/**
 * SMS text <-> bytes. UCS-2 (data_coding 8) for anything outside ASCII,
 * otherwise plain octets. GSM 03.38 unpacked is ASCII for the characters
 * OTP traffic uses, so coding 0 is read as such.
 */
final class Text
{
    public static function decode(string $bytes, int $coding): string
    {
        $text = match ($coding) {
            0x08 => mb_convert_encoding($bytes, 'UTF-8', 'UCS-2BE'),
            0x03, 0x01 => mb_convert_encoding($bytes, 'UTF-8', 'ISO-8859-1'),
            default => mb_check_encoding($bytes, 'UTF-8') ? $bytes : mb_convert_encoding($bytes, 'UTF-8', 'ISO-8859-1'),
        };

        return str_replace("\0", '', $text);
    }

    /** @return array{0: int, 1: string} [data_coding, bytes] */
    public static function encode(string $text): array
    {
        return preg_match('/^[\x00-\x7F]*$/', $text)
            ? [0x00, $text]
            : [0x08, mb_convert_encoding($text, 'UCS-2BE', 'UTF-8')];
    }
}
