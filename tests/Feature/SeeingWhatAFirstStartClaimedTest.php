<?php

declare(strict_types=1);

use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AStackThatKeepsCurrent;
use Tests\Support\TheThingScreenOfTheShed;
use Tests\Support\TheUpkeepScreenOfTheLoft;
use Tests\Support\WhatAFirstStartClaimed;
use Tests\Support\WhatTheDeviceWouldDraw;

// What a start and an update came to for each service they started for the
// first time, drawn where each act's own outcome is drawn.
//
// Here rather than in the operator module's own tests because a screen
// renders, and rendering needs the application.

/**
 * What starting Sonarr drew, where the start said `$proofs` beside itself.
 *
 * @return list<string>
 */
function whatAFirstStartOfSonarrDrew(WhatTheProofsOwedCameTo $proofs): array
{
    $started = TheThingScreenOfTheShed::aVerbThatRan(WhereAServiceEndedUp::as('Sonarr', HowAServiceRuns::Healthy))
        ->saying(WhatElseAVerbSaid::nothing()->proving($proofs));

    return TheThingScreenOfTheShed::whatStartingSonarrDrew(TheThingScreenOfTheShed::theScreen(TheThingScreenOfTheShed::aStoppedSonarrThatCameTo(HowAgreedWorkIsGoing::done($started))));
}

/**
 * What the update screen drew once the update taken there said `$proofs` beside itself.
 *
 * @return list<string>
 */
function whatAnUpdateThatStartedOneDrew(WhatTheProofsOwedCameTo $proofs): array
{
    $keeping = AStackThatKeepsCurrent::whichTook(
        TheUpkeepScreenOfTheLoft::anEveningWorthSpending(),
        TheUpkeepScreenOfTheLoft::aReportSaying(TheUpkeepScreenOfTheLoft::whatLastNightCameTo()->proving($proofs)),
    );

    return WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate($keeping))->said();
}

/**
 * Every line both acts draw of what the first start came to.
 *
 * @return list<string>
 */
function everyLineAFirstStartDraws(): array
{
    return [
        Catalogue::line('plugins.proved.left_running'),
        Catalogue::line('plugins.proved.not_stopped', ['why' => WhatAFirstStartClaimed::NOT_STOPPED]),
        Catalogue::line('plugins.proved.unchecked'),
        Catalogue::line('plugins.proved.in_front_of', ['service' => 'prowlarr']),
        Catalogue::line('plugins.proved.stopped'),
        Catalogue::line('plugins.proved.unclaimed_running'),
        Catalogue::line('plugins.proved.in_front_of', ['service' => 'sonarr']),
        Catalogue::line('plugins.proved.adapter', ['adapter' => 'arr']),
        'the port is held by another project',
        Catalogue::line('plugins.proved.unclaimed_stopped'),
        Catalogue::line('plugins.proved.in_front_of', ['service' => 'radarr']),
        'no adapter answers for it',
        Catalogue::line('plugins.proved.claimed'),
        Catalogue::line('plugins.proved.claimed_came_to'),
        'gluetun in front of qbittorrent',
        Catalogue::line('stacks.wiring.left', ['left' => WhatAFirstStartClaimed::LEFT]),
    ];
}

it('draws what a start claimed, could not claim, left unchecked and could not stop again, and never a part it could not stop as stopped', function (): void {
    $drawn = whatAFirstStartOfSonarrDrew(WhatAFirstStartClaimed::asHeld());

    expect($drawn)->toContain(...everyLineAFirstStartDraws())
        ->and(array_count_values($drawn)[Catalogue::line('plugins.proved.unclaimed_running')] ?? 0)->toBe(1)
        ->and(array_count_values($drawn)[Catalogue::line('plugins.proved.unclaimed_stopped')] ?? 0)->toBe(1)
        ->and($drawn)->not->toContain(Catalogue::line('plugins.proved.value_kept'))
        ->and($drawn)->not->toContain(Catalogue::line('plugins.proved.heading'));
});

it('draws what an update claimed, could not claim, left unchecked and could not stop again', function (): void {
    $drawn = whatAnUpdateThatStartedOneDrew(WhatAFirstStartClaimed::asHeld());

    expect($drawn)->toContain(...everyLineAFirstStartDraws())
        ->and($drawn)->not->toContain(Catalogue::line('plugins.proved.value_kept'));
});

it('draws nothing of a first start where the act started nothing for the first time', function (): void {
    $nothing = [
        Catalogue::line('plugins.proved.left_running'),
        Catalogue::line('plugins.proved.stopped'),
        Catalogue::line('plugins.proved.claimed'),
        Catalogue::line('plugins.proved.unchecked'),
        Catalogue::line('plugins.proved.unclaimed_stopped'),
        Catalogue::line('plugins.proved.unclaimed_running'),
        Catalogue::line('plugins.proved.heading'),
    ];

    expect(array_values(array_intersect($nothing, whatAFirstStartOfSonarrDrew(WhatTheProofsOwedCameTo::nothing()))))->toBe([])
        ->and(array_values(array_intersect($nothing, whatAnUpdateThatStartedOneDrew(WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::none(), TheServicesLeftRunning::these(), '')))))->toBe([]);
});
