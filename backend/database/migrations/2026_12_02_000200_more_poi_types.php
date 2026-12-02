<?php

use App\Enums\PoiType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Neue Ort-Kategorien zu den Icons von BTO (Fast Food, Fitnessstudio, Elektronik, …). Liste folgt dem Enum. */
return new class extends Migration
{
    private const OLD = ['poi', 'photo', 'ammunation', 'bar', 'gas_station', 'groceries', 'clothing', 'tattoo', 'garage', 'tuning', 'barber',
        'pay_and_spray', 'workshop', 'airport', 'harbor', 'military', 'restaurant', 'apartment', 'race', 'bus_stop', 'train_stop'];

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
        DB::table('pins')->whereNotIn('poi_type', self::OLD)->update(['poi_type' => 'poi']);
        $this->check(self::OLD);
    }
};
