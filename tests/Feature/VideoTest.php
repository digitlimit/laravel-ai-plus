<?php

use Digitlimit\AiPlus\Events\GeneratingVideo;
use Digitlimit\AiPlus\Events\VideoFailed;
use Digitlimit\AiPlus\Events\VideoGenerated;
use Digitlimit\AiPlus\Exceptions\BudgetExceededException;
use Digitlimit\AiPlus\Exceptions\UnknownPriceException;
use Digitlimit\AiPlus\Exceptions\VideoGenerationException;
use Digitlimit\AiPlus\Facades\AiPlus;
use Digitlimit\AiPlus\Facades\Video;
use Digitlimit\AiPlus\Tests\Fixtures\User;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Digitlimit\AiPlus\Usage\UsageKind;
use Digitlimit\AiPlus\Usage\UsageStatus;
use Digitlimit\AiPlus\Video\VideoRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    AiPlus::price('fake-video-model', ['per_second' => ['720p' => 0.10, '1080p' => 0.25]]);
});

it('estimates the cost before generating anything', function () {
    Video::fake();

    $estimate = Video::of('A market at sunrise')->seconds(10)->resolution('1080p')->estimate();

    expect($estimate->cost->toUsd())->toBe(2.5);
    Video::assertNothingGenerated();
});

it('returns an unknown estimate without seconds', function () {
    Video::fake();

    expect(Video::of('x')->estimate()->isKnown())->toBeFalse();
});

it('generates, records the cost and fires events', function () {
    Event::fake([GeneratingVideo::class, VideoGenerated::class]);
    Video::fake(['https://cdn.test/clip.mp4']);
    $user = User::create(['name' => 'Ada']);

    $video = Video::of('A market at sunrise')->seconds(5)->resolution('720p')->landscape()->for($user)->generate();

    expect($video->url())->toBe('https://cdn.test/clip.mp4')
        ->and($video->cost->toUsd())->toBe(0.5);

    $usage = AiUsage::sole();
    expect($usage->kind)->toBe(UsageKind::Video)
        ->and($usage->status)->toBe(UsageStatus::Settled)
        ->and($usage->unit)->toBe('second')
        ->and(AiPlus::spent($user)->toUsd())->toBe(0.5);

    Video::assertGenerated(fn (VideoRequest $request) => $request->aspectRatio === '16:9' && $request->seconds === 5);
    Event::assertDispatched(GeneratingVideo::class);
    Event::assertDispatched(VideoGenerated::class);
});

it('refuses when the estimate is above max spend', function () {
    Video::fake();

    expect(fn () => Video::of('x')->seconds(10)->resolution('1080p')->maxSpend(1.00)->generate())
        ->toThrow(BudgetExceededException::class, 'above the max spend');

    Video::assertNothingGenerated();
    expect(AiUsage::count())->toBe(0);
});

it('refuses max spend when the price is unknown', function () {
    Video::fake();

    Video::of('x')->seconds(5)->resolution('4k')->maxSpend(1.00)->generate();
})->throws(UnknownPriceException::class);

it('refuses when the billable budget cannot cover the estimate', function () {
    Video::fake();
    $user = User::create(['name' => 'Ada', 'ai_budget' => 1]);

    Video::of('one')->seconds(8)->resolution('720p')->for($user)->generate(); // $0.80

    expect(fn () => Video::of('two')->seconds(5)->resolution('720p')->for($user)->generate()) // $0.50
        ->toThrow(BudgetExceededException::class);

    Video::assertGeneratedCount(1);
});

it('releases the reservation when generation fails', function () {
    Event::fake([VideoFailed::class]);
    Video::fake([new RuntimeException('content policy')]);
    $user = User::create(['name' => 'Ada', 'ai_budget' => 1]);

    expect(fn () => Video::of('x')->seconds(5)->resolution('720p')->for($user)->generate())
        ->toThrow(VideoGenerationException::class, 'content policy');

    expect(AiUsage::sole()->status)->toBe(UsageStatus::Released)
        ->and(AiPlus::spent($user)->toUsd())->toBe(0.0);
    Event::assertDispatched(VideoFailed::class);
});

it('runs on the queue and stores the file', function () {
    Storage::fake('s3');
    Http::fake(['cdn.test/*' => Http::response('video-bytes')]);
    Event::fake([VideoGenerated::class]);
    Video::fake(['https://cdn.test/clip.mp4']);

    Video::of('x')->seconds(5)->resolution('720p')->storeOn('s3', 'clips')->queue();

    Event::assertDispatched(VideoGenerated::class, function (VideoGenerated $event) {
        Storage::disk('s3')->assertExists($event->response->path);

        return str_starts_with($event->response->path, 'clips/') && $event->response->disk === 's3';
    });
});

it('talks to the fal queue api', function () {
    config(['ai-plus.video.providers.fal.key' => 'fal-secret']);
    AiPlus::price('fal:fal-ai/test-model', ['per_second' => 0.1]);

    Http::fake([
        'queue.fal.run/fal-ai/test-model' => Http::response([
            'request_id' => 'req-1',
            'status_url' => 'https://queue.fal.run/fal-ai/test-model/requests/req-1/status',
            'response_url' => 'https://queue.fal.run/fal-ai/test-model/requests/req-1',
        ]),
        'queue.fal.run/fal-ai/test-model/requests/req-1/status' => Http::sequence()
            ->push(['status' => 'IN_QUEUE'])
            ->push(['status' => 'COMPLETED']),
        'queue.fal.run/fal-ai/test-model/requests/req-1' => Http::response([
            'video' => ['url' => 'https://v3.fal.media/clip.mp4', 'content_type' => 'video/mp4'],
        ]),
    ]);

    $video = Video::of('A market')->seconds(5)->resolution('720p')
        ->image('https://example.test/start.png')
        ->withProviderOptions(['camera_fixed' => true])
        ->generate('fal', 'fal-ai/test-model');

    expect($video->url())->toBe('https://v3.fal.media/clip.mp4')
        ->and($video->cost->toUsd())->toBe(0.5);

    Http::assertSent(fn ($request) => $request->url() === 'https://queue.fal.run/fal-ai/test-model'
        && $request->hasHeader('Authorization', 'Key fal-secret')
        && $request['duration'] === '5'
        && $request['image_url'] === 'https://example.test/start.png'
        && $request['camera_fixed'] === true);
});

it('surfaces fal errors', function () {
    Http::fake(['queue.fal.run/*' => Http::response(['detail' => 'Invalid key'], 401)]);

    Video::of('x')->generate('fal');
})->throws(VideoGenerationException::class, 'Invalid key');
