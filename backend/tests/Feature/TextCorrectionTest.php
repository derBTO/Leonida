<?php

namespace Tests\Feature;

use App\Models\Pin;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Textkorrektur: Export → korrigierte Datei → Vorschlag mit alt/neu → übernehmen, Konflikte erkennen. */
class TextCorrectionTest extends TestCase
{
    private function upload(array $data): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE));

        return $this->post('/api/admin/texts/proposals', ['file' => new UploadedFile($path, 'korrektur.json', 'application/json', null, true)], ['Accept' => 'application/json']);
    }

    public function test_export_propose_and_apply(): void
    {
        $this->actingAs($this->admin());
        $pin = $this->postJson('/api/pins', ['kind' => 'hint', 'title' => 'Zetel im Diner', 'description' => 'Der Zetel leigt auf dem Tresen.', 'x' => 0, 'y' => 0,
            'codes' => [['label' => 'Tresor', 'code' => '1234', 'description' => 'hinter dem Bild']]])->json('pin');
        $trail = $this->postJson('/api/trails', ['name' => 'Die Entscheidnug', 'branches' => ['Polizei rufen', 'Selbst erledigen'], 'steps' => [
            ['title' => 'Anruf'], ['title' => 'Revier', 'branch' => 0], ['title' => 'Hinterhalt', 'branch' => 1],
        ]])->json('item');

        $export = $this->get('/api/admin/texts/export')->assertOk()->json();
        $this->assertSame('leonida-texte', $export['format']);
        $byKey = collect($export['items'])->keyBy('key');
        $this->assertSame('Hinweis „Zetel im Diner“ · Titel', $byKey["pins:{$pin['id']}:title"]['label']);
        $this->assertTrue($byKey->has("trails:{$trail['id']}:branches.1"));

        // korrigieren: drei Texte ändern
        $items = collect($export['items'])->map(function ($i) use ($pin, $trail) {
            return match ($i['key']) {
                "pins:{$pin['id']}:title" => ['text' => 'Zettel im Diner'] + $i,
                "pins:{$pin['id']}:description" => ['text' => 'Der Zettel liegt auf dem Tresen.'] + $i,
                "trails:{$trail['id']}:name" => ['text' => 'Die Entscheidung'] + $i,
                default => $i,
            };
        })->all();
        // zwischendurch ändert jemand die Beschreibung → Konflikt
        Pin::query()->whereKey($pin['id'])->update(['description' => 'Neu geschrieben.']);

        $proposal = $this->upload(['items' => $items] + $export)->assertCreated()->json('item');
        $this->assertSame(['pending' => 2, 'conflict' => 1, 'applied' => 0, 'rejected' => 0], $proposal['counts']);
        $title = collect($proposal['items'])->firstWhere('key', "pins:{$pin['id']}:title");
        $this->assertSame(['Zetel im Diner', 'Zettel im Diner'], [$title['old'], $title['new']]);

        // Titel übernehmen, Konflikt bleibt
        $res = $this->postJson("/api/admin/texts/proposals/{$proposal['id']}/decide", ['keys' => ["pins:{$pin['id']}:title", "pins:{$pin['id']}:description"], 'accept' => true])->assertOk();
        $this->assertSame(['applied' => 1, 'rejected' => 0, 'conflicts' => 1], $res->json('result'));
        $this->assertSame('Zettel im Diner', Pin::query()->find($pin['id'])->title);
        $this->assertSame('Neu geschrieben.', Pin::query()->find($pin['id'])->description);

        // Rest verwerfen → erledigt
        $res = $this->postJson("/api/admin/texts/proposals/{$proposal['id']}/decide", ['keys' => ["trails:{$trail['id']}:name", "pins:{$pin['id']}:description"], 'accept' => false])->assertOk();
        $this->assertSame('done', $res->json('item.status'));
        $this->assertSame('Die Entscheidnug', $this->getJson("/api/trails/{$trail['id']}")->json('item.name'));
        $this->assertSame(1, count($this->getJson('/api/admin/texts/proposals')->json('items')));
    }

    public function test_branch_names_and_invalid_files(): void
    {
        $this->actingAs($this->admin());
        $trail = $this->postJson('/api/trails', ['name' => 'X', 'branches' => ['Polizie', 'Selbst'], 'steps' => [
            ['title' => 'a', 'branch' => 0], ['title' => 'b', 'branch' => 1],
        ]])->json('item');
        $export = $this->get('/api/admin/texts/export')->json();
        $items = collect($export['items'])->map(fn ($i) => $i['key'] === "trails:{$trail['id']}:branches.0" ? ['text' => 'Polizei'] + $i : $i)->all();
        $proposal = $this->upload(['items' => $items] + $export)->assertCreated()->json('item');
        $this->postJson("/api/admin/texts/proposals/{$proposal['id']}/decide", ['keys' => ["trails:{$trail['id']}:branches.0"], 'accept' => true])->assertOk();
        $this->assertSame(['Polizei', 'Selbst'], $this->getJson("/api/trails/{$trail['id']}")->json('item.branches'));

        $this->upload(['format' => 'anders', 'items' => []])->assertJsonValidationErrors('file');
        $this->upload($export)->assertJsonValidationErrors(['file' => 'keine geänderten']);
        $this->upload(['format' => 'leonida-texte', 'items' => [['key' => 'users:1:password', 'hash' => 'x', 'text' => 'y']]])->assertJsonValidationErrors(['file' => 'Unbekannter']);
    }

    public function test_only_admin(): void
    {
        $this->actingAs($this->editor());
        $this->get('/api/admin/texts/export')->assertForbidden();
        $this->getJson('/api/admin/texts/proposals')->assertForbidden();
    }
}
