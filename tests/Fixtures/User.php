<?php

namespace Digitlimit\AiPlus\Tests\Fixtures;

use Digitlimit\AiPlus\Contracts\HasAiBudget;
use Illuminate\Database\Eloquent\Model;

class User extends Model implements HasAiBudget
{
    protected $guarded = [];

    public function aiBudgetLimit(): float|int|null
    {
        return $this->ai_budget === null ? null : (float) $this->ai_budget;
    }
}
