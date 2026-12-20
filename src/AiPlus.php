<?php

namespace Digitlimit\AiPlus;

use Closure;
use Digitlimit\AiPlus\Budget\BudgetGuard;
use Digitlimit\AiPlus\Contracts\PriceBook;
use Digitlimit\AiPlus\Pricing\Price;
use Digitlimit\AiPlus\Support\BillableContext;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Entry point behind the AiPlus facade (a thin facade over the services).
 */
final readonly class AiPlus
{
    public function __construct(
        private BillableContext $context,
        private BudgetGuard $budget,
        private PriceBook $prices,
    ) {}

    /**
     * Charge every AI call made inside the callback to the given model.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function for(?Model $billable, Closure $callback): mixed
    {
        return $this->context->run($billable, $callback);
    }

    /**
     * Charge AI calls to the given model for the rest of the request or job.
     */
    public function bill(?Model $billable): void
    {
        $this->context->set($billable);
    }

    /**
     * Decide who pays when nothing else was set, e.g. fn () => auth()->user()?->currentTeam.
     *
     * @param  Closure(): ?Model  $resolver
     */
    public function resolveBillableUsing(Closure $resolver): void
    {
        $this->context->resolveUsing($resolver);
    }

    /**
     * @param  Price|array<string, mixed>  $price
     */
    public function price(string $key, Price|array $price): void
    {
        $this->prices->put($key, $price);
    }

    public function spent(Model $billable): Money
    {
        return $this->budget->spent($billable);
    }

    public function remaining(Model $billable): ?Money
    {
        return $this->budget->remaining($billable);
    }

    public function limit(Model $billable): ?Money
    {
        return $this->budget->limit($billable);
    }

    /**
     * @throws Exceptions\BudgetExceededException
     */
    public function ensureCanSpend(?Model $billable, float|int $dollars = 0): void
    {
        $this->budget->ensureCanSpend($billable ?? $this->context->current(), Money::usd($dollars));
    }

    /**
     * Query the usage ledger.
     *
     * @return Builder<AiUsage>
     */
    public function usage(): Builder
    {
        return AiUsage::query();
    }
}
