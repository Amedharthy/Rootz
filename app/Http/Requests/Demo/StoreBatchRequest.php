<?php

namespace App\Http\Requests\Demo;

class StoreBatchRequest extends BatchRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'variety_id' => ['required', 'integer', 'exists:varieties,id'],
            'seed_variety_id' => ['required', 'integer', 'exists:seed_varieties,id'],
            'zone_id' => ['required', 'integer', 'exists:zones,id'],
            'sown_at' => ['bail', 'required', ...$this->sowingDateRules()],
        ];
    }
}
