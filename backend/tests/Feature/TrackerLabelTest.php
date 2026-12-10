<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Tracker „none“ heißt wie Sicherheit und Zugang „Ohne“; die alte Bezeichnung gilt im CSV-Import weiter. */
class TrackerLabelTest extends TestCase
{
    public function test_none_is_labelled_ohne(): void
    {
        $none = collect($this->getJson('/api/meta')->json('enums.tracker'))->firstWhere('value', 'none');
        $this->assertSame('Ohne', $none['label']);
    }

    public function test_csv_import_accepts_old_and_new_label(): void
    {
        $this->actingAs($this->admin());
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "name,tracker\nAlt,Nicht vorhanden\nNeu,Ohne\n");
        $this->post('/api/admin/catalog-import/vehicles', ['file' => new UploadedFile($path, 'v.csv', 'text/csv', null, true)], ['Accept' => 'application/json'])->assertOk();
        $items = collect($this->getJson('/api/vehicles')->json('items'))->keyBy('name');
        foreach (['Alt', 'Neu'] as $name) {
            $this->assertSame('none', $this->getJson('/api/vehicles/'.$items[$name]['id'])->json('item.tracker'), $name);
        }
    }
}
