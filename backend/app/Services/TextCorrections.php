<?php

namespace App\Services;

use App\Models\TextProposal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Textkorrektur in drei Schritten: Texte exportieren → Datei korrigieren (z. B. von Claude) →
 * als Vorschlag hochladen und in der Verwaltung alt/neu prüfen und übernehmen.
 *
 * Schlüssel: „tabelle:id:feld“ (Strangnamen: „trails:id:branches.N“). hash ist sha1 des Texts beim Export;
 * hat sich der Text seitdem geändert, gilt die Änderung als Konflikt und wird nicht übernommen.
 */
class TextCorrections
{
    public const FORMAT = 'leonida-texte';

    /** tabelle => [feld => [Bezeichnung, Höchstlänge]] */
    public const FIELDS = [
        'pins' => ['title' => ['Titel', 150], 'description' => ['Beschreibung', 20000], 'requirements' => ['Voraussetzungen', 5000]],
        'pin_codes' => ['label' => ['Code-Bezeichnung', 100], 'description' => ['Code-Beschreibung', 2000]],
        'pin_images' => ['caption' => ['Bildunterschrift', 500]],
        'pin_steps' => ['text' => ['Hinweis-Schritt', 10000]],
        'trails' => ['name' => ['Puzzle-Name', 150], 'description' => ['Puzzle-Beschreibung', 20000]],
        'trail_steps' => ['title' => ['Puzzle-Schritt', 200], 'description' => ['Schritt-Beschreibung', 20000]],
        'weapons' => ['notes' => ['Notizen', 5000]],
        'vehicles' => ['notes' => ['Notizen', 5000]],
    ];

    /** Tabellen mit Bearbeitungsspuren (updated_at/updated_by) */
    private const TRACKED = ['pins', 'trails', 'weapons', 'vehicles'];

    public static function hash(?string $text): string
    {
        return sha1((string) $text);
    }

    /** Alle Texte mit Schlüssel, Bezeichnung (Kontext) und Hash. */
    public function export(): array
    {
        $items = [];
        $pinTitles = DB::table('pins')->pluck('title', 'id');
        $trailNames = DB::table('trails')->pluck('name', 'id');
        foreach (self::FIELDS as $table => $fields) {
            $rows = DB::table($table)->orderBy('id')->get(['id', ...array_keys($fields), ...$this->parentColumn($table)]);
            foreach ($rows as $row) {
                foreach ($fields as $field => [$label]) {
                    $text = $row->$field;
                    if ($text === null || trim($text) === '') {
                        continue;
                    }
                    $items[] = ['key' => "$table:{$row->id}:$field", 'label' => $this->context($table, $row, $pinTitles, $trailNames).' · '.$label, 'hash' => self::hash($text), 'text' => $text];
                }
            }
        }
        foreach (DB::table('trails')->orderBy('id')->get(['id', 'name', 'branches']) as $trail) {
            foreach (json_decode($trail->branches ?? '[]', true) ?: [] as $i => $branch) {
                $items[] = ['key' => "trails:{$trail->id}:branches.$i", 'label' => "Puzzle „{$trail->name}“ · Strang ".chr(65 + $i), 'hash' => self::hash($branch), 'text' => $branch];
            }
        }

        return ['format' => self::FORMAT, 'version' => 1, 'exported_at' => now()->toIso8601String(),
            'hinweis' => 'Nur „text“ ändern. key und hash nicht anfassen; Einträge ohne Änderung dürfen bleiben oder fehlen.',
            'items' => $items];
    }

    /** Korrekturdatei prüfen und als Vorschlag speichern (nur tatsächlich geänderte Texte). */
    public function propose(array $data, string $name): TextProposal
    {
        if (($data['format'] ?? null) !== self::FORMAT || ! is_array($data['items'] ?? null)) {
            throw ValidationException::withMessages(['file' => 'Das ist keine Leonida-Textdatei (format „'.self::FORMAT.'“).']);
        }
        $items = [];
        foreach ($data['items'] as $i => $item) {
            $key = (string) ($item['key'] ?? '');
            $new = $item['text'] ?? null;
            if (! is_string($new) || ! isset($item['hash'])) {
                throw ValidationException::withMessages(['file' => 'Eintrag '.($i + 1).' ist unvollständig (key, hash und text nötig).']);
            }
            // in der Datei nicht geändert (Text noch wie beim Export) → kein Vorschlag
            if (self::hash($new) === $item['hash']) {
                continue;
            }
            [$current, $label, $max] = $this->read($key) ?? throw ValidationException::withMessages(['file' => "Unbekannter Eintrag „{$key}“."]);
            if ($current === null && ! str_contains($key, 'branches.')) {
                $current = '';
            }
            if ($new === $current) {
                continue;
            }
            if (mb_strlen($new) > $max || trim($new) === '') {
                throw ValidationException::withMessages(['file' => "„{$label}“: neuer Text ist leer oder länger als $max Zeichen."]);
            }
            $conflict = self::hash($current) !== $item['hash'];
            $items[] = ['key' => $key, 'label' => $label, 'old' => $current, 'new' => $new, 'hash' => $item['hash'],
                'status' => $conflict ? 'conflict' : 'pending'];
        }
        if (! $items) {
            throw ValidationException::withMessages(['file' => 'Die Datei enthält keine geänderten Texte.']);
        }
        $proposal = TextProposal::query()->create(['name' => mb_substr($name, 0, 200), 'items' => $items, 'created_by' => Auth::id()]);
        AuditLogger::log('create', 'text_proposal', $proposal->id, "Textkorrektur „{$proposal->name}“ hochgeladen", ['changes' => count($items)]);

        return $proposal;
    }

