<?php

namespace Digitlimit\AiPlus\Tests\Fixtures;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Promptable;

class AssistantAgent implements Agent, HasMiddleware
{
    use Promptable;

    public function __construct(private array $middleware = []) {}

    public function instructions(): string
    {
        return 'Be brief.';
    }

    public function middleware(): array
    {
        return $this->middleware;
    }
}
