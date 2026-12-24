<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\SomethingElseRunning;
use Modules\Kernel\Api\WhatTheEngineCallsIt;

it('says whether a container\'s state is a word this app has', function (): void {
    expect(SomethingElseRunning::called(WhatTheEngineCallsIt::called('watchtower'), '', HowAServiceRuns::Something)->isOffered())->toBeFalse()
        ->and(SomethingElseRunning::called(WhatTheEngineCallsIt::called('watchtower'), '', HowAServiceRuns::Running)->isOffered())->toBeTrue();
});
