<?php

namespace Digitlimit\AiPlus\Video;

use Digitlimit\AiPlus\Support\Money;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Stringable;

final readonly class VideoResponse implements Stringable
{
    public function __construct(
        public GeneratedVideo $video,
        public VideoSubmission $submission,
        public ?Money $cost,
        public ?string $path = null,
        public ?string $disk = null,
    ) {}

    /**
     * A copy of the response that knows where the video was stored.
     */
    public function storedAt(string $path, ?string $disk): self
    {
        return new self($this->video, $this->submission, $this->cost, $path, $disk);
    }

    public function url(): string
    {
        return $this->video->url;
    }

    /**
     * Download the video and store it on a filesystem disk with a generated name.
     *
     * @return string|false The stored path.
     */
    public function store(string $directory = '', ?string $disk = null, array $options = []): string|false
    {
        return $this->storeAs($directory, Str::uuid().'.mp4', $disk, $options);
    }

    /**
     * Download the video and store it on a filesystem disk under the given name.
     *
     * @return string|false The stored path.
     */
    public function storeAs(string $directory, string $name, ?string $disk = null, array $options = []): string|false
    {
        $path = trim($directory.'/'.$name, '/');

        $body = Http::timeout(120)->get($this->video->url)->throw()->body();

        return Storage::disk($disk)->put($path, $body, $options) ? $path : false;
    }

    public function __toString(): string
    {
        return $this->video->url;
    }
}
