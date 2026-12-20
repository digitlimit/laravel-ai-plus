<?php

namespace Digitlimit\AiPlus\Jobs\Concerns;

trait UsesVideoQueue
{
    protected function useVideoQueue(): void
    {
        $this->onConnection(config('ai-plus.video.queue.connection'));
        $this->onQueue(config('ai-plus.video.queue.name'));
    }
}
