<?php

declare(strict_types=1);

use Modules\Design\View\Tone;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Operator\Internal\Presenters\HowAServiceReads;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\TheThingScreenOfTheShed;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatTheDeviceWouldDraw;

// A service in a state this app has no word for is shown as something, with
// no verb and the line saying the app has to be updated to act on it.

/** A line of the catalogue. */
function aLineAboutAStateUnnamed(string $key): string
{
    $said = __($key);

    return is_string($said) ? $said : '';
}

it('offers no verb for a service in a state this app has no word for, says the app has to be updated to act on it, and sends no verb asked anyway', function (): void {
    $supervising = AStackThatSupervises::with(WhatAMachineRuns::oneThing('sonarr', HowAServiceRuns::Something, HowTheStackIsRunning::Something));
    $screen = TheThingScreenOfTheShed::theScreen($supervising);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    foreach (WhatToDoWithIt::cases() as $verb) {
        $screen->wouldYouLike($verb->value);
        $screen->agree();
    }

    expect($screen->thing()->verbs)->toBe([])
        ->and($screen->thing()->service?->notOffered)->toBe(TheWordsForSomethingElse::NOT_OFFERED)
        ->and($drawn->said())->toContain(aLineAboutAStateUnnamed(TheWordsForSomethingElse::NOT_OFFERED), aLineAboutAStateUnnamed(TheWordsForSomethingElse::SAID))
        ->and($drawn->said())->not->toContain(aLineAboutAStateUnnamed('health.nothing_to_do_with_it'))
        ->and(new HowAServiceReads()->toneOf(HowAServiceRuns::Something))->toBe(Tone::Unknown->value)
        ->and($supervising->whatItWasToldToDo())->toBe([])
        ->and($supervising->whatItWasAskedToRehearse())->toBe([]);
});
