<?php

namespace Digitlimit\AiPlus\Contracts;

use Digitlimit\AiPlus\Pricing\Price;

interface PriceBook
{
    /**
     * Find the price for the given provider and model, or null when unknown.
     */
    public function find(string $provider, string $model): ?Price;

    /**
     * Set or replace the price for a "provider:model", "model" or "provider:*" key.
     *
     * @param  Price|array<string, mixed>  $price
     */
    public function put(string $key, Price|array $price): void;
}
