<?php

namespace Digitlimit\AiPlus\Exceptions;

use Digitlimit\AiPlus\Support\Money;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

final class BudgetExceededException extends RuntimeException
{
    public function __construct(
        public readonly ?Model $billable,
        public readonly ?Money $limit,
        public readonly Money $spent,
        public readonly Money $requested,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function forBudget(Model $billable, Money $limit, Money $spent, Money $requested): self
    {
        return new self($billable, $limit, $spent, $requested, sprintf(
            'AI budget exceeded: %s spent of %s, %s requested.',
            $spent->format(), $limit->format(), $requested->format(),
        ));
    }

    public static function forMaxSpend(?Model $billable, Money $maxSpend, Money $requested): self
    {
        return new self($billable, null, Money::zero(), $requested, sprintf(
            'Estimated cost %s is above the max spend of %s.',
            $requested->format(), $maxSpend->format(),
        ));
    }
}
