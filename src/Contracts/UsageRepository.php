<?php

namespace Digitlimit\AiPlus\Contracts;

use DateTimeInterface;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Measurement;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Digitlimit\AiPlus\Usage\UsageStatus;
use Illuminate\Database\Eloquent\Model;

interface UsageRepository
{
    /**
     * Write one usage entry to the ledger.
     *
     * @param  array<string, mixed>  $meta
     */
    public function record(
        Measurement $measurement,
        ?Money $cost,
        ?Model $billable = null,
        UsageStatus $status = UsageStatus::Settled,
        array $meta = [],
    ): AiUsage;

    /**
     * Turn a reservation into a settled entry with its final measurement and cost.
     */
    public function settle(int $usageId, Measurement $measurement, ?Money $cost): void;

    /**
     * Give a reservation back so it no longer counts towards spend.
     */
    public function release(int $usageId): void;

    /**
     * Total reserved and settled spend of the billable since the given time (null: all time).
     */
    public function spentBy(Model $billable, ?DateTimeInterface $since = null): Money;
}
