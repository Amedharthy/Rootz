<?php

namespace App\Enums;

/**
 * What the farm measures, and the band each reading should stay inside.
 *
 * The case values are the column names on `sensor_readings`.
 */
enum Metric: string
{
    case Ec = 'ec';
    case Ph = 'ph';
    case AirTemp = 'air_temp';
    case WaterTemp = 'water_temp';
    case Humidity = 'humidity';

    public function label(): string
    {
        return match ($this) {
            self::Ec => 'EC',
            self::Ph => 'pH',
            self::AirTemp => 'Air temp',
            self::WaterTemp => 'Water temp',
            self::Humidity => 'Humidity',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Ec => 'mS/cm',
            self::Ph => '',
            self::AirTemp, self::WaterTemp => '°C',
            self::Humidity => '%',
        };
    }

    public function min(): float
    {
        return match ($this) {
            self::Ec => 1.4,
            self::Ph => 5.8,
            self::AirTemp => 20.0,
            self::WaterTemp => 18.0,
            self::Humidity => 55.0,
        };
    }

    /** Both ends at the same precision: "1.4–2.0", but "55–70". */
    public function band(): string
    {
        $decimals = fmod($this->min(), 1) === 0.0 && fmod($this->max(), 1) === 0.0 ? 0 : 1;

        return number_format($this->min(), $decimals).'–'.number_format($this->max(), $decimals);
    }

    public function max(): float
    {
        return match ($this) {
            self::Ec => 2.0,
            self::Ph => 6.3,
            self::AirTemp => 24.0,
            self::WaterTemp => 21.0,
            self::Humidity => 70.0,
        };
    }

    public function decimals(): int
    {
        return match ($this) {
            self::Ec, self::Ph => 2,
            self::AirTemp, self::WaterTemp => 1,
            self::Humidity => 0,
        };
    }

    /** @return array{key: string, label: string, unit: string, min: float, max: float, decimals: int} */
    public function toArray(): array
    {
        return [
            'key' => $this->value,
            'label' => $this->label(),
            'unit' => $this->unit(),
            'min' => $this->min(),
            'max' => $this->max(),
            'decimals' => $this->decimals(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function definitions(): array
    {
        return array_map(fn (self $metric) => $metric->toArray(), self::cases());
    }
}
