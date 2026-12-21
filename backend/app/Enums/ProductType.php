<?php

namespace App\Enums;

enum ProductType: string
{
    case Game = 'game';
    case Dlc = 'dlc';
    case GiftCard = 'gift_card';
    case Subscription = 'subscription';
    case Software = 'software';

    public function label(): string
    {
        return match ($this) {
            self::Game => 'Games',
            self::Dlc => 'DLC',
            self::GiftCard => 'Gift cards',
            self::Subscription => 'Subscriptions',
            self::Software => 'Software',
        };
    }
}
