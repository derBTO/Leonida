<?php

namespace Tests\Feature;

use App\Services\PinIndex;
use Tests\TestCase;

/** Ortlose Hinweise: tauchen irgendwo auf (QR-Plakat, NPC) und haben keine Koordinaten. */
class RoamingHintTest extends TestCase
{
    private function roaming(array $o = []): array
    {
        return $o + ['kind' => 'hint', 'roaming' => true, 'title' => 'QR-Plakat', 'description' => 'Hängt an Bushaltestellen', 'place_pin_id' => null];
    }

    public function test_roaming_hint_has_no_coordinates(): void
    {
        $this->actingAs($this->editor());
        $pin = $this->postJson('/api/pins', $this->roaming(['x' => 10, 'y' => 20]))->assertCreated()->json('pin');
        $this->assertTrue($pin['roaming']);
        $this->assertNull($pin['x']);
        $this->assertNull($pin['y']);
        $item = collect(PinIndex::all())->firstWhere('id', $pin['id']);
        $this->assertNull($item['x']);

        // zählt in jedem Kartenausschnitt
        $this->assertContains($pin['id'], $this->getJson('/api/pins/search?bbox=0,0,1,1')->json('ids'));
        // verschieben geht nicht, festlegen über Bearbeiten schon
        $this->patchJson("/api/pins/{$pin['id']}/position", ['x' => 1, 'y' => 2])->assertJsonValidationErrors('x');
        $fixed = $this->putJson("/api/pins/{$pin['id']}", $this->roaming(['roaming' => false, 'x' => 5, 'y' => 6]))->assertOk()->json('pin');
        $this->assertFalse($fixed['roaming']);
        $this->assertEquals(5, $fixed['x']);
    }

    public function test_only_hints_can_be_roaming_and_others_need_coordinates(): void
    {
        $this->actingAs($this->editor());
        $this->postJson('/api/pins', ['title' => 'Safe', 'roaming' => true])->assertJsonValidationErrors('roaming');
        $this->postJson('/api/pins', ['kind' => 'hint', 'title' => 'Zettel'])->assertJsonValidationErrors(['x', 'y']);
    }

    public function test_roaming_hint_as_puzzle_step(): void
    {
        $this->actingAs($this->editor());
        $id = $this->postJson('/api/pins', $this->roaming())->json('pin.id');
        $trail = $this->postJson('/api/trails', ['name' => 'Plakatjagd', 'steps' => [['title' => 'QR scannen', 'pin_id' => $id]]])->assertCreated()->json('item');
        $this->assertNull($trail['steps'][0]['pin']['x']);
        $this->assertSame('Plakatjagd', $this->getJson("/api/pins/$id")->json('pin.trails.0.trail_name'));
    }
}
