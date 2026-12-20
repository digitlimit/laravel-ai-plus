<?php

use Digitlimit\AiPlus\Pricing\ConfigPriceBook;
use Digitlimit\AiPlus\Pricing\CostCalculator;
use Digitlimit\AiPlus\Pricing\Price;
use Digitlimit\AiPlus\Usage\Measurement;
use Digitlimit\AiPlus\Usage\UsageKind;

it('finds prices by provider:model, then model, then provider wildcard', function () {
    $book = new ConfigPriceBook([
        'openai:gpt-a' => ['input' => 1],
        'gpt-b' => ['input' => 2],
        'openai:*' => ['input' => 3],
    ]);

    expect($book->find('openai', 'gpt-a')->input)->toBe(1.0)
        ->and($book->find('azure', 'gpt-b')->input)->toBe(2.0)
        ->and($book->find('openai', 'other')->input)->toBe(3.0)
        ->and($book->find('anthropic', 'other'))->toBeNull();
});

it('rejects unknown rate keys', function () {
    Price::fromArray(['per_token' => 1]);
})->throws(InvalidArgumentException::class, 'per_token');

it('prices tokens with separate cache rates', function () {
    $calculator = new CostCalculator(new ConfigPriceBook([
        'openai:gpt' => ['input' => 2.00, 'output' => 8.00, 'cache_read' => 0.50],
    ]));

    $cost = $calculator->cost(new Measurement(
        UsageKind::Text, 'openai', 'gpt',
        inputTokens: 1_000_000, outputTokens: 500_000, cacheReadTokens: 400_000,
    ));

    // 600k uncached * $2 + 400k cached * $0.50 + 500k out * $8
    expect($cost->toUsd())->toBe(1.2 + 0.2 + 4.0);
});

it('prices video per second by resolution', function () {
    $calculator = new CostCalculator(new ConfigPriceBook([
        'fal:seedance' => ['per_second' => ['480p' => 0.02, '720p' => 0.05]],
    ]));

    $measure = fn (?string $resolution) => $calculator->cost(new Measurement(
        UsageKind::Video, 'fal', 'seedance', seconds: 10, resolution: $resolution,
    ));

    expect($measure('720p')->toUsd())->toBe(0.5)
        ->and($measure('480p')->toUsd())->toBe(0.2)
        ->and($measure('1080p'))->toBeNull();
});

it('returns null when the model has no price', function () {
    $calculator = new CostCalculator(new ConfigPriceBook);

    expect($calculator->cost(new Measurement(UsageKind::Image, 'openai', 'x', images: 2)))->toBeNull();
});
