<?php

namespace App\Http\Requests\Demo;

use App\Enums\BatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvanceBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $transplanting = Rule::requiredIf($this->input('to') === BatchStatus::Transplanted->value);
        $harvesting = Rule::requiredIf($this->input('to') === BatchStatus::Harvested->value);

        return [
            'to' => ['required', Rule::enum(BatchStatus::class)],
            'zone_id' => [$transplanting, 'nullable', 'integer'],
            'total_weight_kg' => [$harvesting, 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'grade' => [$harvesting, 'nullable', Rule::in(['A', 'B', 'C'])],
            'reject_count' => [$harvesting, 'nullable', 'integer', 'min:0'],
            'reject_reason' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function stage(): BatchStatus
    {
        return BatchStatus::from($this->validated('to'));
    }

    /** @return array<string, mixed> */
    public function details(): array
    {
        $data = $this->validated();

        return match ($this->stage()) {
            BatchStatus::Transplanted => ['zone_id' => (int) $data['zone_id']],
            BatchStatus::Harvested => [
                'total_weight_g' => (int) round((float) $data['total_weight_kg'] * 1000),
                'grade' => $data['grade'],
                'reject_count' => (int) $data['reject_count'],
                'reject_reason' => $data['reject_reason'] ?? null,
            ],
            default => [],
        };
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['zone_id' => 'channel', 'total_weight_kg' => 'total weight', 'reject_count' => 'number of rejects'];
    }
}
