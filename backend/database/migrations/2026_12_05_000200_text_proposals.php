<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Korrekturvorschläge für Texte (Rechtschreibung/Grammatik): hochgeladene Korrekturdatei, deren
 * Änderungen in der Verwaltung einzeln geprüft (alt/neu) und übernommen oder verworfen werden.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE text_proposals (
                id bigserial PRIMARY KEY,
                name varchar(200) NOT NULL,
                status varchar(10) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'done')),
                items jsonb NOT NULL DEFAULT '[]',
                created_by bigint NULL REFERENCES users(id) ON DELETE SET NULL,
                created_at timestamp NULL,
                updated_at timestamp NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE text_proposals');
    }
};
