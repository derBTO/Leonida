<?php

use App\Models\Trail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Werte-Boosts als Puzzle-Belohnung (Gesundheit, Fokus, Ausdauer) und neue Schrittnummern:
 * Stränge zählen eigenständig ab 1 (A1, B1 …), die Verzweigung hat eine eigene Nummer, nach der
 * Zusammenführung geht es mit der Nummer danach weiter. Bestehende Puzzle werden umnummeriert.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE trails ADD COLUMN boosts jsonb NOT NULL DEFAULT '[]'");
        $this->renumber(fn (array $steps) => Trail::positions(Trail::parallelFlags($steps)));
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE trails DROP COLUMN boosts');
    }

    private function renumber(callable $positions): void
    {
        foreach (DB::table('trails')->pluck('id') as $trailId) {
            $steps = DB::table('trail_steps')->where('trail_id', $trailId)->orderBy('sort_order')->orderBy('id')->get(['id', 'branch', 'position']);
            $new = $positions($steps->map(fn ($s) => ['branch' => $s->branch, 'position' => $s->position])->all());
            foreach ($steps->values() as $i => $s) {
                if ((int) $s->position !== $new[$i]) {
                    DB::table('trail_steps')->where('id', $s->id)->update(['position' => $new[$i]]);
                }
            }
        }
    }
};
