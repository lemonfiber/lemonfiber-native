<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\TheWordsForSomethingElse;

it('says which costs have to be agreed to before they happen', function (): void {
    // Both arms, because the screen branches on this and each answer puts a
    // different thing in front of somebody: one a warning above the control,
    // the other nothing at all. A test naming only the costly arm leaves the
    // cheap one free to become costly without anything saying so — and the
    // failure that produces is a warning on every change, which reads as
    // caution rather than as a defect.
    expect(Cost::Consequential->mustBeAgreedFirst())->toBeTrue()
        ->and(Cost::Cheap->mustBeAgreedFirst())->toBeFalse()
        ->and(Cost::Something->mustBeAgreedFirst())->toBeTrue();
});

it('is the two words the wire has, and Something for a word this app has no word for', function (): void {
    expect(array_map(static fn(Cost $cost): string => $cost->value, Cost::cases()))
        ->toBe(['cheap', 'consequential', TheWordsForSomethingElse::WORD]);
});

it('says each cost with its own line, and one this app has no word for as such', function (): void {
    expect(array_map(static fn(Cost $cost): string => $cost->saidOnTheScreen(), Cost::cases()))
        ->toBe(['config.cost.cheap', 'config.cost.consequential', TheWordsForSomethingElse::SAID]);
});
