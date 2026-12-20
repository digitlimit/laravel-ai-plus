<?php

namespace Digitlimit\AiPlus\Pricing;

use InvalidArgumentException;

/**
 * The USD rates of one model. Every rate is optional; a call is charged
 * only for the rates that apply to what it used.
 */
final readonly class Price
{
    private const array KEYS = [
        'input', 'output', 'cache_read', 'cache_write',
        'per_image', 'per_second', 'per_minute', 'per_1k_characters',
    ];

    /**
     * @param  float|array<string, float>|null  $perSecond  A flat rate, or a rate per resolution.
     */
    public function __construct(
        public ?float $input = null,
        public ?float $output = null,
        public ?float $cacheRead = null,
        public ?float $cacheWrite = null,
        public ?float $perImage = null,
        public float|array|null $perSecond = null,
        public ?float $perMinute = null,
        public ?float $per1kCharacters = null,
    ) {}

    /**
     * @param  array<string, mixed>  $rates
     *
     * @throws InvalidArgumentException for an unknown rate key.
     */
    public static function fromArray(array $rates): self
    {
        if ($unknown = array_diff(array_keys($rates), self::KEYS)) {
            throw new InvalidArgumentException('Unknown price rate(s): '.implode(', ', $unknown).'.');
        }

        $float = static fn (string $key): ?float => isset($rates[$key]) ? (float) $rates[$key] : null;

        return new self(
            input: $float('input'),
            output: $float('output'),
            cacheRead: $float('cache_read'),
            cacheWrite: $float('cache_write'),
            perImage: $float('per_image'),
            perSecond: is_array($rates['per_second'] ?? null)
                ? array_map('floatval', $rates['per_second'])
                : $float('per_second'),
            perMinute: $float('per_minute'),
            per1kCharacters: $float('per_1k_characters'),
        );
    }

    /**
     * The per-second rate for the given resolution, or null when not priced.
     */
    public function perSecondFor(?string $resolution): ?float
    {
        if (! is_array($this->perSecond)) {
            return $this->perSecond;
        }

        return $resolution !== null ? ($this->perSecond[$resolution] ?? null) : null;
    }
}
