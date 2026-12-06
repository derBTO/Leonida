<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Fundorte einer Waffe bzw. eines Fahrzeugs:
 * - Pins, die den Eintrag direkt führen (Loot, Sortiment eines Ammu-Nation), und
 * - Orte, die ein Hinweis zusammen mit dem Eintrag verknüpft (Hinweis ohne Ort zählt nicht).
 * Jeder Pin erscheint nur einmal. Dazu die Puzzle, die den Eintrag als Belohnung nennen.
 *
 * Erwartet die Konstanten PIVOT (z. B. 'pin_weapons'), PIVOT_KEY ('weapon_id') und TRAIL_PIVOT ('trail_weapons').
 */
trait HasPinLocations
{
    /** SQL-Teil: (item_id, pin_id, via) aller Fundorte; via = 'direct' oder 'hint' (ein Pin kann beides sein) */
    public static function locationPairsSql(): string
    {
        $pivot = static::PIVOT;
        $key = static::PIVOT_KEY;

        return "SELECT pv.$key AS item_id, p.id AS pin_id, 'direct' AS via FROM $pivot pv JOIN pins p ON p.id = pv.pin_id WHERE p.kind <> 'hint'
            UNION
            SELECT pv.$key, p.place_pin_id, 'hint' FROM $pivot pv JOIN pins p ON p.id = pv.pin_id WHERE p.kind = 'hint' AND p.place_pin_id IS NOT NULL";
    }

    /** @return array<int, int> Anzahl Fundorte je Eintrag */
    public static function locationCounts(): array
    {
        return collect(DB::select('SELECT item_id, count(DISTINCT pin_id) AS n FROM ('.static::locationPairsSql().') l GROUP BY item_id'))
            ->mapWithKeys(fn ($r) => [(int) $r->item_id => (int) $r->n])->all();
    }

    /**
     * Wer hat den Eintrag gefunden? Ersteller der Loot-Pins bzw. der Hinweise, die ihn verknüpfen
     * (nur Fundorte wie bei locationCounts). @return array<int, int[]>
     */
    public static function locationFinders(): array
    {
        $pivot = static::PIVOT;
        $key = static::PIVOT_KEY;

        return collect(DB::select("SELECT DISTINCT pv.$key AS item_id, p.created_by FROM $pivot pv JOIN pins p ON p.id = pv.pin_id
            WHERE p.created_by IS NOT NULL AND (p.kind <> 'hint' OR p.place_pin_id IS NOT NULL)"))
            ->groupBy('item_id')->map(fn ($rows) => $rows->pluck('created_by')->map(fn ($id) => (int) $id)->values()->all())->all();
    }

    public function locations(): array
    {
        return collect(DB::select('SELECT p.id, p.kind, p.poi_type, p.title, p.x, p.y, p.status, bool_and(l.via = \'hint\') AS via_hint
            FROM pins p JOIN ('.static::locationPairsSql().') l ON l.pin_id = p.id WHERE l.item_id = ?
            GROUP BY p.id ORDER BY lower(p.title)', [$this->id]))
            ->map(fn ($p) => ['id' => (int) $p->id, 'title' => $p->title, 'kind' => $p->kind, 'poi_type' => $p->poi_type,
                'x' => $p->x === null ? null : (float) $p->x, 'y' => $p->y === null ? null : (float) $p->y, 'status' => $p->status, 'via_hint' => (bool) $p->via_hint])
            ->all();
    }

    /** Puzzle, die diesen Eintrag als Belohnung nennen */
    public function puzzles(): array
    {
        $pivot = static::TRAIL_PIVOT;
        $key = static::PIVOT_KEY;

        return DB::table($pivot)->join('trails', 'trails.id', '=', "$pivot.trail_id")->where("$pivot.$key", $this->id)
            ->orderByRaw('lower(trails.name)')->get(['trails.id', 'trails.name'])
            ->map(fn ($t) => ['id' => (int) $t->id, 'name' => $t->name])->all();
    }
}
