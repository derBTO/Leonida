<?php

namespace Tests\Feature;

use App\Models\Weapon;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Basismodell einer Waffe: legendäre Variante zeigt die Werte des Basismodells als Referenz. */
class WeaponBaseTest extends TestCase
{
    public function test_variant_references_base_model(): void
    {
        $this->actingAs($this->admin());
        $base = $this->postJson('/api/weapons', ['name' => 'Sportflinte', 'stats' => ['damage' => 7.2, 'accuracy' => 4.8, 'handling' => 5, 'range' => 2.5]])->json('item');
        $variant = $this->postJson('/api/weapons', ['name' => 'Longshot „Woodhatch“', 'is_legendary' => true, 'base_weapon_id' => $base['id'],
            'stats' => ['damage' => 8, 'accuracy' => 4.4, 'handling' => 5, 'range' => 2.5]])->assertCreated()->json('item');

        $this->assertEquals(['id' => $base['id'], 'name' => 'Sportflinte', 'stats' => ['damage' => 7.2, 'accuracy' => 4.8, 'handling' => 5.0, 'range' => 2.5]], $variant['base']);
        $this->assertSame([['id' => $variant['id'], 'name' => 'Longshot „Woodhatch“', 'is_legendary' => true]], $this->getJson("/api/weapons/{$base['id']}")->json('item.variants'));
        $summary = collect($this->getJson('/api/weapons')->json('items'))->firstWhere('id', $variant['id']);
        $this->assertSame(7.2, $summary['base_stats']['damage']);

        // keine Selbst- oder Kreisreferenz
        $this->putJson("/api/weapons/{$base['id']}", ['name' => 'Sportflinte', 'base_weapon_id' => $base['id']])->assertJsonValidationErrors('base_weapon_id');
        $this->putJson("/api/weapons/{$base['id']}", ['name' => 'Sportflinte', 'base_weapon_id' => $variant['id']])->assertJsonValidationErrors('base_weapon_id');

        // Basismodell löschen: Variante bleibt, ohne Referenz
        $this->deleteJson("/api/weapons/{$base['id']}")->assertOk();
        $this->assertNull($this->getJson("/api/weapons/{$variant['id']}")->json('item.base'));
    }

    public function test_export_and_import_keep_base_model(): void
    {
        $this->actingAs($this->admin());
        $base = $this->postJson('/api/weapons', ['name' => 'Sportflinte'])->json('item.id');
        $this->postJson('/api/weapons', ['name' => 'Woodhatch', 'base_weapon_id' => $base])->assertCreated();
        $response = $this->get('/api/admin/export')->assertOk();
        $zip = tempnam(sys_get_temp_dir(), 'exp').'.zip';
        copy($response->baseResponse->getFile()->getPathname(), $zip);
        $archive = new \ZipArchive;
        $archive->open($zip);
        $weapons = collect(json_decode($archive->getFromName('data.json'), true)['weapons']);
        $archive->close();
        $row = $weapons->firstWhere('name', 'Woodhatch');
        $this->assertSame($weapons->firstWhere('name', 'Sportflinte')['uuid'], $row['base_weapon_uuid']);
        $this->assertArrayNotHasKey('base_weapon_id', $row);

        $this->post('/api/admin/import', ['file' => new UploadedFile($zip, 'e.zip', 'application/zip', null, true), 'mode' => 'replace'], ['Accept' => 'application/json'])->assertOk();
        $woodhatch = Weapon::query()->where('name', 'Woodhatch')->first();
        $this->assertSame('Sportflinte', $woodhatch->base?->name);
    }
}
