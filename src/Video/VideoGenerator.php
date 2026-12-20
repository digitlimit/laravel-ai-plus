<?php

namespace Digitlimit\AiPlus\Video;

use Digitlimit\AiPlus\Budget\BudgetGuard;
use Digitlimit\AiPlus\Events\GeneratingVideo;
use Digitlimit\AiPlus\Events\VideoFailed;
use Digitlimit\AiPlus\Events\VideoGenerated;
use Digitlimit\AiPlus\Exceptions\BudgetExceededException;
use Digitlimit\AiPlus\Exceptions\UnknownPriceException;
use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Measurement;
use Digitlimit\AiPlus\Usage\UsageKind;
use Digitlimit\AiPlus\Usage\UsageLedger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Runs the life of one video: estimate, reserve budget, submit, poll,
 * then settle or release the reservation. Sync and queued generation
 * share these steps.
 */
final readonly class VideoGenerator
{
    public function __construct(
        private VideoManager $manager,
        private UsageLedger $ledger,
        private BudgetGuard $guard,
        private bool $denyUnknownPrices = false,
        private int $pollInterval = 5,
        private int $maxAttempts = 120,
    ) {}

    public function estimate(VideoRequest $request): VideoEstimate
    {
        $request = $this->target($request);

        return new VideoEstimate(
            $request->provider,
            $request->model,
            $request->seconds,
            $request->resolution,
            $request->seconds !== null ? $this->ledger->estimate($this->measure($request)) : null,
        );
    }

    /**
     * Check the budget, hold the estimated cost, and submit the request.
     *
     * @throws BudgetExceededException|UnknownPriceException|VideoGenerationException
     */
    public function start(VideoRequest $request, ?Model $billable = null, ?Money $maxSpend = null): VideoSubmission
    {
        $estimate = $this->estimate($request);
        $request = $this->target($request);

        if (! $estimate->isKnown() && ($maxSpend !== null || $this->denyUnknownPrices)) {
            throw UnknownPriceException::for($request->provider, $request->model, 'the video cost cannot be estimated (set seconds() and a price)');
        }

        $reservation = $this->guard->guarded($billable, $estimate->cost, $maxSpend, fn () => $this->ledger->enabled()
            ? $this->ledger->reserve($this->measure($request), $estimate->cost, $billable, ['estimate' => true])
            : null
        );

        event(new GeneratingVideo($request, $estimate, $billable));

        try {
            $submission = $this->manager->provider($request->provider)->submit($request);
        } catch (Throwable $e) {
            $this->fail(new VideoSubmission($request, 'unsubmitted', [], $reservation?->id), $e);

            throw $e;
        }

        return $submission->withReservation($reservation?->id);
    }

    public function status(VideoSubmission $submission): VideoStatus
    {
        return $this->manager->provider($submission->provider())->status($submission);
    }

    /**
     * Fetch the finished video, settle its cost, and optionally store it on a disk.
     *
     * @throws VideoGenerationException
     */
    public function complete(VideoSubmission $submission, ?string $disk = null, string $directory = ''): VideoResponse
    {
        try {
            $video = $this->manager->provider($submission->provider())->result($submission);
        } catch (Throwable $e) {
            $this->fail($submission, $e);

            throw $e;
        }

        $measurement = $this->measure($submission->request, $video->seconds, $submission->id);

        $cost = $submission->reservationId !== null
            ? $this->ledger->settle($submission->reservationId, $measurement)
            : $this->ledger->estimate($measurement);

        $response = new VideoResponse($video, $submission, $cost);

        if ($disk !== null && ($path = $response->store($directory, $disk))) {
            $response = $response->storedAt($path, $disk);
        }

        event(new VideoGenerated($response));

        return $response;
    }

    /**
     * Release the reserved money and announce the failure.
     */
    public function fail(VideoSubmission $submission, Throwable $reason): void
    {
        if ($submission->reservationId !== null) {
            $this->ledger->release($submission->reservationId);
        }

        event(new VideoFailed($submission, $reason));
    }

    /**
     * Generate and wait for the video in this process.
     *
     * @throws BudgetExceededException|UnknownPriceException|VideoGenerationException
     */
    public function generate(VideoRequest $request, ?Model $billable = null, ?Money $maxSpend = null): VideoResponse
    {
        $submission = $this->start($request, $billable, $maxSpend);

        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $status = $this->status($submission);

            if ($status->isFinished()) {
                return $this->complete($submission);
            }

            Sleep::for($this->pollInterval)->seconds();
        }

        $exception = VideoGenerationException::timedOut($submission->provider(), $this->maxAttempts);

        $this->fail($submission, $exception);

        throw $exception;
    }

    public function pollInterval(): int
    {
        return $this->pollInterval;
    }

    public function maxAttempts(): int
    {
        return $this->maxAttempts;
    }

    private function target(VideoRequest $request): VideoRequest
    {
        $provider = $request->provider ?? $this->manager->defaultProvider();
        $model = $request->model ?? $this->manager->provider($provider)->defaultModel();

        return $request->forTarget($provider, $model);
    }

    private function measure(VideoRequest $request, ?float $seconds = null, ?string $invocationId = null): Measurement
    {
        return new Measurement(
            kind: UsageKind::Video,
            provider: (string) $request->provider,
            model: (string) $request->model,
            seconds: $seconds ?? (float) ($request->seconds ?? 0),
            resolution: $request->resolution,
            invocationId: $invocationId,
        );
    }
}
