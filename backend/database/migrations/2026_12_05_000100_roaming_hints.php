<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ortlose Hinweise: Hinweise ohne festen Ort (QR-Plakate, NPCs, die überall auftauchen) haben keine
 * Koordinaten. Nur Hinweise dürfen ortlos sein; x und y sind entweder beide gesetzt oder beide leer.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pins ALTER COLUMN x DROP NOT NULL, ALTER COLUMN y DROP NOT NULL');
        DB::statement("ALTER TABLE pins ADD CONSTRAINT pins_roaming_check CHECK ((x IS NULL) = (y IS NULL) AND (x IS NOT NULL OR kind = 'hint'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pins DROP CONSTRAINT pins_roaming_check');
        DB::table('pins')->whereNull('x')->update(['x' => 0, 'y' => 0]);
        DB::statement('ALTER TABLE pins ALTER COLUMN x SET NOT NULL, ALTER COLUMN y SET NOT NULL');
    }
};
