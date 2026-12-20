<?php

namespace Digitlimit\AiPlus\Usage;

use Digitlimit\AiPlus\Contracts\UsageRepository;
use Digitlimit\AiPlus\Events\UsageRecorded;
use Digitlimit\AiPlus\Pricing\CostCalculator;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Illuminate\Database\Eloquent\Model;

/**
 * The single place where measured usage is priced and written down.
 */
final readonly class UsageLedger
{
    public function __construct(
        private UsageRepository $usage,
        private CostCalculator $calculator,
        private bool $enabled = true,
    ) {}

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function estimate(Measurement $measurement): ?Money
    {
        return $this->calculator->cost($measurement);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(Measurement $measurement, ?Model $billable = null, array $meta = []): ?AiUsage
    {
        if (! $this->enabled) {
            return null;
        }

        $cost = $this->calculator->cost($measurement);

        $entry = $this->usage->record($measurement, $cost, $billable, UsageStatus::Settled, $meta);

        event(new UsageRecorded($entry, $measurement, $cost));

        return $entry;
    }

    /**
     * Hold the estimated cost against the billable before a long-running generation starts.
     *
     * @param  array<string, mixed>  $meta
     */
    public function reserve(Measurement $measurement, ?Money $estimate, ?Model $billable, array $meta = []): AiUsage
    {
        return $this->usage->record($measurement, $estimate, $billable, UsageStatus::Reserved, $meta);
    }

    public function settle(int $reservationId, Measurement $measurement): ?Money
    {
        $cost = $this->calculator->cost($measurement);

        $this->usage->settle($reservationId, $measurement, $cost);

        if ($entry = AiUsage::query()->find($reservationId)) {
            event(new UsageRecorded($entry, $measurement, $cost));
        }

        return $cost;
    }

    public function release(int $reservationId): void
    {
        $this->usage->release($reservationId);
    }
}
