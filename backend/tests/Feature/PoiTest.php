<?php

namespace Tests\Feature;

use App\Enums\PoiType;
use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PoiTest extends TestCase
{
    private function poi(array $o = []): array
    {
        return $o + ['kind' => 'poi', 'poi_type' => 'gas_station', 'title' => 'Tankstelle Hafen', 'x' => 10, 'y' => 20];
    }

    public function test_poi_without_loot_has_no_loot_fields(): void
    {
        $this->actingAs($this->editor());
        $pin = $this->postJson('/api/pins', $this->poi([
            'description' => '24/7', 'cash_usd' => 500,
            'codes' => [['code' => '1234']], 'requirements' => 'nachts', 'status' => 'gone', 'respawn' => 'recurring',
        ]))->assertCreated()->json('pin');
        $this->assertSame('poi', $pin['kind']);
        $this->assertSame('gas_station', $pin['poi_type']);
        $this->assertSame('24/7', $pin['description']);
        $this->assertSame([], $pin['loot_types']);
        $this->assertNull($pin['cash_usd']);
        $this->assertSame([], $pin['codes']);
        $this->assertNull($pin['requirements']);
        $this->assertSame('unknown', $pin['respawn']);
        $this->assertSame('confirmed', $pin['status']);
    }

    /** v1.16.0: Flugzeuge, Hubschrauber und Stuntsprünge (Datenbank-CHECK muss sie zulassen) */
    public function test_vehicle_and_stunt_categories(): void
    {
        $this->actingAs($this->editor());
        foreach (['airplane' => 'Flugzeug', 'helicopter' => 'Hubschrauber', 'stunt_jump' => 'Stuntsprung'] as $type => $label) {
            $pin = $this->postJson('/api/pins', $this->poi(['poi_type' => $type, 'title' => $label]))->assertCreated()->json('pin');
            $this->assertSame($type, $pin['poi_type']);
            $this->assertDatabaseHas('pins', ['id' => $pin['id'], 'poi_type' => $type]);
        }
        $this->assertSame('Stuntsprung', PoiType::StuntJump->label());
    }

    public function test_poi_needs_valid_category(): void
    {
        $this->actingAs($this->editor());
        $this->postJson('/api/pins', $this->poi(['poi_type' => null]))->assertJsonValidationErrors('poi_type');
        $this->postJson('/api/pins', $this->poi(['poi_type' => 'casino']))->assertJsonValidationErrors('poi_type');
    }

    public function test_loot_pin_ignores_poi_type_and_can_switch_kind(): void
    {
        $this->actingAs($this->editor());
        $id = $this->postJson('/api/pins', ['title' => 'Safe', 'x' => 0, 'y' => 0, 'loot_types' => ['cash'], 'poi_type' => 'bar'])
            ->assertCreated()->assertJsonPath('pin.kind', 'loot')->assertJsonPath('pin.poi_type', null)->json('pin.id');
        $this->putJson("/api/pins/$id", $this->poi(['poi_type' => 'bar']))->assertOk()
            ->assertJsonPath('pin.kind', 'poi')->assertJsonPath('pin.loot_types', []);
    }

    public function test_filters_separate_loot_and_poi(): void
    {
        $this->actingAs($this->editor());
        $loot = $this->postJson('/api/pins', ['title' => 'Safe', 'x' => 0, 'y' => 0, 'loot_types' => ['cash']])->json('pin.id');
        $gas = $this->postJson('/api/pins', $this->poi())->json('pin.id');
        $bar = $this->postJson('/api/pins', $this->poi(['poi_type' => 'bar', 'title' => 'Bar']))->json('pin.id');

        $this->assertSame([$loot], $this->getJson('/api/pins/search?kind=loot')->json('ids'));
        $this->assertEqualsCanonicalizing([$gas, $bar], $this->getJson('/api/pins/search?kind=poi')->json('ids'));
        $this->assertSame([$bar], $this->getJson('/api/pins/search?kind=poi&poi[]=bar')->json('ids'));
        // Ohne Art zählt nur die Auswahl: nur Loottypen → keine Orte, nur Kategorien → kein Loot, beides → Vereinigung
        $this->assertSame([$loot], $this->getJson('/api/pins/search?loot[]=cash')->json('ids'));
        $this->assertSame([$bar], $this->getJson('/api/pins/search?poi[]=bar')->json('ids'));
        $this->assertEqualsCanonicalizing([$loot, $bar], $this->getJson('/api/pins/search?poi[]=bar&loot[]=cash')->json('ids'));
        // „Hinweise“ gehört zur gleichen Auswahl
        $hint = $this->postJson('/api/pins', ['kind' => 'hint', 'title' => 'Zettel', 'x' => 0, 'y' => 0])->json('pin.id');
        $this->assertContains($hint, $this->getJson('/api/pins/search')->json('ids'));
        $this->assertNotContains($hint, $this->getJson('/api/pins/search?poi[]=bar')->json('ids'));
        $this->assertSame([$hint], $this->getJson('/api/pins/search?hints=1')->json('ids'));
        $this->assertEqualsCanonicalizing([$hint, $bar], $this->getJson('/api/pins/search?hints=1&poi[]=bar')->json('ids'));
        $index = collect($this->getJson('/api/pins')->json('pins'))->keyBy('id');
        $this->assertSame('poi', $index[$bar]['k']);
        $this->assertSame('bar', $index[$bar]['p']);
        $this->assertSame('loot', $index[$loot]['k']);
    }

    public function test_export_import_keeps_poi(): void
    {
        $this->actingAs($this->admin());
        $this->postJson('/api/pins', $this->poi(['poi_type' => 'harbor']))->assertCreated();
        $zip = tempnam(sys_get_temp_dir(), 'e').'.zip';
        copy($this->get('/api/admin/export')->baseResponse->getFile()->getPathname(), $zip);
        $this->post('/api/admin/import', ['file' => new UploadedFile($zip, 'e.zip', null, null, true), 'mode' => 'replace'], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('harbor', Pin::query()->first()->poi_type->value);
    }

    public function test_own_pins_have_no_source_and_authors_only_for_logged_in(): void
    {
        $this->assertSame([], $this->getJson('/api/meta')->json('authors'));
        $editor = $this->editor();
        $this->actingAs($editor);
        $this->postJson('/api/pins', $this->poi())->assertCreated()->assertJsonPath('pin.source', null);
        $this->assertContains(['id' => $editor->id, 'username' => $editor->username], $this->getJson('/api/meta')->json('authors'));
    }

    public function test_new_icon_categories_can_be_used(): void
    {
        $this->actingAs($this->editor());
        foreach (['fast_food', 'gym', 'electronics', 'pawn_shop', 'shoes', 'liquor', 'hospital', 'bike_tuning'] as $type) {
            $this->postJson('/api/pins', $this->poi(['poi_type' => $type, 'title' => $type]))->assertCreated();
        }
        $labels = array_column($this->getJson('/api/meta')->json('enums.poi_type'), 'label', 'value');
        $this->assertSame('Krankenhaus', $labels['hospital']);
        $this->assertSame('Motorrad-Tuning', $labels['bike_tuning']);
    }
}
