<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Kompakter Pin-Index für die Karte und die serverseitige Suche.
 *
 * Suchregeln (gleich im Browser, siehe frontend/src/lib/pinFilter.ts):
 * - Groß-/Kleinschreibung egal, alle Suchwörter müssen vorkommen (UND).
 * - Durchsucht Titel, Beschreibung, Waffen- und Fahrzeugnamen, Codes und Code-Bezeichnungen.
 * - Loottyp-Filter: Pin muss mindestens einen der gewählten Typen haben (ODER);
 *   „none“ steht für Loot-Pins ohne Loottyp. Orte mit passender Beute zählen ebenfalls.
 * - Art (kind) filtert Loot (inkl. Orte mit Beute), Orte oder Hinweise; POI-Kategorien (ODER) gelten nur für Orte.
 * - author: nur Pins dieses Erstellers („Nur meine“).
 * - egg: true = nur Eastereggs, false = ohne Eastereggs.
 */
class PinIndex
{
    public static function all(): array
    {
        $pins = DB::table('pins')->orderBy('id')->get(['id', 'kind', 'poi_type', 'title', 'description', 'x', 'y', 'status', 'created_by', 'source', 'is_easteregg']);
        $loot = self::grouped(DB::table('pin_loot_types')->orderBy('loot_type')->get(['pin_id', 'loot_type as v']));
        $weapons = self::grouped(DB::table('pin_weapons')->join('weapons', 'weapons.id', '=', 'pin_weapons.weapon_id')
            ->orderBy('pin_weapons.sort_order')->get(['pin_id', 'weapons.name as v']));
        $vehicles = self::grouped(DB::table('pin_vehicles')->join('vehicles', 'vehicles.id', '=', 'pin_vehicles.vehicle_id')
            ->orderBy('pin_vehicles.sort_order')->get(['pin_id', 'vehicles.name as v']));
        $codes = self::grouped(DB::table('pin_codes')->orderBy('sort_order')
            ->selectRaw("pin_id, concat_ws(' ', label, code) as v")->get());

        return $pins->map(fn ($p) => [
            'id' => (int) $p->id,
            'k' => $p->kind,
            'p' => $p->poi_type,
            't' => $p->title,
            'x' => $p->x === null ? null : (float) $p->x,
            'y' => $p->y === null ? null : (float) $p->y,
            'l' => $loot[$p->id] ?? [],
            's' => $p->status,
            'd' => $p->description ?? '',
            'w' => $weapons[$p->id] ?? [],
            'v' => $vehicles[$p->id] ?? [],
            'c' => $codes[$p->id] ?? [],
            'u' => $p->created_by === null ? null : (int) $p->created_by,
            'o' => $p->source,
            'e' => (bool) $p->is_easteregg,
        ])->all();
    }

    /** @return list<int> */
    public static function search(?string $q, array $loot = [], ?string $bbox = null, ?string $kind = null, array $poi = [], ?int $author = null, ?bool $egg = null, bool $hints = false): array
    {
        $query = DB::table('pins')->select('pins.id')->orderBy('pins.title');
        foreach (self::terms($q) as $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(function ($w) use ($like) {
                $w->whereRaw('lower(pins.title) LIKE ?', [$like])
                    ->orWhereRaw('lower(pins.description) LIKE ?', [$like])
                    ->orWhereExists(fn ($s) => $s->from('pin_weapons')->join('weapons', 'weapons.id', '=', 'pin_weapons.weapon_id')
                        ->whereColumn('pin_weapons.pin_id', 'pins.id')->whereRaw('lower(weapons.name) LIKE ?', [$like]))
                    ->orWhereExists(fn ($s) => $s->from('pin_vehicles')->join('vehicles', 'vehicles.id', '=', 'pin_vehicles.vehicle_id')
                        ->whereColumn('pin_vehicles.pin_id', 'pins.id')->whereRaw('lower(vehicles.name) LIKE ?', [$like]))
                    ->orWhereExists(fn ($s) => $s->from('pin_codes')->whereColumn('pin_codes.pin_id', 'pins.id')
                        ->where(fn ($c) => $c->whereRaw('lower(pin_codes.code) LIKE ?', [$like])->orWhereRaw('lower(pin_codes.label) LIKE ?', [$like])));
            });
        }
        if ($author) {
            $query->where('pins.created_by', $author);
        }
        if ($egg !== null) {
            $query->where('pins.is_easteregg', $egg);
        }
        $types = array_values(array_diff($loot, ['none']));
        $withTypes = fn ($list) => fn ($s) => $s->from('pin_loot_types')->whereColumn('pin_loot_types.pin_id', 'pins.id')
            ->when($list !== null, fn ($q) => $q->whereIn('loot_type', $list));
        // Loot-Auswahl: Loot-Pins mit einem der Typen („none“ = ohne Typ) und Orte mit passender Beute.
        // Ohne gewählte Typen: alle Loot-Pins und alle Orte mit Beute.
        $lootMatch = function ($q) use ($loot, $types, $withTypes) {
            $q->where(function ($w) use ($loot, $types, $withTypes) {
                $w->where('pins.kind', 'loot');
                if ($loot) {
                    $w->where(function ($x) use ($loot, $types, $withTypes) {
                        if ($types) {
                            $x->whereExists($withTypes($types));
                        }
                        if (in_array('none', $loot, true)) {
                            $x->orWhereNotExists($withTypes(null));
                        }
                    });
                }
            })->orWhere(function ($w) use ($loot, $types, $withTypes) {
                $w->where('pins.kind', 'poi');
                if ($loot && ! $types) {
                    $w->whereRaw('false');
                } else {
                    $w->whereExists($withTypes($types ?: null));
                }
            });
        };
        $placeMatch = fn ($q) => $q->where('pins.kind', 'poi')->when($poi, fn ($w) => $w->whereIn('pins.poi_type', $poi));
        if ($kind === 'loot') {
            $query->where($lootMatch);
        } elseif ($kind === 'poi') {
            $query->where($placeMatch);
        } elseif ($kind) {
            $query->where('pins.kind', $kind);
        } elseif ($poi || $loot || $hints) {
            // „Alles“ mit Auswahl: Loottypen, Kategorien und „Hinweise“ sind eine gemeinsame Auswahl (ODER)
            $query->where(function ($w) use ($poi, $loot, $hints, $lootMatch, $placeMatch) {
                if ($loot) {
                    $w->orWhere($lootMatch);
                }
                if ($poi) {
                    $w->orWhere($placeMatch);
                }
                if ($hints) {
                    $w->orWhere('pins.kind', 'hint');
                }
            });
        }
        if ($bbox) {
            [$west, $south, $east, $north] = array_map('floatval', explode(',', $bbox));
            // ortlose Hinweise können überall auftauchen und zählen in jedem Ausschnitt
            $query->where(fn ($w) => $w->where(fn ($in) => $in->whereBetween('pins.x', [min($west, $east), max($west, $east)])
                ->whereBetween('pins.y', [min($south, $north), max($south, $north)]))->orWhereNull('pins.x'));
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** @return list<string> */
    public static function terms(?string $q): array
    {
        $q = mb_strtolower(trim((string) $q));

        return $q === '' ? [] : array_values(array_filter(preg_split('/\s+/u', $q)));
    }

    private static function grouped($rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[$row->pin_id][] = $row->v;
        }

        return $out;
    }
}
