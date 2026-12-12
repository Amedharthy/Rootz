<?php

namespace App\Support\Demo;

use Throwable;

/** Whether each half of the demo is switched on. Every doubt resolves to "no". */
class DemoAccess
{
    public static function isOpen(): bool
    {
        return config('demo.enabled')
            && ! self::hasExpired()
            && filled(config('demo.username'))
            && filled(config('demo.password'));
    }

    public static function publicBatchesAreOpen(): bool
    {
        return (bool) config('demo.public_batch_enabled');
    }

    private static function hasExpired(): bool
    {
        $expiry = config('demo.expires_at');

        if (blank($expiry)) {
            return false;
        }

        try {
            $moment = FarmClock::parse($expiry);
        } catch (Throwable) {
            // An unreadable expiry date must not mean "never expires".
            return true;
        }

        // "2026-12-20" means through the end of the 20th, not from its first second.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($expiry))) {
            $moment = $moment->endOfDay();
        }

        return $moment->isPast();
    }
}
