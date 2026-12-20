<?php

namespace Digitlimit\AiPlus\Video;

use Digitlimit\AiPlus\Jobs\StartVideoGeneration;
use Digitlimit\AiPlus\Support\BillableContext;
use Digitlimit\AiPlus\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Files\RemoteImage;

/**
 * Fluent builder for one video generation.
 *
 *     Video::of('A market at sunrise')->seconds(5)->resolution('720p')
 *         ->for($user)->maxSpend(1.00)->queue();
 */
final class PendingVideoGeneration
{
    use Conditionable;

    private ?int $seconds = null;

    private ?string $resolution = null;

    private ?string $aspectRatio = null;

    private ?string $imageUrl = null;

    /** @var array<string, mixed> */
    private array $options = [];

    private ?Model $billable = null;

    private ?Money $maxSpend = null;

    private ?string $disk = null;

    private string $directory = '';

    public function __construct(
        private readonly string $prompt,
        private readonly VideoGenerator $generator,
        private readonly BillableContext $context,
    ) {
        if (blank($prompt)) {
            throw new InvalidArgumentException('A prompt is required to generate a video.');
        }
    }

    public function seconds(int $seconds): self
    {
        $this->seconds = $seconds;

        return $this;
    }

    public function resolution(string $resolution): self
    {
        $this->resolution = $resolution;

        return $this;
    }

    public function aspectRatio(string $ratio): self
    {
        $this->aspectRatio = $ratio;

        return $this;
    }

    public function landscape(): self
    {
        return $this->aspectRatio('16:9');
    }

    public function portrait(): self
    {
        return $this->aspectRatio('9:16');
    }

    public function square(): self
    {
        return $this->aspectRatio('1:1');
    }

    /**
     * Animate a starting image (image-to-video): a URL or a laravel/ai image file.
     */
    public function image(Image|string $image): self
    {
        $this->imageUrl = match (true) {
            is_string($image) => $image,
            $image instanceof RemoteImage => $image->url,
            default => 'data:'.($image->mimeType() ?? 'image/png').';base64,'.base64_encode($image->content()),
        };

        return $this;
    }

    /**
     * Raw provider input, merged last so it can set anything the provider supports.
     *
     * @param  array<string, mixed>  $options
     */
    public function withProviderOptions(array $options): self
    {
        $this->options = array_merge($this->options, $options);

        return $this;
    }

    /**
     * Charge the video to this model and enforce its budget.
     */
    public function for(?Model $billable): self
    {
        $this->billable = $billable;

        return $this;
    }

    /**
     * Refuse to generate when the estimate is above this amount in USD.
     */
    public function maxSpend(float|int $dollars): self
    {
        $this->maxSpend = Money::usd($dollars);

        return $this;
    }

    /**
     * When queued, download the finished video to this disk.
     */
    public function storeOn(?string $disk = null, string $directory = 'videos'): self
    {
        $this->disk = $disk ?? (string) config('filesystems.default');
        $this->directory = $directory;

        return $this;
    }

    public function estimate(?string $provider = null, ?string $model = null): VideoEstimate
    {
        return $this->generator->estimate($this->request($provider, $model));
    }

    /**
     * Generate the video and wait for it in this process.
     */
    public function generate(?string $provider = null, ?string $model = null): VideoResponse
    {
        return $this->generator->generate($this->request($provider, $model), $this->billable(), $this->maxSpend);
    }

    /**
     * Generate the video on the queue. Listen for VideoGenerated / VideoFailed.
     */
    public function queue(?string $provider = null, ?string $model = null): PendingDispatch
    {
        return StartVideoGeneration::dispatch(
            $this->request($provider, $model), $this->billable(), $this->maxSpend, $this->disk, $this->directory,
        );
    }

    public function request(?string $provider = null, ?string $model = null): VideoRequest
    {
        return new VideoRequest(
            $this->prompt, $provider, $model, $this->seconds, $this->resolution,
            $this->aspectRatio, $this->imageUrl, $this->options,
        );
    }

    private function billable(): ?Model
    {
        return $this->billable ?? $this->context->current();
    }
}
