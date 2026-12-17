<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Hinweis-Schritte können statt Bild/Video einen YouTube-Link haben (für Videos über 20 MB). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pin_steps ADD COLUMN youtube_id varchar(11) NULL, ADD COLUMN youtube_start integer NULL');
        // ein Schritt braucht Text, Bild/Video oder YouTube-Link (vorher nur Text oder Bild)
        DB::statement('ALTER TABLE pin_steps DROP CONSTRAINT IF EXISTS pin_steps_check');
        DB::statement('ALTER TABLE pin_steps ADD CONSTRAINT pin_steps_check CHECK (text IS NOT NULL OR media_id IS NOT NULL OR youtube_id IS NOT NULL)');
    }

    public function down(): void
    {
        DB::statement('DELETE FROM pin_steps WHERE text IS NULL AND media_id IS NULL');
        DB::statement('ALTER TABLE pin_steps DROP CONSTRAINT IF EXISTS pin_steps_check');
        DB::statement('ALTER TABLE pin_steps DROP COLUMN youtube_id, DROP COLUMN youtube_start');
        DB::statement('ALTER TABLE pin_steps ADD CONSTRAINT pin_steps_check CHECK (text IS NOT NULL OR media_id IS NOT NULL)');
    }
};
