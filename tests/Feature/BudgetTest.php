<?php

use Digitlimit\AiPlus\Budget\BudgetGuard;
use Digitlimit\AiPlus\Contracts\BudgetLimitResolver;
use Digitlimit\AiPlus\Events\BudgetExceeded;
use Digitlimit\AiPlus\Exceptions\BudgetExceededException;
use Digitlimit\AiPlus\Facades\AiPlus;
use Digitlimit\AiPlus\Middleware\EnforceBudget;
use Digitlimit\AiPlus\Tests\Fixtures\AssistantAgent;
use Digitlimit\AiPlus\Tests\Fixtures\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\TextResponse;

beforeEach(function () {
    AiPlus::price('openai:*', ['input' => 1.00, 'output' => 1.00]);
});

function budgetedAgent(): AssistantAgent
{
    return new AssistantAgent([app(EnforceBudget::class)]);
}

function reply(int $tokens): TextResponse
{
    return new TextResponse('ok', new TextUsage($tokens, 0), new Meta('openai', 'gpt-test'));
}

it('uses the billable model limit', function () {
    $user = User::create(['name' => 'Ada', 'ai_budget' => 5]);

    expect(AiPlus::limit($user)->toUsd())->toBe(5.0)
        ->and(AiPlus::remaining($user)->toUsd())->toBe(5.0);
});

it('falls back to the configured default limit', function () {
    config(['ai-plus.budget.default_limit' => 2]);
    app()->forgetInstance(BudgetLimitResolver::class);
    app()->forgetInstance(BudgetGuard::class);
    app()->forgetInstance(Digitlimit\AiPlus\AiPlus::class);
    AiPlus::clearResolvedInstances();

    $plain = new class extends Model
    {
        protected $table = 'users';
    };

    expect(AiPlus::limit($plain)->toUsd())->toBe(2.0);
});

it('lets agent calls run while budget is left and blocks them after', function () {
    Event::fake([BudgetExceeded::class]);
    $user = User::create(['name' => 'Ada', 'ai_budget' => 1]);
    AssistantAgent::fake([reply(1_000_000), reply(1)]);

    AiPlus::for($user, fn () => budgetedAgent()->prompt('first'));

    expect(AiPlus::remaining($user)->toUsd())->toBe(0.0);

    expect(fn () => AiPlus::for($user, fn () => budgetedAgent()->prompt('second')))
        ->toThrow(BudgetExceededException::class);

    Event::assertDispatched(BudgetExceeded::class);
});

it('allows unlimited billables', function () {
    $user = User::create(['name' => 'Ada']);
    AssistantAgent::fake([reply(5_000_000)]);

    AiPlus::for($user, fn () => budgetedAgent()->prompt('hi'));

    expect(AiPlus::remaining($user))->toBeNull()
        ->and(AiPlus::spent($user)->toUsd())->toBe(5.0);
});

it('checks an amount before spending', function () {
    $user = User::create(['name' => 'Ada', 'ai_budget' => 1]);

    AiPlus::ensureCanSpend($user, 0.99);

    expect(fn () => AiPlus::ensureCanSpend($user, 1.01))->toThrow(BudgetExceededException::class);
});
