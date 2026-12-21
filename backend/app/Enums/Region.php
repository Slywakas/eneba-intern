<?php

namespace App\Enums;

enum Region: string
{
    case Global = 'global';
    case Europe = 'europe';
    case UnitedStates = 'united_states';
    case UnitedKingdom = 'united_kingdom';

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::Europe => 'Europe',
            self::UnitedStates => 'United States',
            self::UnitedKingdom => 'United Kingdom',
        };
    }
}
