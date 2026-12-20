<?php

use Digitlimit\AiPlus\Events\UsageRecorded;
use Digitlimit\AiPlus\Facades\AiPlus;
use Digitlimit\AiPlus\Tests\Fixtures\AssistantAgent;
use Digitlimit\AiPlus\Tests\Fixtures\User;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Digitlimit\AiPlus\Usage\UsageKind;
use Digitlimit\AiPlus\Usage\UsageLedger;
use Illuminate\Support\Facades\Event;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\TextResponse;

function fakeReply(int $input, int $output): TextResponse
{
    return new TextResponse('Hello!', new TextUsage($input, $output), new Meta('openai', 'gpt-test'));
}

function priceOpenAi(): void
{
    AiPlus::price('openai:*', ['input' => 2.00, 'output' => 10.00]);
}

it('records the cost of an agent call for the billable', function () {
    priceOpenAi();
    $user = User::create(['name' => 'Ada']);
    AssistantAgent::fake([fakeReply(100_000, 10_000)]);

    AiPlus::for($user, fn () => (new AssistantAgent)->prompt('Hi'));

    $usage = AiUsage::sole();

    expect($usage->kind)->toBe(UsageKind::Text)
        ->and($usage->provider)->toBe('openai')
        ->and($usage->input_tokens)->toBe(100_000)
        ->and($usage->output_tokens)->toBe(10_000)
        ->and($usage->cost()->toUsd())->toBe(0.3)
        ->and($usage->billable->is($user))->toBeTrue()
        ->and(AiPlus::spent($user)->toUsd())->toBe(0.3);
});

it('records calls without a billable and dispatches UsageRecorded', function () {
    priceOpenAi();
    Event::fake([UsageRecorded::class]);
    AssistantAgent::fake([fakeReply(1_000_000, 0)]);

    (new AssistantAgent)->prompt('Hi');

    expect(AiUsage::sole()->billable_id)->toBeNull();
    Event::assertDispatched(UsageRecorded::class, fn ($event) => $event->cost->toUsd() === 2.0);
});

it('records a null cost when the model has no price', function () {
    AssistantAgent::fake([fakeReply(10, 10)]);

    (new AssistantAgent)->prompt('Hi');

    expect(AiUsage::sole()->cost_micros)->toBeNull();
});

it('can be turned off', function () {
    config(['ai-plus.usage.enabled' => false]);
    app()->forgetInstance(UsageLedger::class);
    AssistantAgent::fake([fakeReply(10, 10)]);

    (new AssistantAgent)->prompt('Hi');

    expect(AiUsage::count())->toBe(0);
});

it('restores the previous billable after AiPlus::for', function () {
    $ada = User::create(['name' => 'Ada']);
    $bob = User::create(['name' => 'Bob']);
    AssistantAgent::fake([fakeReply(1, 1), fakeReply(1, 1)]);

    AiPlus::bill($ada);
    AiPlus::for($bob, fn () => (new AssistantAgent)->prompt('Hi'));
    (new AssistantAgent)->prompt('Hi again');

    expect(AiUsage::orderBy('id')->pluck('billable_id')->all())->toBe([$bob->id, $ada->id]);
});
