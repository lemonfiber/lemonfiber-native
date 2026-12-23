<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhetherTheyCanAsk;

it('withholds sending a rehearsal whose asking is held to a policy it has no word for', function (): void {
    $granted = WhatWasGranted::granted(TheLibraries::of('Films'), WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::NotTried, 'A limit', 'PG-13');

    expect($granted->holdingTheirAskingTo(HowTheHouseholdAsks::Something)->isOffered())->toBeFalse()
        ->and($granted->isOffered())->toBeTrue();
});
