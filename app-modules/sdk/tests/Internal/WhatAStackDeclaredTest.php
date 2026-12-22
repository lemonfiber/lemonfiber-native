<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function it;

use Lemonfiber\Sdk\Contract\Api;
use Modules\Kernel\Api\Ability;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\Capabilities;
use Modules\Kernel\Api\HowOftenAScreenLooks;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\TakingAnUpdate;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Sdk\Internal\WhatAStackDeclared;

it('reads a stack too old to say as needing a newer lemonfiber for everything but what an update brings and taking it', function (): void {
    $old = WhatAStackDeclared::tooOldToSay(Session::of('a-session-not-a-secret'), Instant::atEpochSeconds(0));

    expect($old->at(Ability::of(Api::UPDATE_ENDPOINT)))->toBe(WhetherItIsOffered::NotKnown)
        ->and($old->at(Ability::of(Api::action(TakingAnUpdate::named()))))->toBe(WhetherItIsOffered::NotKnown)
        ->and($old->at(Ability::of(Api::STATUS_ENDPOINT)))->toBe(WhetherItIsOffered::NeedsANewerLemonfiber);
});

it('reads a stack it could not ask as offering everything, asked again after a break where one too old to say is held while a screen is open', function (): void {
    $asked = Instant::atEpochSeconds(0);
    $afterABreak = Instant::atEpochSeconds(HowOftenAScreenLooks::AfterABreak->seconds());
    $unasked = WhatAStackDeclared::unasked(Session::of('a-session-not-a-secret'), $asked);
    $old = WhatAStackDeclared::tooOldToSay(Session::of('a-session-not-a-secret'), $asked);

    expect($unasked->at(Ability::of(Api::STATUS_ENDPOINT)))->toBe(WhetherItIsOffered::NotKnown)
        ->and($unasked->isOlderThanABreakAt($afterABreak))->toBeTrue()
        ->and($old->isOlderThanABreakAt($afterABreak))->toBeFalse();
});

it('carries the acts a stack that declared says are not working, and none where it declared nothing', function (): void {
    $at = Instant::atEpochSeconds(0);
    $session = Session::of('a-session-not-a-secret');
    $stalled = TheActsNotWorking::these(AnActNotWorking::said(AMembersAct::Ask, WhatTheHouseholdWasTold::said('Asking is off.', '')));
    $declared = WhatAStackDeclared::declared(Capabilities::undeclared(StackId::of(Nonce::of('d4e5f60718293a4b')))->stalling($stalled), $session, $at);

    expect($declared->notWorking()->whatIsSaidOf(AMembersAct::Ask)->sentence())->toBe('Asking is off.')
        ->and(WhatAStackDeclared::tooOldToSay($session, $at)->notWorking())->toHaveCount(0)
        ->and(WhatAStackDeclared::unasked($session, $at)->notWorking())->toHaveCount(0);
});
