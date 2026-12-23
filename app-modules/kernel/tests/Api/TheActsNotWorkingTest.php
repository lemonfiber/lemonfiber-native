<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function count;
use function expect;
use function it;

use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;

it('says nothing of any act where the core named none', function (): void {
    $none = TheActsNotWorking::none();

    expect(count($none))->toBe(0)
        ->and($none->whatIsSaidOf(AMembersAct::Play)->wasSaid())->toBeFalse()
        ->and($none->whatIsSaidOf(AMembersAct::SignIn)->wasSaid())->toBeFalse();
});

it('answers each act it names with the core\'s words, and any other with nothing', function (): void {
    $acts = TheActsNotWorking::these(
        AnActNotWorking::said(AMembersAct::Play, WhatTheHouseholdWasTold::said('Playing is off.', 'Later.')),
        AnActNotWorking::said(AMembersAct::LiveTv, WhatTheHouseholdWasTold::said('Live TV is off.', '')),
    );

    expect(count($acts))->toBe(2)
        ->and($acts->whatIsSaidOf(AMembersAct::Play)->sentence())->toBe('Playing is off.')
        ->and($acts->whatIsSaidOf(AMembersAct::Play)->remedy())->toBe('Later.')
        ->and($acts->whatIsSaidOf(AMembersAct::LiveTv)->sentence())->toBe('Live TV is off.')
        ->and($acts->whatIsSaidOf(AMembersAct::Ask)->wasSaid())->toBeFalse();
});

it('keeps the last words for an act named twice', function (): void {
    $acts = TheActsNotWorking::these(
        AnActNotWorking::said(AMembersAct::Ask, WhatTheHouseholdWasTold::said('First.', '')),
        AnActNotWorking::said(AMembersAct::Ask, WhatTheHouseholdWasTold::said('Second.', '')),
    );

    expect(count($acts))->toBe(1)
        ->and($acts->whatIsSaidOf(AMembersAct::Ask)->sentence())->toBe('Second.');
});
