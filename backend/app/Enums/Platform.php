<?php

namespace App\Enums;

enum Platform: string
{
    case Steam = 'steam';
    case Epic = 'epic';
    case Gog = 'gog';
    case Rockstar = 'rockstar';
    case Xbox = 'xbox';
    case PlayStation = 'playstation';
    case Nintendo = 'nintendo';
    case Roblox = 'roblox';
    case Microsoft = 'microsoft';

    public function label(): string
    {
        return match ($this) {
            self::Steam => 'Steam',
            self::Epic => 'Epic Games',
            self::Gog => 'GOG',
            self::Rockstar => 'Rockstar Games',
            self::Xbox => 'Xbox Live',
            self::PlayStation => 'PSN',
            self::Nintendo => 'Nintendo',
            self::Roblox => 'Roblox',
            self::Microsoft => 'Microsoft Store',
        };
    }
}
