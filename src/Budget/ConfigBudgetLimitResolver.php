<?php

namespace Digitlimit\AiPlus\Budget;

use Digitlimit\AiPlus\Contracts\BudgetLimitResolver;
use Digitlimit\AiPlus\Contracts\HasAiBudget;
use Digitlimit\AiPlus\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * The billable's own limit when it implements HasAiBudget, else the configured default.
 */
final readonly class ConfigBudgetLimitResolver implements BudgetLimitResolver
{
    public function __construct(private float|int|string|null $defaultLimit = null) {}

    public function limitFor(Model $billable): ?Money
    {
        $limit = $billable instanceof HasAiBudget
            ? $billable->aiBudgetLimit()
            : $this->defaultLimit;

        return $limit === null || $limit === '' ? null : Money::usd($limit);
    }
}
