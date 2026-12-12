<?php

namespace App\Http\Requests\Demo;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => [
                'required',
                'array',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (collect($value)->sum(fn ($item) => is_array($item) ? (int) ($item['kg'] ?? 0) : 0) < 1) {
                        $fail('Add at least one kilogram to order.');
                    }
                },
            ],
            'items.*.variety_id' => ['required', 'integer', 'distinct', 'exists:varieties,id'],
            'items.*.kg' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /** @return array<int, int> */
    public function kilograms(): array
    {
        return collect($this->validated('items'))
            ->mapWithKeys(fn (array $item) => [(int) $item['variety_id'] => (int) $item['kg']])
            ->all();
    }
}
