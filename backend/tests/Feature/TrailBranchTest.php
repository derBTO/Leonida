<?php

namespace Tests\Feature;

use App\Models\Trail;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Verzweigte Puzzle: gemeinsame Schritte, dann Strang A und B mit eigener Nummerierung und eigenem Fortschritt. */
class TrailBranchTest extends TestCase
{
    private function forked(array $extra = []): array
    {
        return $this->postJson('/api/trails', $extra + ['name' => 'Die Entscheidung', 'branches' => ['Polizei rufen', 'Selbst erledigen'], 'steps' => [
            ['title' => 'Anruf annehmen'],
            ['title' => 'Treffpunkt'],
            ['title' => 'Revier', 'branch' => 0],
            ['title' => 'Akte holen', 'branch' => 0, 'parallel' => true],
            ['title' => 'Belohnung', 'branch' => 0],
            ['title' => 'Hinterhalt', 'branch' => 1],
        ]])->assertCreated()->json('item');
    }

    public function test_branches_are_numbered_from_the_fork(): void
    {
        $this->actingAs($this->editor());
        $trail = $this->forked();
        $this->assertSame(['Polizei rufen', 'Selbst erledigen'], $trail['branches']);
        $this->assertSame([1, 2, 1, 1, 2, 1], array_column($trail['steps'], 'position'));
        $this->assertSame([null, null, 0, 0, 0, 1], array_column($trail['steps'], 'branch'));
        // 1, 2 und die Verzweigung als 3
        $this->assertSame(3, $trail['step_count']);
        $this->assertSame(2, $trail['branch_count']);
        // ohne Fortschritt: gemeinsame Schritte plus längster Strang
        $this->assertSame([0, 5], [$trail['steps_done'], $trail['steps_total']]);
    }

    public function test_progress_follows_the_chosen_branch(): void
    {
        $this->actingAs($this->editor());
        $trail = $this->forked();
        $ids = array_column($trail['steps'], 'id');
        $this->putJson("/api/trails/{$trail['id']}/steps/{$ids[0]}/progress", ['done' => true])->assertOk();
        $after = $this->putJson("/api/trails/{$trail['id']}/steps/{$ids[5]}/progress", ['done' => true])->assertOk()->json('item');
        // Strang B gewählt: 2 gemeinsame + 1 Schritt in B
        $this->assertSame([2, 3], [$after['steps_done'], $after['steps_total']]);
        $list = collect($this->getJson('/api/trails')->json('items'))->firstWhere('id', $trail['id']);
        $this->assertSame([2, 3], [$list['steps_done'], $list['steps_total']]);
    }

    public function test_editing_can_remove_the_fork(): void
    {
        $this->actingAs($this->editor());
        $trail = $this->forked();
        $plain = $this->putJson("/api/trails/{$trail['id']}", ['name' => 'Ohne', 'branches' => [], 'steps' => [
            ['id' => $trail['steps'][0]['id'], 'title' => 'Anruf annehmen'],
            ['title' => 'Weiter'],
        ]])->assertOk()->json('item');
        $this->assertSame([], $plain['branches']);
        $this->assertSame([null, null], array_column($plain['steps'], 'branch'));
        $this->assertSame([1, 2], array_column($plain['steps'], 'position'));
    }

    public function test_validation_of_branches(): void
    {
        $this->actingAs($this->editor());
        $this->postJson('/api/trails', ['name' => 'X', 'branches' => ['Nur einer'], 'steps' => [['title' => 'a', 'branch' => 0]]])
            ->assertJsonValidationErrors(['branches' => 'mindestens zwei']);
        $this->postJson('/api/trails', ['name' => 'X', 'branches' => ['A', 'B'], 'steps' => [['title' => 'a', 'branch' => 0], ['title' => 'c', 'branch' => 2]]])
            ->assertJsonValidationErrors(['steps.1.branch']);
        $this->postJson('/api/trails', ['name' => 'X', 'branches' => ['A', 'B'], 'steps' => [['title' => 'a', 'branch' => 0]]])
            ->assertJsonValidationErrors(['branches' => 'mindestens einen Schritt']);
        // leere Namen werden zu „Strang A/B“
        $trail = $this->postJson('/api/trails', ['name' => 'X', 'branches' => ['', ' '], 'steps' => [['title' => 'a', 'branch' => 0], ['title' => 'b', 'branch' => 1]]])
            ->assertCreated()->json('item');
        $this->assertSame(['Strang A', 'Strang B'], $trail['branches']);
    }

