<?php

namespace Digitlimit\AiPlus\Budget;

use Closure;
use Digitlimit\AiPlus\Contracts\BudgetLimitResolver;
use Digitlimit\AiPlus\Contracts\UsageRepository;
use Digitlimit\AiPlus\Events\BudgetExceeded;
use Digitlimit\AiPlus\Exceptions\BudgetExceededException;
use Digitlimit\AiPlus\Support\Money;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\Eloquent\Model;

/**
 * Decides whether a billable may spend more, and serialises reservations
 * per billable so that parallel requests cannot overshoot the limit.
 */
final readonly class BudgetGuard
{
    public function __construct(
        private UsageRepository $usage,
        private BudgetLimitResolver $limits,
        private Cache $cache,
        private Period $period = Period::Month,
        private int $lockSeconds = 10,
    ) {}

    public function period(): Period
    {
        return $this->period;
    }

    public function limit(Model $billable): ?Money
    {
        return $this->limits->limitFor($billable);
    }

    public function spent(Model $billable): Money
    {
        return $this->usage->spentBy($billable, $this->period->start());
    }

    /**
     * Money left in the current period, or null for unlimited.
     */
    public function remaining(Model $billable): ?Money
    {
        $limit = $this->limit($billable);

        return $limit?->minus($this->spent($billable));
    }

    /**
     * @throws BudgetExceededException when the amount is above the max spend or the billable's budget.
     */
    public function ensureCanSpend(?Model $billable, ?Money $amount = null, ?Money $maxSpend = null): void
    {
        $amount ??= Money::zero();

        if ($maxSpend !== null && $amount->greaterThan($maxSpend)) {
            $this->fail(BudgetExceededException::forMaxSpend($billable, $maxSpend, $amount));
        }

        if ($billable === null || ($limit = $this->limit($billable)) === null) {
            return;
        }

        $spent = $this->spent($billable);

        // Zero-cost checks (text agents, whose cost is known only afterwards)
        // pass while money is left; priced requests must fit in what is left.
        $exceeded = $amount->isZero()
            ? ! $limit->greaterThan($spent)
            : $spent->plus($amount)->greaterThan($limit);

        if ($exceeded) {
            $this->fail(BudgetExceededException::forBudget($billable, $limit, $spent, $amount));
        }
    }

    /**
     * Check the budget and run the callback (normally a reservation) under a per-billable lock.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $reserve
     * @return TResult
     *
     * @throws BudgetExceededException
     */
    public function guarded(?Model $billable, ?Money $amount, ?Money $maxSpend, Closure $reserve): mixed
    {
        if ($billable === null) {
            $this->ensureCanSpend(null, $amount, $maxSpend);

            return $reserve();
        }

        $key = 'ai-plus:budget:'.$billable->getMorphClass().':'.$billable->getKey();

        return $this->cache->lock($key, $this->lockSeconds)->block($this->lockSeconds, function () use ($billable, $amount, $maxSpend, $reserve) {
            $this->ensureCanSpend($billable, $amount, $maxSpend);

            return $reserve();
        });
    }

    private function fail(BudgetExceededException $exception): never
    {
        event(new BudgetExceeded(
            $exception->billable, $exception->limit, $exception->spent, $exception->requested,
        ));

        throw $exception;
    }
}
