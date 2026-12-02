<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Verzweigte Puzzle: Nach den gemeinsamen Schritten kann sich ein Puzzle in zwei bis vier Stränge
 * teilen (z. B. Entscheidung A und B). trails.branches = Namen der Stränge (leer = keine Verzweigung),
 * trail_steps.branch = Index des Strangs (NULL = gemeinsamer Teil). Stränge laufen nicht wieder zusammen.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE trails ADD COLUMN branches jsonb NOT NULL DEFAULT '[]'::jsonb;
        ALTER TABLE trail_steps ADD COLUMN branch smallint NULL CHECK (branch BETWEEN 0 AND 3);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DELETE FROM trail_steps WHERE branch IS NOT NULL AND branch > 0;
        ALTER TABLE trail_steps DROP COLUMN branch;
        ALTER TABLE trails DROP COLUMN branches;
        SQL);
    }
};
