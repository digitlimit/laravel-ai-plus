<?php

namespace Digitlimit\AiPlus\Video;

/**
 * Provider-neutral description of one video to generate.
 */
final readonly class VideoRequest
{
    /**
     * @param  array<string, mixed>  $options  Raw provider input, merged last so it can override anything.
     */
    public function __construct(
        public string $prompt,
        public ?string $provider = null,
        public ?string $model = null,
        public ?int $seconds = null,
        public ?string $resolution = null,
        public ?string $aspectRatio = null,
        public ?string $imageUrl = null,
        public array $options = [],
    ) {}

    public function forTarget(string $provider, string $model): self
    {
        return new self(
            $this->prompt, $provider, $model, $this->seconds, $this->resolution,
            $this->aspectRatio, $this->imageUrl, $this->options,
        );
    }

    public function isImageToVideo(): bool
    {
        return $this->imageUrl !== null;
    }
}
