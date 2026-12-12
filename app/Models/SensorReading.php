<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorReading extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'immutable_datetime',
            'ec' => 'float',
            'ph' => 'float',
            'air_temp' => 'float',
            'water_temp' => 'float',
            'humidity' => 'float',
        ];
    }
}
