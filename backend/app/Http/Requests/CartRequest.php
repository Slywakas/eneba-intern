<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Cart contents as "items[offer id] = quantity". */
class CartRequest extends FormRequest
{
    private const MAX_LINES = 20;

    private const MAX_QUANTITY = 10;

    public function rules(): array
    {
        return [
            'items' => ['array', 'max:'.self::MAX_LINES, function (string $name, array $items, Closure $fail) {
                foreach (array_keys($items) as $offerId) {
                    if (! is_int($offerId)) {
                        $fail('The cart contains an unknown item.');
                    }
                }
            }],
            'items.*' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /** @return array<int, int> */
    public function quantities(): array
    {
        return array_map('intval', $this->validated('items', []));
    }
}
