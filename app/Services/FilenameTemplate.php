<?php

namespace App\Services;

/**
 * Expands download-filename templates. Tokens: {user} {role} {range}
 * {date} {datetime} {count}. Unknown tokens are left untouched.
 */
class FilenameTemplate
{
    /** @param array<string,string|int> $values */
    public static function render(string $template, array $values): string
    {
        $now = now();
        $map = [
            '{user}' => $values['user'] ?? '',
            '{role}' => $values['role'] ?? '',
            '{range}' => $values['range'] ?? '',
            '{count}' => (string) ($values['count'] ?? 0),
            '{date}' => $now->format('Y-m-d'),
            '{datetime}' => $now->format('Y-m-d_His'),
        ];

        $out = strtr($template, array_map(fn ($v) => (string) $v, $map));

        // Keep filenames safe regardless of what a token expanded to.
        return preg_replace('/[^\w.\-]+/', '_', $out) ?: 'download';
    }
}
