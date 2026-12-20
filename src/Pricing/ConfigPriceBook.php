<?php

namespace Digitlimit\AiPlus\Pricing;

use Digitlimit\AiPlus\Contracts\PriceBook;

/**
 * Looks up prices from an array (normally config('ai-plus.pricing.models')).
 * Lookup order: "provider:model", then "model", then "provider:*".
 */
final class ConfigPriceBook implements PriceBook
{
    /** @var array<string, Price> */
    private array $prices = [];

    /**
     * @param  array<string, array<string, mixed>|Price>  $prices
     */
    public function __construct(array $prices = [])
    {
        foreach ($prices as $key => $price) {
            $this->put($key, $price);
        }
    }

    public function find(string $provider, string $model): ?Price
    {
        return $this->prices["{$provider}:{$model}"]
            ?? $this->prices[$model]
            ?? $this->prices["{$provider}:*"]
            ?? null;
    }

    public function put(string $key, Price|array $price): void
    {
        $this->prices[$key] = $price instanceof Price ? $price : Price::fromArray($price);
    }
}
