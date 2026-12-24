<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\RefusalSaysNothing;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;

it('carries the act and the core\'s words as they were written', function (): void {
    $act = AnActNotWorking::said(AMembersAct::SignIn, WhatTheHouseholdWasTold::said('Signing in is off.', 'Try again later.'));

    expect($act->act())->toBe(AMembersAct::SignIn)
        ->and($act->told()->sentence())->toBe('Signing in is off.')
        ->and($act->told()->remedy())->toBe('Try again later.');
});

it('refuses an act the core wrote nothing of', function (): void {
    AnActNotWorking::said(AMembersAct::Play, WhatTheHouseholdWasTold::nothing());
})->throws(RefusalSaysNothing::class);

it('names each act by the word the core names it with', function (): void {
    expect(array_map(static fn(AMembersAct $act): string => $act->value, AMembersAct::cases()))
        ->toBe(['play', 'ask', 'live-tv', 'sign-in', 'something']);
});
