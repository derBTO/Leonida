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

    protected function casts(): array
    {
        return ['branches' => 'array'];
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

    public function stepCount(): int
    {
        return (int) $this->steps->max('position');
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
