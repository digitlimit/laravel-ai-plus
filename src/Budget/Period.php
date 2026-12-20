<?php

namespace Digitlimit\AiPlus\Budget;

use Carbon\CarbonImmutable;

enum Period: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
    case Lifetime = 'lifetime';

    /**
     * When the current period started, or null for lifetime budgets.
     */
    public function start(?CarbonImmutable $now = null): ?CarbonImmutable
    {
        $now ??= CarbonImmutable::now();

        return match ($this) {
            self::Day => $now->startOfDay(),
            self::Week => $now->startOfWeek(),
            self::Month => $now->startOfMonth(),
            self::Year => $now->startOfYear(),
            self::Lifetime => null,
        };
    }
}
