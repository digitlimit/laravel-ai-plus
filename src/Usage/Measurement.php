<?php

namespace Digitlimit\AiPlus\Usage;

/**
 * Everything that can be billed for one AI call, independent of provider.
 */
final readonly class Measurement
{
    public function __construct(
        public UsageKind $kind,
        public string $provider,
        public string $model,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public int $cacheReadTokens = 0,
        public int $cacheWriteTokens = 0,
        public int $images = 0,
        public float $seconds = 0.0,
        public int $characters = 0,
        public ?string $resolution = null,
        public ?string $invocationId = null,
    ) {}

    /**
     * Input tokens that were neither read from nor written to a prompt cache.
     */
    public function uncachedInputTokens(): int
    {
        return max(0, $this->inputTokens - $this->cacheReadTokens - $this->cacheWriteTokens);
    }

    /**
     * The main non-token quantity of the call and its unit, for the ledger.
     *
     * @return array{0: float|null, 1: string|null}
     */
    public function quantity(): array
    {
        return match (true) {
            $this->images > 0 => [(float) $this->images, 'image'],
            $this->seconds > 0 => [$this->seconds, 'second'],
            $this->characters > 0 => [(float) $this->characters, 'character'],
            default => [null, null],
        };
    }
}
