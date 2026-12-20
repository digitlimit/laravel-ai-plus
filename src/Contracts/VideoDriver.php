<?php

namespace Digitlimit\AiPlus\Contracts;

use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Video\GeneratedVideo;
use Digitlimit\AiPlus\Video\VideoRequest;
use Digitlimit\AiPlus\Video\VideoStatus;
use Digitlimit\AiPlus\Video\VideoSubmission;

/**
 * A video provider. Video models are slow, so every driver follows the
 * same three steps: submit, poll the status, fetch the result.
 */
interface VideoDriver
{
    public function defaultModel(): string;

    /**
     * Send the request to the provider. The request's provider and model are already set.
     *
     * @throws VideoGenerationException
     */
    public function submit(VideoRequest $request): VideoSubmission;

    /**
     * @throws VideoGenerationException
     */
    public function status(VideoSubmission $submission): VideoStatus;

    /**
     * Fetch the finished video.
     *
     * @throws VideoGenerationException when the generation failed.
     */
    public function result(VideoSubmission $submission): GeneratedVideo;
}
