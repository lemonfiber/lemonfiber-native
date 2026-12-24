<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\HowAnImageIsVouchedFor;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatAnAutomationRuns;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatAStepCameTo;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhereItsSourceStands;

it('says a word this app has no word for with the one line for it, never as a key of its own', function (string $said): void {
    expect($said)->toBe(TheWordsForSomethingElse::SAID);
})->with([
    'a placeholder\'s form' => [APlaceholderForm::Something->saidOnTheScreen()],
    'what a change puts' => [WhatAChangePuts::Something->saidOnTheScreen()],
    'how an image is vouched for' => [HowAnImageIsVouchedFor::Something->saidOnTheScreen()],
    'what a step came to' => [WhatAStepCameTo::Something->saidOnTheScreen()],
    'what an automation runs' => [WhatAnAutomationRuns::Something->saidOnTheScreen()],
    'what a service would need' => [WhatItWouldNeed::Something->saidOnTheScreen()],
    'what a proof says' => [WhatTheProofSays::Something->saidOnTheScreen()],
    'what a plugin\'s proof says' => [WhatAProofSays::Something->saidOnTheScreen()],
    'where a source stands' => [WhereItsSourceStands::Something->saidOnTheScreen()],
]);
