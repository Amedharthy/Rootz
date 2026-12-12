<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Seeded = 'seeded';
    case Nursery = 'nursery';
    case Transplanted = 'transplanted';
    case Growing = 'growing';
    case Ready = 'ready';
    case Harvested = 'harvested';
    case Delivered = 'delivered';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** The only stage this one may move to. */
    public function next(): ?self
    {
        $cases = self::cases();

        return $cases[array_search($this, $cases, true) + 1] ?? null;
    }

    /** Whether the plants are still in the farm, taking up space. */
    public function occupiesSpace(): bool
    {
        return ! in_array($this, [self::Harvested, self::Delivered], true);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->occupiesSpace()));
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $status) => ['value' => $status->value, 'label' => $status->label()], self::cases());
    }
}
