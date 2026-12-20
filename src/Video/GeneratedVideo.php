<?php

namespace Digitlimit\AiPlus\Video;

final readonly class GeneratedVideo
{
    /**
     * @param  float|null  $seconds  Duration reported by the provider, when it reports one.
     * @param  array<string, mixed>  $raw  The provider's full result payload.
     */
    public function __construct(
        public string $url,
        public ?string $mimeType = 'video/mp4',
        public ?float $seconds = null,
        public array $raw = [],
    ) {}
}
