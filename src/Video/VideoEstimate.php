<?php

namespace Digitlimit\AiPlus\Video;

use Digitlimit\AiPlus\Support\Money;
use JsonSerializable;

final readonly class VideoEstimate implements JsonSerializable
{
    public function __construct(
        public string $provider,
        public string $model,
        public ?int $seconds,
        public ?string $resolution,
        public ?Money $cost,
    ) {}

    public function isKnown(): bool
    {
        return $this->cost !== null;
    }

    public function jsonSerialize(): array
    {
        return [
            'provider' => $this->provider,
            'model' => $this->model,
            'seconds' => $this->seconds,
            'resolution' => $this->resolution,
            'cost' => $this->cost?->toUsd(),
        ];
    }
}
