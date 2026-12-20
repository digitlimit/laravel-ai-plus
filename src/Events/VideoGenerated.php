<?php

namespace Digitlimit\AiPlus\Events;

use Digitlimit\AiPlus\Video\VideoResponse;

final readonly class VideoGenerated
{
    public function __construct(public VideoResponse $response) {}
}
