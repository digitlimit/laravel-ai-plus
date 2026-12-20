<?php

namespace Digitlimit\AiPlus\Events;

use Digitlimit\AiPlus\Video\VideoEstimate;
use Digitlimit\AiPlus\Video\VideoRequest;
use Illuminate\Database\Eloquent\Model;

final readonly class GeneratingVideo
{
    public function __construct(
        public VideoRequest $request,
        public VideoEstimate $estimate,
        public ?Model $billable,
    ) {}
}
