<?php

namespace Digitlimit\AiPlus\Jobs;

use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Jobs\Concerns\UsesVideoQueue;
use Digitlimit\AiPlus\Video\VideoGenerator;
use Digitlimit\AiPlus\Video\VideoSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Checks a submitted video once. Re-dispatches itself with a delay until
 * the video finishes or the attempt limit is reached, so no worker sleeps.
 */
final class PollVideoGeneration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, UsesVideoQueue;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public VideoSubmission $submission,
        public int $attempt = 1,
        public ?string $disk = null,
        public string $directory = '',
    ) {
        $this->useVideoQueue();
    }

    public function handle(VideoGenerator $generator): void
    {
        // Status errors throw and are retried; after the last try failed() releases the budget.
        if ($generator->status($this->submission)->isFinished()) {
            $this->complete($generator);

            return;
        }

        if ($this->attempt >= $generator->maxAttempts()) {
            $generator->fail(
                $this->submission,
                VideoGenerationException::timedOut($this->submission->provider(), $this->attempt),
            );

            return;
        }

        self::dispatch($this->submission, $this->attempt + 1, $this->disk, $this->directory)
            ->delay(now()->addSeconds($generator->pollInterval()));
    }

    /**
     * The status check kept failing: give the reserved money back.
     */
    public function failed(Throwable $exception): void
    {
        app(VideoGenerator::class)->fail($this->submission, $exception);
    }

    /**
     * A failed result is final and the generator has already released the
     * budget and fired VideoFailed, so the job ends without a retry.
     */
    private function complete(VideoGenerator $generator): void
    {
        try {
            $generator->complete($this->submission, $this->disk, $this->directory);
        } catch (VideoGenerationException $e) {
            report($e);
            $this->delete();
        }
    }
}
