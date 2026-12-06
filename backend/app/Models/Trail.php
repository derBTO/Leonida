<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Puzzle (intern „Trail“, früher „Spur“): geordnete Schritte von A nach D, jeder Schritt optional an einem Pin. */
class Trail extends Model
{
    protected $guarded = ['id'];

    /** Werte-Boosts als Belohnung (kein Betrag, nur welcher Wert) */
    public const BOOSTS = ['health' => 'Gesundheit', 'stamina' => 'Ausdauer', 'focus' => 'Fokus'];

    protected function casts(): array
    {
        return ['branches' => 'array', 'boosts' => 'array'];
    }

    /**
     * Schrittnummern (gleiche Regeln wie frontend/src/lib/trailSteps.ts):
     * - gemeinsame Schritte zählen 1, 2, 3 …; die Verzweigung selbst bekommt die nächste Nummer (z. B. 3)
     * - jeder Strang zählt eigenständig ab 1 (A1, A2 … B1 …)
     * - nach der Zusammenführung geht es mit der Nummer nach der Verzweigung weiter (4), egal wie lang die Stränge sind
     * - parallel = gleiche Nummer wie der vorige Schritt desselben Abschnitts; der erste eines Abschnitts nie
     *
     * @param  array<int, array{branch: ?int, parallel: bool}>  $steps
     * @return int[]
     */
    public static function positions(array $steps): array
    {
        $common = 0;
        $fork = null;
        $last = [];
        $merged = false;
        $out = [];
        foreach ($steps as $s) {
            $b = $s['branch'] ?? null;
            if ($b === null) {
                $first = $common === 0;
                if ($last && ! $merged) {
                    // Zusammenführung: weiter nach der Nummer der Verzweigung
                    $merged = true;
                    $common = $fork;
                    $first = true;
                }
                $prev = $common;
            } else {
                $fork ??= $common + 1;
                $prev = $last[$b] ?? 0;
                $first = ! isset($last[$b]);
            }
            $position = (! empty($s['parallel']) && ! $first) ? $prev : $prev + 1;
            if ($b === null) {
                $common = $position;
            } else {
                $last[$b] = $position;
            }
            $out[] = $position;
        }

        return $out;
    }

    /** Aus gespeicherten Nummern ableiten, welche Schritte parallel zum vorigen sind (gleiche Nummer, gleicher Abschnitt) */
    public static function parallelFlags(array $steps): array
    {
        return array_map(fn ($s, $i) => ['branch' => $s['branch'] ?? null,
            'parallel' => $i > 0 && ($steps[$i - 1]['branch'] ?? null) === ($s['branch'] ?? null) && (int) $steps[$i - 1]['position'] === (int) $s['position']],
            $steps, array_keys($steps));
    }

    public function steps(): HasMany
    {
        return $this->hasMany(TrailStep::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Belohnung: Waffen und Fahrzeuge */
    public function weapons(): BelongsToMany
    {
        return $this->belongsToMany(Weapon::class, 'trail_weapons')->withPivot('sort_order')->orderByPivot('sort_order');
    }

    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'trail_vehicles')->withPivot('sort_order')->orderByPivot('sort_order');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return array<int, true> erledigte Schritt-IDs des Benutzers */
    public static function doneSteps(?int $userId, array $stepIds): array
    {
        if (! $userId || ! $stepIds) {
            return [];
        }

        return DB::table('trail_step_progress')->where('user_id', $userId)->whereIn('trail_step_id', $stepIds)
            ->pluck('trail_step_id')->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /** Anzahl Nummern im gemeinsamen Weg („Schritt 2 von 3“): die Verzweigung zählt als eine Nummer */
    public function stepCount(): int
    {
        $common = (int) $this->steps->whereNull('branch')->max('position');
        $branched = $this->steps->whereNotNull('branch')->isNotEmpty();
        $merged = $branched && $this->steps->whereNull('branch')->contains(fn ($s) => $s->sort_order > $this->steps->whereNotNull('branch')->min('sort_order'));

        return $branched && ! $merged ? $common + 1 : $common;
    }

    /**
     * Fortschritt [erledigt, gesamt]. Bei Verzweigung zählt nur ein Weg: die gemeinsamen Schritte plus
     * der Strang mit den meisten erledigten Schritten; solange keiner begonnen ist, der längste Strang.
     *
     * @return array{0: int, 1: int}
     */
    public function progress(array $done): array
    {
        $isDone = fn ($s) => isset($done[$s->id]);
        $common = $this->steps->whereNull('branch');
        $branches = $this->steps->whereNotNull('branch')->groupBy('branch');
        if ($branches->isEmpty()) {
            return [$this->steps->filter($isDone)->count(), $this->steps->count()];
        }
        $best = $branches->sortByDesc(fn ($steps) => [$steps->filter($isDone)->count(), $steps->count()])->first();

        return [$common->filter($isDone)->count() + $best->filter($isDone)->count(), $common->count() + $best->count()];
    }

    public function toSummary(array $done = []): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'step_count' => $this->stepCount(),
            'steps_total' => $this->progress($done)[1],
            'steps_done' => $this->progress($done)[0],
            'branch_count' => count($this->branches ?? []),
            'rewards' => $this->relationLoaded('weapons') && $this->relationLoaded('vehicles')
                ? [...$this->weapons->pluck('name')->all(), ...$this->vehicles->pluck('name')->all()] : [],
            'boosts' => array_values($this->boosts ?? []),
            'pin_ids' => $this->steps->pluck('pin_id')->filter()->unique()->values()->map(fn ($id) => (int) $id)->all(),
            'created_by_id' => $this->created_by,
            'created_by' => $this->createdBy?->username,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    public function toApi(?int $userId = null): array
    {
        $this->loadMissing(['steps.pin', 'createdBy', 'updatedBy', 'weapons.image', 'weapons.weaponType', 'vehicles.image', 'vehicles.manufacturer', 'vehicles.vehicleClass']);
        $done = self::doneSteps($userId, $this->steps->pluck('id')->all());

        return [
            'uuid' => $this->uuid,
            ...$this->toSummary($done),
            'updated_by' => $this->updatedBy?->username,
            'created_at' => $this->created_at?->toIso8601String(),
            'weapons' => $this->weapons->map->toSummary()->all(),
            'vehicles' => $this->vehicles->map->toSummary()->all(),
            'branches' => array_values($this->branches ?? []),
            'steps' => $this->steps->map(fn (TrailStep $s) => [
                'id' => $s->id,
                'position' => $s->position,
                'branch' => $s->branch,
                'title' => $s->title,
                'description' => $s->description,
                'pin' => $s->pin ? [
                    'id' => $s->pin->id, 'title' => $s->pin->title, 'kind' => $s->pin->kind->value,
                    'poi_type' => $s->pin->poi_type?->value, 'x' => $s->pin->x, 'y' => $s->pin->y,
                    // Ort des Hinweises: wird bei aktivem Puzzle mit auf der Karte gezeigt
                    'place_id' => $s->pin->place_pin_id,
                ] : null,
                'done' => isset($done[$s->id]),
            ])->all(),
        ];
    }
}
