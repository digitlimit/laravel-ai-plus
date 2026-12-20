<?php

namespace Digitlimit\AiPlus\Video;

/**
 * A video request the provider accepted and is working on.
 */
final readonly class VideoSubmission
{
    /**
     * @param  array<string, mixed>  $handles  Driver data needed to poll and fetch the result (e.g. URLs).
     */
    public function __construct(
        public VideoRequest $request,
        public string $id,
        public array $handles = [],
        public ?int $reservationId = null,
    ) {}

    public function provider(): string
    {
        return (string) $this->request->provider;
    }

    public function model(): string
    {
        return (string) $this->request->model;
    }

    public function withReservation(?int $reservationId): self
    {
        return new self($this->request, $this->id, $this->handles, $reservationId);
    }
}
