<?php

namespace Tests\Feature;

use App\Models\Vehicle;
use App\Services\PinIndex;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Orte mit Beute: z. B. ein Juwelier, bei dem es beim Überfall Geld und Schmuck gibt. */
class PlaceLootTest extends TestCase
{
    private function jeweler(array $o = []): array
    {
        return $o + ['kind' => 'poi', 'poi_type' => 'jeweler', 'title' => 'Juwelier Vice City', 'x' => 10, 'y' => 20,
            'loot_types' => ['jewelry', 'cash'], 'jewelry_value_usd' => 25000, 'cash_usd' => 1200, 'drugs_value_usd' => 99,
            'requirements' => 'Glasvitrinen einschlagen', 'respawn' => 'recurring', 'status' => 'gone',
            'codes' => [['label' => 'Tresor', 'code' => '0815']]];
    }

    public function test_place_keeps_loot(): void
    {
        $this->actingAs($this->editor());
        $pin = $this->postJson('/api/pins', $this->jeweler())->assertCreated()->json('pin');
        $this->assertSame('poi', $pin['kind']);
        $this->assertSame('jeweler', $pin['poi_type']);
        $this->assertEqualsCanonicalizing(['jewelry', 'cash'], $pin['loot_types']);
        $this->assertSame(25000, $pin['jewelry_value_usd']);
        $this->assertSame(1200, $pin['cash_usd']);
        $this->assertNull($pin['drugs_value_usd']);
        $this->assertSame('Glasvitrinen einschlagen', $pin['requirements']);
        $this->assertSame('recurring', $pin['respawn']);
        $this->assertSame('confirmed', $pin['status']);
        $this->assertSame('0815', $pin['codes'][0]['code']);

        $item = collect(PinIndex::all())->firstWhere('id', $pin['id']);
        $this->assertEqualsCanonicalizing(['jewelry', 'cash'], $item['l']);
    }

    public function test_loot_pin_becomes_place_with_its_loot(): void
    {
        $this->actingAs($this->editor());
        $car = Vehicle::query()->create(['uuid' => (string) Str::uuid(), 'name' => 'Stanier']);
        $id = $this->postJson('/api/pins', ['title' => 'Kasse', 'x' => 0, 'y' => 0, 'loot_types' => ['cash', 'vehicles'], 'cash_usd' => 300, 'vehicle_ids' => [$car->id]])
            ->assertCreated()->json('pin.id');
        $pin = $this->putJson("/api/pins/$id", ['kind' => 'poi', 'poi_type' => 'liquor', 'title' => 'Spirituosen', 'x' => 0, 'y' => 0,
            'loot_types' => ['cash', 'vehicles'], 'cash_usd' => 300, 'vehicle_ids' => [$car->id]])->assertOk()->json('pin');
        $this->assertSame('poi', $pin['kind']);
        $this->assertEqualsCanonicalizing(['cash', 'vehicles'], $pin['loot_types']);
        $this->assertSame(300, $pin['cash_usd']);
        $this->assertSame('Stanier', $pin['vehicles'][0]['name']);
    }

    public function test_removing_loot_clears_loot_fields(): void
    {
        $this->actingAs($this->editor());
        $id = $this->postJson('/api/pins', $this->jeweler())->json('pin.id');
        $pin = $this->putJson("/api/pins/$id", $this->jeweler(['loot_types' => []]))->assertOk()->json('pin');
        $this->assertSame([], $pin['loot_types']);
        $this->assertNull($pin['cash_usd']);
        $this->assertNull($pin['requirements']);
        $this->assertSame([], $pin['codes']);
    }

    public function test_search_counts_places_with_loot_as_loot(): void
    {
        $this->actingAs($this->editor());
        $jeweler = $this->postJson('/api/pins', $this->jeweler())->json('pin.id');
        $bar = $this->postJson('/api/pins', ['kind' => 'poi', 'poi_type' => 'bar', 'title' => 'Bar', 'x' => 0, 'y' => 0])->json('pin.id');
        $safe = $this->postJson('/api/pins', ['title' => 'Safe', 'x' => 0, 'y' => 0, 'loot_types' => ['cash']])->json('pin.id');
        $empty = $this->postJson('/api/pins', ['title' => 'Leer', 'x' => 0, 'y' => 0])->json('pin.id');
        $ids = fn (string $q) => $this->getJson("/api/pins/search?$q")->json('ids');

        $this->assertEqualsCanonicalizing([$jeweler, $safe, $empty], $ids('kind=loot'));
        $this->assertEqualsCanonicalizing([$jeweler], $ids('kind=loot&loot[]=jewelry'));
        $this->assertEqualsCanonicalizing([$jeweler, $safe], $ids('loot[]=cash'));
        $this->assertEqualsCanonicalizing([$empty], $ids('loot[]=none'));
        $this->assertEqualsCanonicalizing([$jeweler, $bar], $ids('kind=poi'));
        $this->assertEqualsCanonicalizing([$bar], $ids('poi[]=bar'));
        $this->assertEqualsCanonicalizing([$jeweler, $bar], $ids('poi[]=bar&loot[]=jewelry'));
        $this->assertEqualsCanonicalizing([$jeweler, $bar, $safe, $empty], $ids(''));
    }
}
