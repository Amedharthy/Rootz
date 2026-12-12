<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Who opened the private demo, and who tried to. */
class DemoAccessLog extends Model
{
    use MassPrunable;

    public const GRANTED = 'granted';

    public const DENIED = 'denied';

    public const LOCKED_OUT = 'locked_out';

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(90));
    }
}
