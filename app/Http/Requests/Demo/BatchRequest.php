<?php

namespace App\Http\Requests\Demo;

use App\Support\Demo\FarmClock;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Rules shared by creating and editing a batch. */
abstract class BatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    protected function commonRules(): array
    {
        return [
            'seed_lot' => ['required', 'string', 'max:60'],
            'plant_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allocations' => [
                'present',
                'array',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail) {
                    $total = collect($value)->sum(fn ($row) => is_array($row) && is_numeric($row['percent'] ?? null) ? $row['percent'] : 0);

                    if ($total > 100) {
                        $fail("Client shares add up to {$total}%. They cannot go over 100%.");
                    }
                },
            ],
            'allocations.*.client_id' => ['required', 'integer', 'distinct', Rule::exists('clients', 'id')->where('is_contracted', true)],
            'allocations.*.percent' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /**
     * The form speaks Muscat wall-clock time, with no offset attached.
     *
     * @return list<mixed>
     */
    protected function sowingDateRules(): array
    {
        return [
            'date_format:Y-m-d\TH:i',
            function (string $attribute, mixed $value, Closure $fail) {
                $sownAt = FarmClock::parse($value);

                if ($sownAt->isAfter(now()->addMinutes(5))) {
                    $fail('The sowing date cannot be in the future.');
                } elseif (FarmClock::daysBetween($sownAt, now()) > config('demo.cycle_days')) {
                    $fail('The sowing date cannot be more than '.config('demo.cycle_days').' days ago.');
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function batchData(): array
    {
        $data = $this->validated();

        foreach (['variety_id', 'seed_variety_id', 'zone_id', 'plant_count'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (int) $data[$key];
            }
        }

        if (isset($data['sown_at'])) {
            $data['sown_at'] = FarmClock::parse($data['sown_at']);
        }

        $data['allocations'] = array_map(
            fn (array $row) => ['client_id' => (int) $row['client_id'], 'percent' => (int) $row['percent']],
            array_values($data['allocations'])
        );

        return $data;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'variety_id' => 'variety',
            'seed_variety_id' => 'seed variety',
            'zone_id' => 'zone',
            'plant_count' => 'number of plants',
            'sown_at' => 'sowing date',
            'allocations.*.client_id' => 'client',
            'allocations.*.percent' => 'client share',
        ];
    }
}
