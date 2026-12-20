<?php

namespace Digitlimit\AiPlus\Facades;

use Digitlimit\AiPlus\Video\VideoFactory;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Digitlimit\AiPlus\Video\PendingVideoGeneration of(string $prompt)
 * @method static \Digitlimit\AiPlus\Video\Drivers\FakeDriver fake(array|\Closure $responses = [])
 * @method static void assertGenerated(\Closure $callback)
 * @method static void assertNotGenerated(\Closure $callback)
 * @method static void assertNothingGenerated()
 * @method static void assertGeneratedCount(int $count)
 *
 * @see VideoFactory
 */
final class Video extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return VideoFactory::class;
    }
}
