<?php

namespace Digitlimit\AiPlus\Exceptions;

use RuntimeException;
use Throwable;

final class VideoGenerationException extends RuntimeException
{
    public static function failed(string $provider, string $reason, ?Throwable $previous = null): self
    {
        return new self("Video generation failed on [{$provider}]: {$reason}", 0, $previous);
    }

    public static function timedOut(string $provider, int $attempts): self
    {
        return new self("Video generation on [{$provider}] did not finish after {$attempts} status checks.");
    }
}
