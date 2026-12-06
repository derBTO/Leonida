<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Mod-Kategorien bei Waffen (fest verbaute Aufsätze), feste Reihenfolge Lauf … Schaft. */
class WeaponModsTest extends TestCase
{
    public function test_mods_are_saved_in_fixed_order(): void
    {
        $this->actingAs($this->admin());
        $item = $this->postJson('/api/weapons', ['name' => 'Jack Sheepe', 'mods' => ['stock', 'light', 'suppressor']])->assertCreated()->json('item');
        $this->assertSame(['light', 'suppressor', 'stock'], $item['mods']);
        $this->assertSame(['light', 'suppressor', 'stock'], collect($this->getJson('/api/weapons')->json('items'))->firstWhere('id', $item['id'])['mods']);
        $this->putJson("/api/weapons/{$item['id']}", ['name' => 'Jack Sheepe', 'mods' => ['barrel', 'light']])->assertOk()->assertJsonPath('item.mods', ['barrel', 'light']);
        $this->postJson('/api/weapons', ['name' => 'X', 'mods' => ['laser']])->assertJsonValidationErrors('mods.0');
        $this->postJson('/api/weapons', ['name' => 'Ohne'])->assertCreated()->assertJsonPath('item.mods', []);
    }

    public function test_csv_import_reads_mods_by_label_or_key(): void
    {
        $this->actingAs($this->admin());
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "name,mods\nWoodhatch,\"Schaft, Lauf\"\nKaputt,Laser\n");
        $res = $this->post('/api/admin/catalog-import/weapons', ['file' => new UploadedFile($path, 'w.csv', 'text/csv', null, true)], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertSame(1, $res['report']['created'] ?? $res['created'] ?? null);
        $this->assertStringContainsString('unbekannter Mod', json_encode($res, JSON_UNESCAPED_UNICODE));
        $id = collect($this->getJson('/api/weapons')->json('items'))->firstWhere('name', 'Woodhatch')['id'];
        $this->assertSame(['barrel', 'stock'], $this->getJson("/api/weapons/$id")->json('item.mods'));
    }

    public function test_summary_lists_who_found_an_item(): void
    {
        $this->actingAs($this->admin());
        $gun = $this->postJson('/api/weapons', ['name' => 'Gefunden'])->json('item.id');
        $this->postJson('/api/weapons', ['name' => 'Nie gesehen'])->assertCreated();
        $editor = $this->editor();
        $this->actingAs($editor);
        $this->postJson('/api/pins', ['title' => 'Kiste', 'x' => 0, 'y' => 0, 'loot_types' => ['weapons'], 'weapon_ids' => [$gun]])->assertCreated();
        // ortloser Hinweis zählt nicht als Fundort
        $this->postJson('/api/pins', ['kind' => 'hint', 'roaming' => true, 'title' => 'Plakat', 'weapon_ids' => [$gun]])->assertCreated();
        $items = collect($this->getJson('/api/weapons')->json('items'))->keyBy('name');
        $this->assertSame([$editor->id], $items['Gefunden']['finder_ids']);
        $this->assertSame(1, $items['Gefunden']['location_count']);
        $this->assertSame([], $items['Nie gesehen']['finder_ids']);
    }
}
