<?php

namespace App\Support;

class Billing
{
    public const MANUAL = 'manual';

    public const SIMULATED = 'simulated';

    /**
     * How paid plans are paid for. The simulated mode activates plans without any payment, so it is
     * never honoured in production, whatever the configuration says.
     */
    public static function mode(): string
    {
        $mode = config('billing.mode');

        return $mode === self::SIMULATED && ! app()->isProduction() ? self::SIMULATED : self::MANUAL;
    }

    public static function isSimulated(): bool
    {
        return self::mode() === self::SIMULATED;
    }
}