    /**
     * Ausgewählte Änderungen übernehmen (accept) oder verwerfen (reject). Vor dem Übernehmen wird geprüft,
     * ob der Text noch dem Stand beim Export entspricht; sonst Konflikt.
     */
    public function decide(TextProposal $proposal, array $keys, bool $accept): array
    {
        $result = ['applied' => 0, 'rejected' => 0, 'conflicts' => 0];
        DB::transaction(function () use ($proposal, $keys, $accept, &$result) {
            $items = $proposal->items;
            $applied = [];
            foreach ($items as &$item) {
                if (! in_array($item['key'], $keys, true) || ! in_array($item['status'], ['pending', 'conflict'], true)) {
                    continue;
                }
                if (! $accept) {
                    $item['status'] = 'rejected';
                    $result['rejected']++;

                    continue;
                }
                $current = $this->read($item['key']);
                if ($current === null || self::hash($current[0]) !== $item['hash']) {
                    $item['status'] = 'conflict';
                    $item['old'] = $current[0] ?? null;
                    $result['conflicts']++;

                    continue;
                }
                $this->write($item['key'], $item['new']);
                $item['status'] = 'applied';
                $applied[] = $item['key'];
                $result['applied']++;
            }
            unset($item);
            $open = collect($items)->contains(fn ($i) => in_array($i['status'], ['pending', 'conflict'], true));
            $proposal->update(['items' => $items, 'status' => $open ? 'open' : 'done']);
            if ($applied) {
                AuditLogger::log('update', 'texts', $proposal->id, 'Textkorrektur: '.count($applied).' Text(e) übernommen', ['keys' => $applied]);
            }
        });

        return $result;
    }

    /** [aktueller Text, Bezeichnung, Höchstlänge] oder null, wenn es den Eintrag nicht gibt */
    private function read(string $key): ?array
    {
        if (! preg_match('/^([a-z_]+):(\d+):([a-z_]+(?:\.\d+)?)$/', $key, $m)) {
            return null;
        }
        [, $table, $id, $field] = $m;
        if ($table === 'trails' && preg_match('/^branches\.(\d+)$/', $field, $b)) {
            $trail = DB::table('trails')->where('id', $id)->first(['name', 'branches']);
            $branches = $trail ? (json_decode($trail->branches ?? '[]', true) ?: []) : [];
            if (! array_key_exists((int) $b[1], $branches)) {
                return null;
            }

            return [$branches[(int) $b[1]], "Puzzle „{$trail->name}“ · Strang ".chr(65 + (int) $b[1]), 100];
        }
        $spec = self::FIELDS[$table][$field] ?? null;
        $row = $spec ? DB::table($table)->where('id', $id)->first() : null;
        if (! $row) {
            return null;
        }
        $pinTitles = isset($row->pin_id) ? DB::table('pins')->where('id', $row->pin_id)->pluck('title', 'id') : collect();
        $trailNames = isset($row->trail_id) ? DB::table('trails')->where('id', $row->trail_id)->pluck('name', 'id') : collect();

        return [$row->$field, $this->context($table, $row, $pinTitles, $trailNames).' · '.$spec[0], $spec[1]];
    }

    private function write(string $key, string $text): void
    {
        [$table, $id, $field] = explode(':', $key);
        if ($table === 'trails' && str_starts_with($field, 'branches.')) {
            $branches = json_decode(DB::table('trails')->where('id', $id)->value('branches') ?? '[]', true) ?: [];
            $branches[(int) substr($field, 9)] = $text;
            DB::table('trails')->where('id', $id)->update(['branches' => json_encode(array_values($branches), JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'updated_by' => Auth::id()]);

            return;
        }
        $update = [$field => $text];
        if (in_array($table, self::TRACKED, true)) {
            $update += ['updated_at' => now(), 'updated_by' => Auth::id()];
        }
        DB::table($table)->where('id', $id)->update($update);
        // Kind-Einträge: Bearbeitungsstand des Pins bzw. Puzzles mitziehen
        $parent = match ($table) {
            'pin_codes', 'pin_images', 'pin_steps' => ['pins', DB::table($table)->where('id', $id)->value('pin_id')],
            'trail_steps' => ['trails', DB::table($table)->where('id', $id)->value('trail_id')],
            default => null,
        };
        if ($parent && $parent[1]) {
            DB::table($parent[0])->where('id', $parent[1])->update(['updated_at' => now(), 'updated_by' => Auth::id()]);
        }
    }

    private function parentColumn(string $table): array
    {
        return match ($table) {
            'pin_codes', 'pin_images', 'pin_steps' => ['pin_id'],
            'trail_steps' => ['trail_id'],
            'pins' => ['title', 'kind'],
            'trails' => ['name'],
            'weapons', 'vehicles' => ['name'],
            default => [],
        };
    }

    private function context(string $table, object $row, $pinTitles, $trailNames): string
    {
        return match ($table) {
            'pins' => (($row->kind ?? null) === 'hint' ? 'Hinweis' : (($row->kind ?? null) === 'poi' ? 'Ort' : 'Pin'))." „{$row->title}“",
            'pin_codes', 'pin_images', 'pin_steps' => 'Pin „'.($pinTitles[$row->pin_id] ?? '?').'“',
            'trails' => "Puzzle „{$row->name}“",
            'trail_steps' => 'Puzzle „'.($trailNames[$row->trail_id] ?? '?').'“',
            'weapons' => "Waffe „{$row->name}“",
            'vehicles' => "Fahrzeug „{$row->name}“",
        };
    }
}