    public function test_export_import_keeps_branches(): void
    {
        $this->actingAs($this->admin());
        $this->forked();
        $response = $this->get('/api/admin/export')->assertOk();
        $zip = tempnam(sys_get_temp_dir(), 'exp').'.zip';
        copy($response->baseResponse->getFile()->getPathname(), $zip);
        $this->post('/api/admin/import', ['file' => new UploadedFile($zip, 'e.zip', 'application/zip', null, true), 'mode' => 'replace'], ['Accept' => 'application/json'])
            ->assertOk();
        $trail = Trail::query()->sole()->toApi();
        $this->assertSame(['Polizei rufen', 'Selbst erledigen'], $trail['branches']);
        $this->assertSame([null, null, 0, 0, 0, 1], array_column($trail['steps'], 'branch'));
        $this->assertSame([1, 2, 1, 1, 2, 1], array_column($trail['steps'], 'position'));
    }

    public function test_branches_can_merge_again(): void
    {
        $this->actingAs($this->editor());
        $trail = $this->postJson('/api/trails', ['name' => 'Wieder vereint', 'branches' => ['Polizei', 'Selbst'], 'steps' => [
            ['title' => 'Anruf'],
            ['title' => 'Revier', 'branch' => 0],
            ['title' => 'Hinterhalt', 'branch' => 1],
            ['title' => 'Beute', 'branch' => 1],
            ['title' => 'Belohnung abholen'],
            ['title' => 'Feiern', 'parallel' => true],
            ['title' => 'Nachspiel'],
        ]])->assertCreated()->json('item');
        $this->assertSame([[1, null], [1, 0], [1, 1], [2, 1], [3, null], [3, null], [4, null]],
            array_map(fn ($s) => [$s['position'], $s['branch']], $trail['steps']));
        // Weg = gemeinsam vorher + längster Strang + gemeinsam danach
        $this->assertSame(6, $this->getJson('/api/trails')->json('items.0.steps_total'));

        $this->postJson('/api/trails', ['name' => 'Kaputt', 'branches' => ['A', 'B'], 'steps' => [
            ['title' => 'a', 'branch' => 0], ['title' => 'b', 'branch' => 1], ['title' => 'zusammen'], ['title' => 'nochmal A', 'branch' => 0],
        ]])->assertJsonValidationErrors(['steps.3.branch' => 'Zusammenführung']);
    }

    public function test_numbering_rules_and_old_numbers(): void
    {
        $p = fn (array $steps) => Trail::positions(array_map(fn ($s) => ['branch' => $s[0], 'parallel' => $s[1] ?? false], $steps));
        // 1, 2, Verzweigung 3, A1 A2 | B1 B2 B3 B4, dann 4
        $this->assertSame([1, 2, 1, 2, 1, 2, 3, 4, 4], $p([[null], [null], [0], [0], [1], [1], [1], [1], [null]]));
        // ohne gemeinsamen Anfang: Verzweigung 1, danach 2
        $this->assertSame([1, 1, 2], $p([[0], [1], [null]]));
        // alte Nummern (Strang zählte ab dem gemeinsamen Teil weiter) → neue, parallel bleibt erhalten
        $old = [['branch' => null, 'position' => 1], ['branch' => null, 'position' => 2], ['branch' => 0, 'position' => 3], ['branch' => 0, 'position' => 3],
            ['branch' => 1, 'position' => 3], ['branch' => 1, 'position' => 4], ['branch' => null, 'position' => 5]];
        $this->assertSame([1, 2, 1, 1, 1, 2, 4], Trail::positions(Trail::parallelFlags($old)));
    }

    public function test_stat_boosts_as_reward(): void
    {
        $this->actingAs($this->editor());
        $trail = $this->postJson('/api/trails', ['name' => 'Training', 'boosts' => ['stamina', 'health'], 'steps' => [['title' => 'Laufen']]])->assertCreated()->json('item');
        $this->assertSame(['health', 'stamina'], $trail['boosts']);
        $this->assertSame(['health', 'stamina'], $this->getJson('/api/trails')->json('items.0.boosts'));
        $this->postJson('/api/trails', ['name' => 'X', 'boosts' => ['luck'], 'steps' => [['title' => 'a']]])->assertJsonValidationErrors('boosts.0');
    }
}
