<?php

namespace Digitlimit\AiPlus\Events;

use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Measurement;
use Digitlimit\AiPlus\Usage\Models\AiUsage;

final readonly class UsageRecorded
{
    public function __construct(
        public AiUsage $usage,
        public Measurement $measurement,
        public ?Money $cost,
    ) {}
}
