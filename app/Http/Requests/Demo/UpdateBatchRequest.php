<?php

namespace App\Http\Requests\Demo;

class UpdateBatchRequest extends BatchRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'sown_at' => ['bail', 'sometimes', 'required', ...$this->sowingDateRules()],
        ];
    }
}
