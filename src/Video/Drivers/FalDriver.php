<?php

namespace Digitlimit\AiPlus\Video\Drivers;

use Digitlimit\AiPlus\Contracts\VideoDriver;
use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Video\GeneratedVideo;
use Digitlimit\AiPlus\Video\VideoRequest;
use Digitlimit\AiPlus\Video\VideoStatus;
use Digitlimit\AiPlus\Video\VideoSubmission;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * fal.ai queue API: https://docs.fal.ai/model-apis/model-endpoints/queue
 */
final readonly class FalDriver implements VideoDriver
{
    /**
     * @param  array{key?: string|null, url?: string, model?: string, timeout?: int}  $config
     */
    public function __construct(
        private Http $http,
        private string $name,
        private array $config,
    ) {}

    public function defaultModel(): string
    {
        return $this->config['model'] ?? 'fal-ai/bytedance/seedance/v1/pro/fast/text-to-video';
    }

    public function submit(VideoRequest $request): VideoSubmission
    {
        $base = rtrim($this->config['url'] ?? 'https://queue.fal.run', '/');

        $data = $this->json(
            $this->send(fn (PendingRequest $http) => $http->post("{$base}/{$request->model}", $this->input($request)))
        );

        if (! isset($data['request_id'], $data['status_url'], $data['response_url'])) {
            throw VideoGenerationException::failed($this->name, 'unexpected submit response.');
        }

        return new VideoSubmission($request, $data['request_id'], [
            'status_url' => $data['status_url'],
            'response_url' => $data['response_url'],
        ]);
    }

    public function status(VideoSubmission $submission): VideoStatus
    {
        $data = $this->json($this->send(fn (PendingRequest $http) => $http->get($submission->handles['status_url'])));

        return match ($data['status'] ?? null) {
            'IN_QUEUE' => VideoStatus::Queued,
            'IN_PROGRESS' => VideoStatus::Running,
            'COMPLETED' => VideoStatus::Completed,
            default => VideoStatus::Failed,
        };
    }

    public function result(VideoSubmission $submission): GeneratedVideo
    {
        $data = $this->json($this->send(fn (PendingRequest $http) => $http->get($submission->handles['response_url'])));

        $url = $data['video']['url'] ?? null;

        if (! is_string($url)) {
            throw VideoGenerationException::failed($this->name, 'the result has no video URL.');
        }

        return new GeneratedVideo(
            url: $url,
            mimeType: $data['video']['content_type'] ?? 'video/mp4',
            seconds: isset($data['duration']) ? (float) $data['duration'] : null,
            raw: $data,
        );
    }

    /**
     * Map the neutral request to fal input. Raw options are merged last.
     *
     * @return array<string, mixed>
     */
    private function input(VideoRequest $request): array
    {
        $input = array_filter([
            'prompt' => $request->prompt,
            'duration' => $request->seconds !== null ? (string) $request->seconds : null,
            'resolution' => $request->resolution,
            'aspect_ratio' => $request->aspectRatio,
            'image_url' => $request->imageUrl,
        ], fn ($value) => $value !== null);

        return array_merge($input, $request->options);
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call): Response
    {
        $http = $this->http
            ->withHeaders(['Authorization' => 'Key '.($this->config['key'] ?? '')])
            ->acceptJson()
            ->timeout($this->config['timeout'] ?? 30);

        try {
            $response = $call($http);
        } catch (ConnectionException $e) {
            throw VideoGenerationException::failed($this->name, $e->getMessage(), $e);
        }

        if ($response->failed()) {
            $detail = $response->json('detail');

            throw VideoGenerationException::failed(
                $this->name,
                is_string($detail) ? $detail : "HTTP {$response->status()}: ".mb_substr($response->body(), 0, 300),
            );
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        return (array) $response->json();
    }
}
