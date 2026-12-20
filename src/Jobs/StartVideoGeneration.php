<?php

namespace Digitlimit\AiPlus\Jobs;

use Digitlimit\AiPlus\Jobs\Concerns\UsesVideoQueue;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Video\VideoGenerator;
use Digitlimit\AiPlus\Video\VideoRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Reserves the budget, submits the video, then hands over to polling.
 * Budget and price errors fail the job at once; they will not pass on retry.
 */
final class StartVideoGeneration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesVideoQueue;

    public int $tries = 1;

    public function __construct(
        public VideoRequest $request,
        public ?Model $billable = null,
        public ?Money $maxSpend = null,
        public ?string $disk = null,
        public string $directory = '',
    ) {
        $this->useVideoQueue();
    }

    public function handle(VideoGenerator $generator): void
    {
        $submission = $generator->start($this->request, $this->billable, $this->maxSpend);

        PollVideoGeneration::dispatch($submission, 1, $this->disk, $this->directory)
            ->delay(now()->addSeconds($generator->pollInterval()));
    }
}
