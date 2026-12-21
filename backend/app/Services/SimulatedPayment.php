<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use Illuminate\Support\Str;

/**
 * Stands in for a payment provider. The buyer picks one of these test cards instead of
 * typing a number, so nobody can enter a real card by mistake.
 */
class SimulatedPayment
{
    private const METHODS = [
        'approved' => ['label' => 'Test card ending 4242', 'hint' => 'The payment succeeds', 'error' => null],
        'declined' => ['label' => 'Test card ending 0002', 'hint' => 'The bank declines the payment', 'error' => 'The bank declined the payment. Try another card.'],
        'no_funds' => ['label' => 'Test card ending 9995', 'hint' => 'Not enough money on the card', 'error' => 'There is not enough money on this card. Try another card.'],
    ];

    /** @return list<array{id: string, label: string, hint: string}> */
    public function methods(): array
    {
        return array_map(
            fn (string $id, array $method) => ['id' => $id, 'label' => $method['label'], 'hint' => $method['hint']],
            array_keys(self::METHODS),
            self::METHODS,
        );
    }

    /** @return list<string> */
    public static function ids(): array
    {
        return array_keys(self::METHODS);
    }

    /** @return string the reference of the successful payment */
    public function charge(string $method, int $amountCents): string
    {
        if ($error = self::METHODS[$method]['error']) {
            throw CheckoutException::paymentFailed($error);
        }

        return "TEST-$amountCents-".Str::upper(Str::random(10));
    }
}
