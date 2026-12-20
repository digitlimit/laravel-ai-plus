<?php

namespace Digitlimit\AiPlus\Events;

use Digitlimit\AiPlus\Support\Money;
use Illuminate\Database\Eloquent\Model;

final readonly class BudgetExceeded
{
    /**
     * @param  Money|null  $limit  Null when a per-call max spend, not the billable's budget, was exceeded.
     */
    public function __construct(
        public ?Model $billable,
        public ?Money $limit,
        public Money $spent,
        public Money $requested,
    ) {}
}
