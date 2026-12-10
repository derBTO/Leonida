<?php

namespace App\Enums;

/** Tracker eines Fahrzeugs. NULL = unbekannt, None = „Ohne“ (wie bei Sicherheit und Zugang) */
enum Tracker: string
{
    use EnumHelpers;

    case None = 'none';
    case Standard = 'standard';
    case Advanced = 'advanced';
    case Military = 'military';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Ohne',
            self::Standard => 'Standard',
            self::Advanced => 'Advanced',
            self::Military => 'Militär',
        };
    }

    /** Frühere Bezeichnung, damit ältere CSV-Dateien weiter passen */
    public function aliases(): array
    {
        return $this === self::None ? ['nicht vorhanden'] : [];
    }
}
