<?php

namespace Digitlimit\AiPlus\Contracts;

/**
 * Implement on a billable model (user, team, workspace) to give it its own spend limit.
 */
interface HasAiBudget
{
    /**
     * The spend limit in USD for the configured period, or null for unlimited.
     */
    public function aiBudgetLimit(): float|int|null;
}
