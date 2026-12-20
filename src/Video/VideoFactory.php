<?php

namespace Digitlimit\AiPlus\Video;

use Closure;
use Digitlimit\AiPlus\Support\BillableContext;
use Digitlimit\AiPlus\Video\Drivers\FakeDriver;
use Illuminate\Support\Collection;
use LogicException;
use PHPUnit\Framework\Assert as PHPUnit;

/**
 * Entry point behind the Video facade: starts builders and offers test fakes.
 */
final readonly class VideoFactory
{
    public function __construct(
        private VideoManager $manager,
        private VideoGenerator $generator,
        private BillableContext $context,
    ) {}

    public function of(string $prompt): PendingVideoGeneration
    {
        return new PendingVideoGeneration($prompt, $this->generator, $this->context);
    }

    /**
     * Swap every video provider for a fake that spends nothing.
     *
     * @param  array<int, mixed>|Closure  $responses
     */
    public function fake(array|Closure $responses = []): FakeDriver
    {
        return $this->manager->fake($responses);
    }

    /**
     * @param  Closure(VideoRequest): bool  $callback
     */
    public function assertGenerated(Closure $callback): void
    {
        PHPUnit::assertTrue(
            $this->requests()->contains($callback),
            'An expected video generation was not sent.',
        );
    }

    /**
     * @param  Closure(VideoRequest): bool  $callback
     */
    public function assertNotGenerated(Closure $callback): void
    {
        PHPUnit::assertFalse(
            $this->requests()->contains($callback),
            'An unexpected video generation was sent.',
        );
    }

    public function assertNothingGenerated(): void
    {
        PHPUnit::assertEmpty($this->requests(), 'Video generations were sent unexpectedly.');
    }

    public function assertGeneratedCount(int $count): void
    {
        PHPUnit::assertCount($count, $this->requests());
    }

    /**
     * @return Collection<int, VideoRequest>
     */
    private function requests(): Collection
    {
        $fake = $this->manager->fakeDriver()
            ?? throw new LogicException('Video is not faked. Call Video::fake() first.');

        return collect($fake->requests());
    }
}
