<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['kg' => 'integer', 'unit_price_baisa' => 'integer'];
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(Variety::class);
    }
}
