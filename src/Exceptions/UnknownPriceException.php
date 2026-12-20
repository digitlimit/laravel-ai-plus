<?php

namespace Digitlimit\AiPlus\Exceptions;

use RuntimeException;

final class UnknownPriceException extends RuntimeException
{
    public static function for(string $provider, string $model, string $reason): self
    {
        return new self("No price is configured for [{$provider}:{$model}], so {$reason}. Add it to ai-plus.pricing.models.");
    }
}
