<?php

namespace Digitlimit\AiPlus\Events;

use Digitlimit\AiPlus\Video\VideoSubmission;
use Throwable;

final readonly class VideoFailed
{
    public function __construct(
        public VideoSubmission $submission,
        public Throwable $reason,
    ) {}
}
