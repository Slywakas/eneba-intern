<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** An expected obstacle during checkout, with a message meant for the buyer. */
class CheckoutException extends RuntimeException
{
    private function __construct(string $message, private readonly int $status)
    {
        parent::__construct($message);
    }

    public static function conflict(string $message): self
    {
        return new self($message, 409);
    }

    public static function paymentFailed(string $message): self
    {
        return new self($message, 402);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }

    /** Not a fault of the application, so it does not belong in the error log. */
    public function report(): bool
    {
        return true;
    }
}
