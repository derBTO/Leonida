<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Die aus gtadb.org übernommenen Orte werden nicht mehr gebraucht (Wunsch BTO, 02.12.2026).
 *
 * Gelöscht werden nur unberührte gtadb-Orte: nie von jemandem bearbeitet, ohne verknüpfte Waffen,
 * Fahrzeuge, Bilder, Codes, Schritte oder Loottypen und von keinem Hinweis oder Puzzle-Schritt
 * referenziert. Wurde ein gtadb-Ort bearbeitet oder verknüpft, bleibt er als normaler Pin erhalten
 * (Herkunft wird gelöscht), damit keine Arbeit verloren geht.
 */
return new class extends Migration
{
    public function up(): void
    {
        $untouched = "source = 'gtadb' AND updated_by IS NULL
            AND NOT EXISTS (SELECT 1 FROM pin_weapons x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pin_vehicles x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pin_images x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pin_codes x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pin_steps x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pin_loot_types x WHERE x.pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM pins h WHERE h.place_pin_id = pins.id)
            AND NOT EXISTS (SELECT 1 FROM trail_steps x WHERE x.pin_id = pins.id)";
        $deleted = DB::delete("DELETE FROM pins WHERE $untouched");
        $kept = DB::update("UPDATE pins SET source = NULL WHERE source = 'gtadb'");
        if ($deleted || $kept) {
            DB::table('audit_log')->insert([
                'user_id' => null, 'action' => 'delete', 'entity' => 'pins', 'entity_id' => null,
                'summary' => 'gtadb-Orte entfernt',
                'changes' => json_encode(['deleted' => $deleted, 'kept_as_own' => $kept]),
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Gelöschte Orte lassen sich nur aus einem Backup zurückholen.
    }
};
