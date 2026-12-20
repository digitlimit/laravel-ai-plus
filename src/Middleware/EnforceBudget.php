<?php

namespace Digitlimit\AiPlus\Middleware;

use Closure;
use Digitlimit\AiPlus\Budget\BudgetGuard;
use Digitlimit\AiPlus\Support\BillableContext;
use Laravel\Ai\PendingStep;

/**
 * laravel/ai agent middleware: refuse to start an agent run when the
 * current billable has no budget left.
 *
 *     public function middleware(): array
 *     {
 *         return [app(EnforceBudget::class)];
 *     }
 */
final readonly class EnforceBudget
{
    public function __construct(
        private BudgetGuard $guard,
        private BillableContext $billable,
    ) {}

    public function handle(PendingStep $step, Closure $next): mixed
    {
        if ($step->isFirstStep()) {
            $this->guard->ensureCanSpend($this->billable->current());
        }

        return $next($step);
    }
}
