<?php

namespace Digitlimit\AiPlus\Contracts;

use Digitlimit\AiPlus\Support\Money;
use Illuminate\Database\Eloquent\Model;

interface BudgetLimitResolver
{
    /**
     * The spend limit for the billable, or null for unlimited.
     */
    public function limitFor(Model $billable): ?Money;
}
