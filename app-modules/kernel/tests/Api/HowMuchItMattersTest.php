<?php

declare(strict_types=1);

use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\TheWordsForSomethingElse;

it('says how much a service matters, as a key', function (): void {
    foreach (HowMuchItMatters::cases() as $matters) {
        expect($matters->saidOnTheScreen())->toBe($matters === HowMuchItMatters::Something ? TheWordsForSomethingElse::SAID : sprintf('health.matters.%s', $matters->value));
    }
});

it('stopping the stack\'s own machinery disturbs the house', function (): void {
    // *Disruptive* is not a property of the verb. Stopping an optional service
    // disturbs nobody; stopping a critical one takes the evening with it.
    expect(HowMuchItMatters::Critical->stoppingItDisturbsTheHouse())->toBeTrue()
        ->and(HowMuchItMatters::Core->stoppingItDisturbsTheHouse())->toBeTrue();
});

it('stopping the rest does not disturb the house', function (): void {
    expect(HowMuchItMatters::Important->stoppingItDisturbsTheHouse())->toBeFalse()
        ->and(HowMuchItMatters::Enhancing->stoppingItDisturbsTheHouse())->toBeFalse()
        ->and(HowMuchItMatters::Optional->stoppingItDisturbsTheHouse())->toBeFalse();
});

it('the order is worst first, which is the order a screen reads', function (): void {
    expect(array_map(static fn(HowMuchItMatters $m): string => $m->value, HowMuchItMatters::cases()))
        ->toBe(['critical', 'core', 'important', 'enhancing', 'optional', 'something']);
});
