<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Mod-Kategorien einer Waffe (fest verbaute Aufsätze, v. a. bei Unique-Waffen), Liste von Schlüsseln. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE weapons ADD COLUMN mods jsonb NOT NULL DEFAULT '[]'");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE weapons DROP COLUMN mods');
    }
};
