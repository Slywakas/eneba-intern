<?php

namespace App\Http\Requests;

use App\Enums\Platform;
use App\Enums\ProductSort;
use App\Enums\ProductType;
use App\Enums\Region;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogRequest extends FormRequest
{
    private const LIST_FILTERS = ['type', 'platform', 'region', 'genre'];

    /** Lists arrive as "platform=steam,xbox", which keeps shared store links readable. */
    protected function prepareForValidation(): void
    {
        foreach (self::LIST_FILTERS as $name) {
            $value = $this->query($name);
            if (is_string($value)) {
                $this->merge([$name => array_values(array_filter(explode(',', $value), 'strlen'))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['array'],
            'type.*' => [Rule::enum(ProductType::class)],
            'platform' => ['array'],
            'platform.*' => [Rule::enum(Platform::class)],
            'region' => ['array'],
            'region.*' => [Rule::enum(Region::class)],
            'genre' => ['array'],
            'genre.*' => ['string', 'max:50'],
            // In euros, as typed by the visitor.
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'sort' => ['nullable', Rule::enum(ProductSort::class)],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
