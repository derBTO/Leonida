<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Basismodell einer Waffe (z. B. legendäre Variante „Woodhatch“ → Sportflinte). Wird das Basismodell
 * gelöscht, bleibt die Variante ohne Referenz bestehen.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE weapons ADD COLUMN base_weapon_id bigint NULL REFERENCES weapons(id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE weapons ADD CONSTRAINT weapons_base_not_self CHECK (base_weapon_id IS NULL OR base_weapon_id <> id)');
        DB::statement('CREATE INDEX weapons_base_weapon_id_index ON weapons (base_weapon_id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE weapons DROP COLUMN base_weapon_id');
    }
};
