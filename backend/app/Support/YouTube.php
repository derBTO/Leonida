<?php

namespace App\Support;

/**
 * YouTube-Links für Hinweis-Schritte: erkennt die üblichen Formen (watch?v=, youtu.be/, /shorts/,
 * /embed/, /live/) und eine Startzeit (t=90, t=1m30s, start=90). Gespeichert werden nur ID und
 * Startzeit; eingebettet wird später über youtube-nocookie.com erst nach Klick.
 */
class YouTube
{
    /** @return array{id: string, start: ?int}|null */
    public static function parse(string $input): ?array
    {
        $input = trim($input);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
            return ['id' => $input, 'start' => null];
        }
        if (! preg_match('#^(https?://)?#i', $input)) {
            return null;
        }
        $url = parse_url(preg_match('#^https?://#i', $input) ? $input : "https://$input");
        $host = strtolower(preg_replace('/^(www\.|m\.|music\.)/', '', $url['host'] ?? ''));
        parse_str($url['query'] ?? '', $query);
        $path = $url['path'] ?? '';
        $id = null;
        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            if (preg_match('#^/(shorts|embed|live|v)/([^/?]+)#', $path, $m)) {
                $id = $m[2];
            } elseif ($path === '/watch') {
                $id = $query['v'] ?? null;
            }
        }
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return null;
        }

        return ['id' => $id, 'start' => self::seconds($query['t'] ?? $query['start'] ?? null)];
    }

    /** „90“, „90s“, „1m30s“, „1h2m3s“ → Sekunden */
    private static function seconds(mixed $value): ?int
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value ?: null;
        }
        if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $value, $m) && $value !== '') {
            $s = (int) ($m[1] ?? 0) * 3600 + (int) ($m[2] ?? 0) * 60 + (int) ($m[3] ?? 0);

            return $s ?: null;
        }

        return null;
    }

    public static function url(string $id, ?int $start): string
    {
        return "https://youtu.be/$id".($start ? "?t=$start" : '');
    }
}
