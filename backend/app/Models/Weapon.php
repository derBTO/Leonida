<?php

namespace App\Models;

use App\Models\Concerns\HasPinLocations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Weapon extends Model
{
    use HasPinLocations;

    public const PIVOT = 'pin_weapons';

    public const PIVOT_KEY = 'weapon_id';

    public const TRAIL_PIVOT = 'trail_weapons';

    public const STATS = ['damage', 'accuracy', 'handling', 'range'];

    public const LOOKUPS = [
        'weapon_type_id' => 'weapon_type',
        'fire_mode_id' => 'fire_mode',
        'brand_id' => 'weapon_brand',
        'caliber_id' => 'caliber',
    ];

    protected $guarded = ['id', 'weapon_type_cat', 'fire_mode_cat', 'brand_cat', 'caliber_cat'];

    protected function casts(): array
    {
        return array_fill_keys(self::STATS, 'float') + ['magazine_size' => 'integer', 'is_legendary' => 'boolean', 'mods' => 'array'];
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function weaponType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'weapon_type_id');
    }

    public function fireMode(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'fire_mode_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'brand_id');
    }

    public function caliber(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'caliber_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Basismodell, von dem diese Waffe eine Variante ist (z. B. legendäre Ausführung) */
    public function base(): BelongsTo
    {
        return $this->belongsTo(Weapon::class, 'base_weapon_id');
    }

    /** Varianten, die diese Waffe als Basismodell haben */
    public function variants(): HasMany
    {
        return $this->hasMany(Weapon::class, 'base_weapon_id')->orderBy('name');
    }

    public function pins(): BelongsToMany
    {
        return $this->belongsToMany(Pin::class, 'pin_weapons')->withPivot('sort_order');
    }

    /**
     * Mod-Kategorien in Anzeige-Reihenfolge (links → rechts, wie im Spiel), Schlüssel => Bezeichnung.
     * Nicht jede Ammu-Nation-Kategorie hat ein eigenes Symbol; diese sieben reichen (Auswahl BTO).
     */
    public const MODS = ['barrel' => 'Lauf', 'foregrip' => 'Vordergriff', 'light' => 'Lampe', 'magazine' => 'Magazin',
        'suppressor' => 'Schalldämpfer', 'optic' => 'Visier', 'stock' => 'Schaft'];

    /** Schlüssel gültig, ohne Doppelte, in fester Reihenfolge */
    public static function normalizeMods(array $mods): array
    {
        return array_values(array_intersect(array_keys(self::MODS), $mods));
    }

    public const WITH = ['image', 'weaponType', 'fireMode', 'brand', 'caliber', 'base'];

    public function toSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'created_by_id' => $this->created_by,
            'is_legendary' => $this->is_legendary,
            'image' => $this->image?->toApi(),
            'weapon_type' => $this->weaponType?->toApi(),
            'stats' => $this->only(self::STATS),
            'base_stats' => $this->base?->only(self::STATS),
            'mods' => self::normalizeMods($this->mods ?? []),
        ];
    }

    public function toApi(bool $withLocations = false): array
    {
        $data = [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'is_legendary' => $this->is_legendary,
            'image' => $this->image?->toApi(),
            'weapon_type' => $this->weaponType?->toApi(),
            'fire_mode' => $this->fireMode?->toApi(),
            'brand' => $this->brand?->toApi(),
            'caliber' => $this->caliber?->toApi(),
            'magazine_size' => $this->magazine_size,
            'stats' => $this->only(self::STATS),
            'mods' => self::normalizeMods($this->mods ?? []),
            // Basismodell mit seinen Werten (Striche auf den Balken) und Varianten dieser Waffe
            'base' => $this->base ? ['id' => $this->base->id, 'name' => $this->base->name, 'stats' => $this->base->only(self::STATS)] : null,
            'variants' => $this->variants->map(fn (Weapon $v) => ['id' => $v->id, 'name' => $v->name, 'is_legendary' => $v->is_legendary])->all(),
            'notes' => $this->notes,
            'source' => $this->source_name ? ['name' => $this->source_name, 'url' => $this->source_url] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->createdBy?->username,
            'updated_by' => $this->updatedBy?->username,
        ];
        if ($withLocations) {
            $data['locations'] = $this->locations();
            $data['puzzles'] = $this->puzzles();
        }

        return $data;
    }
}
