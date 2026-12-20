<?php

namespace Digitlimit\AiPlus\Pricing;

use Digitlimit\AiPlus\Contracts\PriceBook;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Measurement;

/**
 * Turns a measurement into money using the price book.
 */
final readonly class CostCalculator
{
    private const int TOKENS_PER_RATE = 1_000_000;

    public function __construct(private PriceBook $prices) {}

    /**
     * The cost of the measurement, or null when the model has no price.
     */
    public function cost(Measurement $measurement): ?Money
    {
        $price = $this->prices->find($measurement->provider, $measurement->model);

        if ($price === null || $this->missesResolutionRate($measurement, $price)) {
            return null;
        }

        $dollars = $this->tokenCost($measurement, $price)
            + $measurement->images * ($price->perImage ?? 0.0)
            + $measurement->seconds * ($price->perSecondFor($measurement->resolution) ?? 0.0)
            + ($measurement->seconds / 60) * ($price->perMinute ?? 0.0)
            + ($measurement->characters / 1000) * ($price->per1kCharacters ?? 0.0);

        return Money::usd($dollars);
    }

    /**
     * Per-resolution pricing without a rate for this resolution is unknown, not free.
     */
    private function missesResolutionRate(Measurement $measurement, Price $price): bool
    {
        return $measurement->seconds > 0
            && is_array($price->perSecond)
            && $price->perSecondFor($measurement->resolution) === null;
    }

    private function tokenCost(Measurement $measurement, Price $price): float
    {
        $input = $price->input ?? 0.0;

        return (
            $measurement->uncachedInputTokens() * $input
            + $measurement->cacheReadTokens * ($price->cacheRead ?? $input)
            + $measurement->cacheWriteTokens * ($price->cacheWrite ?? $input)
            + $measurement->outputTokens * ($price->output ?? 0.0)
        ) / self::TOKENS_PER_RATE;
    }
}
