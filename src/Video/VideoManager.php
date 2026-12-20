<?php

namespace Digitlimit\AiPlus\Video;

use Closure;
use Digitlimit\AiPlus\Contracts\VideoDriver;
use Digitlimit\AiPlus\Video\Drivers\FakeDriver;
use Digitlimit\AiPlus\Video\Drivers\FalDriver;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\Factory as Http;
use InvalidArgumentException;

/**
 * Builds and caches video drivers by provider name (factory + registry).
 * New drivers plug in with extend() without touching this class.
 */
final class VideoManager
{
    /** @var array<string, VideoDriver> */
    private array $providers = [];

    /** @var array<string, Closure(Container, array, string): VideoDriver> */
    private array $creators = [];

    private ?FakeDriver $fake = null;

    public function __construct(private readonly Container $container) {}

    public function provider(?string $name = null): VideoDriver
    {
        $name ??= $this->defaultProvider();

        if ($this->fake !== null) {
            return $this->fake;
        }

        return $this->providers[$name] ??= $this->resolve($name);
    }

    public function defaultProvider(): string
    {
        return (string) $this->config('video.default', 'fal');
    }

    /**
     * Register a driver creator, e.g. extend('kie', fn ($app, $config, $name) => new KieDriver(...)).
     *
     * @param  Closure(Container, array, string): VideoDriver  $creator
     */
    public function extend(string $driver, Closure $creator): self
    {
        $this->creators[$driver] = $creator;

        return $this;
    }

    /**
     * Route every provider to a fake driver.
     *
     * @param  array<int, mixed>|Closure  $responses
     */
    public function fake(array|Closure $responses = []): FakeDriver
    {
        return $this->fake = new FakeDriver($responses);
    }

    public function fakeDriver(): ?FakeDriver
    {
        return $this->fake;
    }

    public function isFaked(): bool
    {
        return $this->fake !== null;
    }

    private function resolve(string $name): VideoDriver
    {
        $config = $this->config("video.providers.{$name}");

        if (! is_array($config)) {
            throw new InvalidArgumentException("Video provider [{$name}] is not configured.");
        }

        $driver = $config['driver'] ?? $name;

        if (isset($this->creators[$driver])) {
            return ($this->creators[$driver])($this->container, $config, $name);
        }

        return match ($driver) {
            'fal' => new FalDriver($this->container->make(Http::class), $name, $config),
            default => throw new InvalidArgumentException("Video driver [{$driver}] is not supported."),
        };
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return $this->container->make('config')->get("ai-plus.{$key}", $default);
    }
}
