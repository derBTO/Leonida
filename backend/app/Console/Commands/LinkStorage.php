<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Hängt Upload- und Kartenverzeichnis per Symlink unter public/ ein (/media, /map). */
class LinkStorage extends Command
{
    protected $signature = 'leonida:link';

    protected $description = 'Symlinks public/media und public/map auf die Datenverzeichnisse setzen';

    public function handle(): int
    {
        foreach (['media' => config('leonida.upload_dir'), 'map' => config('leonida.map_dir')] as $name => $target) {
            $target = rtrim($target, '/');
            if (! is_dir($target) && ! @mkdir($target, 0755, true)) {
                $this->error("Verzeichnis $target fehlt und kann nicht angelegt werden.");

                return self::FAILURE;
            }
            $link = public_path($name);
            if (! is_link($link) && is_dir($link) && realpath($link) === realpath($target)) {
                $this->info("public/$name liegt bereits im Webverzeichnis ($target)");

                continue;
            }
            // Docker-Testumgebung: das Datenverzeichnis ist direkt als Volume unter public/ eingebunden
            if (! is_link($link) && is_dir($link) && $this->isMountPoint($link)) {
                $this->info("public/$name ist direkt eingebunden (Docker-Volume)");

                continue;
            }
            if (is_link($link)) {
                unlink($link);
            } elseif (file_exists($link)) {
                $this->error("public/$name existiert bereits und ist kein Symlink.");

                return self::FAILURE;
            }
            // Docker Desktop (macOS) lehnt je nach Dateifreigabe absolute Ziele ab, die es auf dem Mac nicht
            // gibt (/app/...). Dann relativ verlinken – das Ziel liegt im selben eingebundenen Ordner.
            if (! @symlink($target, $link)) {
                $relative = $this->relativePath(dirname($link), $target);
                if (! @symlink($relative, $link)) {
                    $this->error("public/$name konnte nicht verlinkt werden (Ziel $target): ".(error_get_last()['message'] ?? 'unbekannter Fehler'));

                    return self::FAILURE;
                }
                $target = $relative;
            }
            $this->info("public/$name → $target");
        }

        return self::SUCCESS;
    }

    /** Ist $path ein eigener Einhängepunkt? (Linux: /proc/self/mountinfo, sonst nein) */
    private function isMountPoint(string $path): bool
    {
        $info = @file_get_contents('/proc/self/mountinfo');
        if ($info === false) {
            return false;
        }
        $path = rtrim(realpath($path) ?: $path, '/');
        foreach (explode("\n", $info) as $line) {
            $parts = explode(' ', $line);
            // Feld 5 ist der Einhängepunkt, Leerzeichen sind als \040 kodiert
            if (isset($parts[4]) && str_replace('\\040', ' ', $parts[4]) === $path) {
                return true;
            }
        }

        return false;
    }

    /** Relativer Pfad von Verzeichnis $from zu $to (beide absolut), z. B. ../../data/map */
    private function relativePath(string $from, string $to): string
    {
        $from = explode('/', trim(realpath($from) ?: $from, '/'));
        $to = explode('/', trim(realpath($to) ?: $to, '/'));
        while ($from && $to && $from[0] === $to[0]) {
            array_shift($from);
            array_shift($to);
        }

        return str_repeat('../', count($from)).implode('/', $to);
    }
}
