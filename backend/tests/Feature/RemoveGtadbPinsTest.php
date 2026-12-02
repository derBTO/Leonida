<?php

namespace Tests\Feature;

use App\Models\Pin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Migration 2026_12_02_000100: unberührte gtadb-Orte weg, bearbeitete/verknüpfte bleiben als eigene Pins. */
class RemoveGtadbPinsTest extends TestCase
{
    private function gtadb(string $title, array $extra = []): int
    {
        return Pin::query()->create([
            'uuid' => (string) Str::uuid(), 'kind' => 'poi', 'poi_type' => 'bar', 'title' => $title, 'x' => 0, 'y' => 0,
            'status' => 'confirmed', 'respawn' => 'unknown', 'source' => 'gtadb',
        ] + $extra)->id;
    }

    public function test_untouched_gtadb_pins_are_removed_used_ones_kept(): void
    {
        $editor = $this->editor();
        $plain = $this->gtadb('Unberührt');
        $edited = $this->gtadb('Bearbeitet', ['updated_by' => $editor->id]);
        $linked = $this->gtadb('Als Ort verknüpft');
        $withWeapon = $this->gtadb('Mit exklusiver Waffe', ['poi_type' => 'ammunation']);
        $this->actingAs($editor);
        $weapon = $this->actingAs($this->admin())->postJson('/api/weapons', ['name' => 'Exklusiv'])->json('item.id');
        DB::table('pin_weapons')->insert(['pin_id' => $withWeapon, 'weapon_id' => $weapon]);
        $hint = $this->postJson('/api/pins', ['kind' => 'hint', 'title' => 'Zettel', 'x' => 0, 'y' => 0, 'place_pin_id' => $linked])->assertCreated()->json('pin.id');
        $own = $this->postJson('/api/pins', ['kind' => 'poi', 'poi_type' => 'bar', 'title' => 'Eigene Bar', 'x' => 0, 'y' => 0])->json('pin.id');

        $migration = require database_path('migrations/2026_12_02_000100_remove_gtadb_pins.php');
        $migration->up();

        $this->assertNull(Pin::query()->find($plain));
        foreach ([$edited, $linked, $withWeapon, $hint, $own] as $id) {
            $this->assertNotNull(Pin::query()->find($id), "Pin $id muss bleiben");
        }
        $this->assertSame(0, Pin::query()->where('source', 'gtadb')->count());
        $this->assertSame($linked, Pin::query()->find($hint)->place_pin_id);
        $log = DB::table('audit_log')->where('summary', 'gtadb-Orte entfernt')->first();
        $this->assertSame(['deleted' => 1, 'kept_as_own' => 3], json_decode($log->changes, true));
    }
}
