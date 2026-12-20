<?php

use Digitlimit\AiPlus\Support\Money;

it('keeps exact micro-dollar sums', function () {
    $total = Money::zero();

    foreach (range(1, 1000) as $ignored) {
        $total = $total->plus(Money::usd(0.000001));
    }

    expect($total->micros)->toBe(1000)
        ->and($total->toUsd())->toBe(0.001);
});

it('compares and formats', function () {
    expect(Money::usd(1.5)->greaterThan(Money::usd(1)))->toBeTrue()
        ->and(Money::usd(1)->minus(Money::usd(0.25))->format(2))->toBe('$0.75')
        ->and(Money::zero()->isZero())->toBeTrue();
});
