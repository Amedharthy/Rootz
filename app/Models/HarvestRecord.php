<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HarvestRecord extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['harvested_at' => 'immutable_datetime'];
    }
}
