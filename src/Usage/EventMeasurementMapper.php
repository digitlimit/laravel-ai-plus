<?php

namespace Digitlimit\AiPlus\Usage;

use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\AudioGenerated;
use Laravel\Ai\Events\EmbeddingsGenerated;
use Laravel\Ai\Events\ImageGenerated;
use Laravel\Ai\Events\TranscriptionGenerated;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\TranscriptionUsage;
use Laravel\Ai\Responses\Data\Usage;

/**
 * Adapts laravel/ai "generated" events into provider-neutral measurements.
 */
final class EventMeasurementMapper
{
    /**
     * The laravel/ai events this mapper understands.
     *
     * AgentStreamed extends AgentPrompted but is dispatched on its own,
     * and Laravel does not match listeners by parent class, so it is listed.
     *
     * @var list<class-string>
     */
    public const array EVENTS = [
        AgentPrompted::class,
        AgentStreamed::class,
        ImageGenerated::class,
        AudioGenerated::class,
        EmbeddingsGenerated::class,
        TranscriptionGenerated::class,
    ];

    public function map(object $event): ?Measurement
    {
        return match (true) {
            $event instanceof AgentPrompted => $this->measure(
                UsageKind::Text,
                $event->prompt->provider->name(),
                $event->prompt->model,
                $event->response->usage,
                $event->invocationId,
            ),
            $event instanceof ImageGenerated => $this->measure(
                UsageKind::Image,
                $event->provider->name(),
                $event->model,
                $event->response->usage,
                $event->invocationId,
                images: $event->response->count(),
            ),
            $event instanceof AudioGenerated => $this->measure(
                UsageKind::Audio,
                $event->provider->name(),
                $event->model,
                $event->response->usage,
                $event->invocationId,
                characters: mb_strlen($event->prompt->text),
            ),
            $event instanceof EmbeddingsGenerated => $this->measure(
                UsageKind::Embeddings,
                $event->provider->name(),
                $event->model,
                $event->response->usage,
                $event->invocationId,
            ),
            $event instanceof TranscriptionGenerated => $this->measure(
                UsageKind::Transcription,
                $event->provider->name(),
                $event->model,
                $event->response->usage,
                $event->invocationId,
                seconds: $event->response->usage instanceof TranscriptionUsage
                    ? (float) ($event->response->usage->audioSeconds ?? 0)
                    : 0.0,
            ),
            default => null,
        };
    }

    private function measure(
        UsageKind $kind,
        string $provider,
        string $model,
        Usage $usage,
        ?string $invocationId,
        int $images = 0,
        float $seconds = 0.0,
        int $characters = 0,
    ): Measurement {
        $textUsage = $usage instanceof TextUsage ? $usage : null;

        return new Measurement(
            kind: $kind,
            provider: $provider,
            model: $model,
            inputTokens: $usage->inputTokens,
            outputTokens: $usage->outputTokens,
            cacheReadTokens: $textUsage?->cacheReadInputTokens ?? 0,
            cacheWriteTokens: $textUsage?->cacheWriteInputTokens ?? 0,
            images: $images,
            seconds: $seconds,
            characters: $characters,
            invocationId: $invocationId,
        );
    }
}
