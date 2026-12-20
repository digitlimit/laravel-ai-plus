<?php

namespace Digitlimit\AiPlus\Support;

use JsonSerializable;
use Stringable;

/**
 * An immutable USD amount stored as integer micro-dollars (1 USD = 1,000,000)
 * so that sums of many tiny per-token costs never drift.
 */
final readonly class Money implements JsonSerializable, Stringable
{
    public const int MICROS_PER_DOLLAR = 1_000_000;

    private function __construct(public int $micros) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function micros(int $micros): self
    {
        return new self($micros);
    }

    public static function usd(float|int|string $dollars): self
    {
        return new self((int) round(((float) $dollars) * self::MICROS_PER_DOLLAR));
    }

    public function plus(self $other): self
    {
        return new self($this->micros + $other->micros);
    }

    public function minus(self $other): self
    {
        return new self($this->micros - $other->micros);
    }

    public function greaterThan(self $other): bool
    {
        return $this->micros > $other->micros;
    }

    public function isZero(): bool
    {
        return $this->micros === 0;
    }

    public function toUsd(): float
    {
        return $this->micros / self::MICROS_PER_DOLLAR;
    }

    public function format(int $decimals = 4): string
    {
        return '$'.number_format($this->toUsd(), $decimals);
    }

    public function jsonSerialize(): float
    {
        return $this->toUsd();
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
