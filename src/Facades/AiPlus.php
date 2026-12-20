<?php

namespace Digitlimit\AiPlus\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed for(?\Illuminate\Database\Eloquent\Model $billable, \Closure $callback)
 * @method static void bill(?\Illuminate\Database\Eloquent\Model $billable)
 * @method static void resolveBillableUsing(\Closure $resolver)
 * @method static void price(string $key, \Digitlimit\AiPlus\Pricing\Price|array $price)
 * @method static \Digitlimit\AiPlus\Support\Money spent(\Illuminate\Database\Eloquent\Model $billable)
 * @method static \Digitlimit\AiPlus\Support\Money|null remaining(\Illuminate\Database\Eloquent\Model $billable)
 * @method static \Digitlimit\AiPlus\Support\Money|null limit(\Illuminate\Database\Eloquent\Model $billable)
 * @method static void ensureCanSpend(?\Illuminate\Database\Eloquent\Model $billable, float|int $dollars = 0)
 * @method static \Illuminate\Database\Eloquent\Builder usage()
 *
 * @see \Digitlimit\AiPlus\AiPlus
 */
final class AiPlus extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Digitlimit\AiPlus\AiPlus::class;
    }
}
