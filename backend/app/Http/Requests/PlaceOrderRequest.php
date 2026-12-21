<?php

namespace App\Http\Requests;

class PlaceOrderRequest extends CartRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        array_unshift($rules['items'], 'required');

        return [...$rules, 'total_cents' => ['required', 'integer', 'min:0']];
    }
}
