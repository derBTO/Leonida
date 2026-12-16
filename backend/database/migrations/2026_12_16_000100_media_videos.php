<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kurze Videos in Hinweis-Schritten: `media` bekommt eine Art (Bild/Video), ein Vorschaubild
 * (aus dem Browser, als WebP gespeichert) und die Länge in Sekunden.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE media
                ADD COLUMN kind varchar(10) NOT NULL DEFAULT 'image' CHECK (kind IN ('image', 'video')),
                ADD COLUMN poster_path varchar(255) NULL,
                ADD COLUMN duration numeric(6,1) NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE media DROP COLUMN kind, DROP COLUMN poster_path, DROP COLUMN duration');
    }
};
