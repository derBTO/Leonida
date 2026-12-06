<?php

namespace App\Http\Controllers\Api;

use App\Models\Weapon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WeaponController extends CatalogController
{
    protected function modelClass(): string
    {
        return Weapon::class;
    }

    protected function entity(): string
    {
        return 'weapon';
    }

    protected function pivotTable(): string
    {
        return 'pin_weapons';
    }

    protected function pivotKey(): string
    {
        return 'weapon_id';
    }

    /** ?legendary=1 zeigt nur legendäre Waffen. */
    protected function filter(Builder $query, Request $request): void
    {
        if ($request->boolean('legendary')) {
            $query->where('is_legendary', true);
        }
    }

    protected function rules(): array
    {
        return [
            'magazine_size' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_legendary' => ['nullable', 'boolean'],
            'base_weapon_id' => ['nullable', 'integer', 'exists:weapons,id'],
            'mods' => ['nullable', 'array'],
            'mods.*' => ['distinct', 'in:'.implode(',', array_keys(Weapon::MODS))],
        ];
    }

    /** Basismodell: nicht die Waffe selbst und keine Kette, deren Basis wieder auf diese Waffe zeigt */
    protected function validated(Request $request): array
    {
        $data = parent::validated($request);
        $id = (int) $request->route('id');
        $base = $data['base_weapon_id'] ?? null;
        $seen = [];
        while ($base !== null && ! isset($seen[$base])) {
            if ($id && (int) $base === $id) {
                throw ValidationException::withMessages(['base_weapon_id' => 'Eine Waffe kann nicht ihr eigenes Basismodell sein.']);
            }
            $seen[$base] = true;
            $base = Weapon::query()->whereKey($base)->value('base_weapon_id');
        }

        if (array_key_exists('mods', $data)) {
            $data['mods'] = Weapon::normalizeMods($data['mods'] ?? []);
        }

        return $data;
    }
}
