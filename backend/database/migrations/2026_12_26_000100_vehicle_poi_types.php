<?php

use App\Enums\PoiType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ort-Kategorien Flugzeug, Hubschrauber und Stuntsprung (Liste folgt dem Enum). */
return new class extends Migration
{
    private const NEW = ['airplane', 'helicopter', 'stunt_jump'];

    private function check(array $types): void
    {
        $list = implode(', ', array_map(fn ($t) => "'$t'", $types));
        DB::statement('ALTER TABLE pins DROP CONSTRAINT pins_poi_type_check');
        DB::statement("ALTER TABLE pins ADD CONSTRAINT pins_poi_type_check CHECK (poi_type IN ($list))");
    }

    public function up(): void
    {
        $this->check(array_map(fn (PoiType $t) => $t->value, PoiType::cases()));
    }

    public function down(): void
    {
        DB::table('pins')->whereIn('poi_type', self::NEW)->update(['poi_type' => 'poi']);
        $this->check(array_values(array_diff(array_map(fn (PoiType $t) => $t->value, PoiType::cases()), self::NEW)));
    }
};
