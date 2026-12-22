<?php

declare(strict_types=1);

namespace Modules\Household\Tests\Internal\ViewModels;

use function expect;
use function it;

use Modules\Household\Internal\ViewModels\WhatIsNotWorkingNow;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;

it('says the core\'s sentence and remedy for an act it names, as they were written', function (): void {
    $now = WhatIsNotWorkingNow::of(
        TheActsNotWorking::these(AnActNotWorking::said(AMembersAct::LiveTv, WhatTheHouseholdWasTold::said('household.live.heading', 'Try again later.'))),
        AMembersAct::LiveTv,
    );

    expect($now->isSaid())->toBeTrue()
        ->and($now->said)->toBe('household.live.heading')
        ->and($now->remedy)->toBe('Try again later.');
});

it('says nothing of an act the core does not name', function (): void {
    $now = WhatIsNotWorkingNow::of(
        TheActsNotWorking::these(AnActNotWorking::said(AMembersAct::LiveTv, WhatTheHouseholdWasTold::said('Live TV is off.', ''))),
        AMembersAct::Play,
    );

    expect($now->isSaid())->toBeFalse()
        ->and($now->said)->toBe('')
        ->and($now->remedy)->toBe('');
});
