<?php

namespace App\Services;

/**
 * Liest aus dem Kopf einer MP4-Datei die Marke (ftyp), die Codecs der Spuren (stsd) und die Länge
 * (mvhd). Reicht, um ohne ffmpeg zu entscheiden, ob alle Browser das Video abspielen.
 */
class Mp4Info
{
    private const CONTAINERS = ['moov', 'trak', 'mdia', 'minf', 'stbl'];

    /** @return array{brand: string, codecs: list<string>, duration: ?float}|null */
    public static function read(string $path): ?array
    {
        $data = @file_get_contents($path);
        if ($data === false || strlen($data) < 16 || substr($data, 4, 4) !== 'ftyp') {
            return null;
        }
        $info = ['brand' => substr($data, 8, 4), 'codecs' => [], 'duration' => null];
        self::walk($data, 0, strlen($data), $info);
        $info['codecs'] = array_values(array_unique($info['codecs']));

        return $info;
    }

    private static function walk(string $data, int $pos, int $end, array &$info, int $depth = 0): void
    {
        while ($pos + 8 <= $end && $depth < 8) {
            $size = unpack('N', substr($data, $pos, 4))[1];
            $type = substr($data, $pos + 4, 4);
            $header = 8;
            if ($size === 1) {
                if ($pos + 16 > $end) {
                    return;
                }
                $size = unpack('J', substr($data, $pos + 8, 8))[1];
                $header = 16;
            } elseif ($size === 0) {
                $size = $end - $pos;
            }
            if ($size < $header || $pos + $size > $end) {
                return;
            }
            if (in_array($type, self::CONTAINERS, true)) {
                self::walk($data, $pos + $header, $pos + $size, $info, $depth + 1);
            } elseif ($type === 'mvhd' && $size >= $header + 20) {
                $version = ord($data[$pos + $header]);
                if ($version === 1 && $size >= $header + 32) {
                    $scale = unpack('N', substr($data, $pos + $header + 20, 4))[1];
                    $dur = unpack('J', substr($data, $pos + $header + 24, 8))[1];
                } else {
                    $scale = unpack('N', substr($data, $pos + $header + 12, 4))[1];
                    $dur = unpack('N', substr($data, $pos + $header + 16, 4))[1];
                }
                if ($scale > 0) {
                    $info['duration'] = $dur / $scale;
                }
            } elseif ($type === 'stsd' && $size >= $header + 16) {
                $count = unpack('N', substr($data, $pos + $header + 4, 4))[1];
                $p = $pos + $header + 8;
                for ($i = 0; $i < $count && $p + 8 <= $pos + $size; $i++) {
                    $entrySize = unpack('N', substr($data, $p, 4))[1];
                    $info['codecs'][] = substr($data, $p + 4, 4);
                    if ($entrySize < 8) {
                        break;
                    }
                    $p += $entrySize;
                }
            }
            $pos += $size;
        }
    }
}
