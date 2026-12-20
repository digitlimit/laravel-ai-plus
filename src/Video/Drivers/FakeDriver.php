<?php

namespace Digitlimit\AiPlus\Video\Drivers;

use Closure;
use Digitlimit\AiPlus\Contracts\VideoDriver;
use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Video\GeneratedVideo;
use Digitlimit\AiPlus\Video\VideoRequest;
use Digitlimit\AiPlus\Video\VideoStatus;
use Digitlimit\AiPlus\Video\VideoSubmission;
use Throwable;

/**
 * Test double: finishes every video at once, spends nothing, and records
 * each request so tests can assert on it.
 */
final class FakeDriver implements VideoDriver
{
    /** @var list<VideoRequest> */
    private array $requests = [];

    /** @var array<string, GeneratedVideo|Throwable> */
    private array $outcomes = [];

    /**
     * Responses are used in order: a URL, a GeneratedVideo, or a Throwable
     * to fail with. A closure receives each request and returns one of those.
     *
     * @param  array<int, GeneratedVideo|string|Throwable>|Closure(VideoRequest): (GeneratedVideo|string|Throwable)  $responses
     */
    public function __construct(private array|Closure $responses = []) {}

    public function defaultModel(): string
    {
        return 'fake-video-model';
    }

    public function submit(VideoRequest $request): VideoSubmission
    {
        $this->requests[] = $request;
        $id = 'fake-'.count($this->requests);

        $this->outcomes[$id] = $this->nextOutcome($request, $id);

        return new VideoSubmission($request, $id);
    }

    public function status(VideoSubmission $submission): VideoStatus
    {
        return ($this->outcomes[$submission->id] ?? null) instanceof Throwable
            ? VideoStatus::Failed
            : VideoStatus::Completed;
    }

    public function result(VideoSubmission $submission): GeneratedVideo
    {
        $outcome = $this->outcomes[$submission->id]
            ?? new GeneratedVideo("https://fake.test/{$submission->id}.mp4", seconds: $submission->request->seconds);

        if ($outcome instanceof Throwable) {
            throw $outcome instanceof VideoGenerationException
                ? $outcome
                : VideoGenerationException::failed($submission->provider(), $outcome->getMessage(), $outcome);
        }

        return $outcome;
    }

    /**
     * @return list<VideoRequest>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    private function nextOutcome(VideoRequest $request, string $id): GeneratedVideo|Throwable
    {
        $response = $this->responses instanceof Closure
            ? ($this->responses)($request)
            : array_shift($this->responses);

        return match (true) {
            $response instanceof GeneratedVideo, $response instanceof Throwable => $response,
            is_string($response) => new GeneratedVideo($response, seconds: $request->seconds),
            default => new GeneratedVideo("https://fake.test/{$id}.mp4", seconds: $request->seconds),
        };
    }
}
