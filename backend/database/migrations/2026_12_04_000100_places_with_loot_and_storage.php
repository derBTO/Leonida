<?php

use App\Enums\PoiType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ort-Kategorie Juwelier (Liste folgt dem Enum) und Lagerplätze bei Fahrzeugen.
 * Orte mit Beute brauchen keine Schemaänderung: sie nutzen pin_loot_types und die Loot-Felder der Pins.
 */
return new class extends Migration
{
    private function check(array $types): void
    {
        $list = implode(', ', array_map(fn ($t) => "'$t'", $types));
        DB::statement('ALTER TABLE pins DROP CONSTRAINT pins_poi_type_check');
        DB::statement("ALTER TABLE pins ADD CONSTRAINT pins_poi_type_check CHECK (poi_type IN ($list))");
    }

    public function up(): void
    {
        $this->check(array_map(fn (PoiType $t) => $t->value, PoiType::cases()));
        DB::statement('ALTER TABLE vehicles ADD COLUMN storage_slots integer NULL CHECK (storage_slots >= 0 AND storage_slots <= 100)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE vehicles DROP COLUMN storage_slots');
        DB::table('pins')->where('poi_type', 'jeweler')->update(['poi_type' => 'poi']);
        $this->check(array_values(array_diff(array_map(fn (PoiType $t) => $t->value, PoiType::cases()), ['jeweler'])));
    }
};
