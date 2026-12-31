<?php

declare(strict_types=1);

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\AVolume;
use Modules\Kernel\Api\Daemon;
use Modules\Kernel\Api\Daemons;
use Modules\Kernel\Api\Disturbances;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowFreshAReadingIs;
use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\HowMuchRoomAVolumeHas;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheVolumes;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatAVolumeHolds;
use Modules\Kernel\Api\WhatElseIsRunning;
use Modules\Kernel\Api\WhatIsRunning;
use Modules\Kernel\Api\WhatItTakesAway;
use Modules\Kernel\Api\WhatLeansOnIt;
use Modules\Kernel\Api\WhereTheRoomStands;
use Tests\Support\AnObstacleOfEachKind;
use Tests\Support\TheWordCarriedOut;

/** What a stack reports its verbs cost, as this suite's stacks report them. */
function whatTheRunningVerbsCostHere(): Disturbances
{
    return Disturbances::of(
        starting: WhatItTakesAway::atMost(180),
        stopping: WhatItTakesAway::atMost(10),
        restarting: WhatItTakesAway::atMost(180),
    );
}

/** Whichever arm an answer takes, as a word. */
function whatCameBackAboutWhatRuns(WhatIsRunning $answer): string
{
    return $answer->either(
        these: static fn(Daemons $daemons): TheWordCarriedOut
            => new TheWordCarriedOut(sprintf('%d running', $daemons->count())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** One service, for a listing to hold. */
function aServiceThatIsRunning(): Daemon
{
    return Daemon::called(
        'Sonarr',
        ServiceId::called('sonarr'),
        HowAServiceRuns::Running,
        HowMuchItMatters::Important,
        WhatLeansOnIt::nothing(),
    );
}

it('a listing takes the arm that renders rows', function (): void {
    $daemons = Daemons::of(
        HowTheStackIsRunning::Active,
        whatTheRunningVerbsCostHere(),
        aServiceThatIsRunning(),
    );

    expect(whatCameBackAboutWhatRuns(WhatIsRunning::these($daemons, WhatElseIsRunning::nothing(), TheServicesWaiting::none())))->toBe('1 running');
});

it('a stack running nothing is an answer and not a gap', function (): void {
    // `Inactive` is a state an operator acts on — everything is off, and the
    // thing to do is start something. It must not fold together with *this
    // phone cannot reach the machine*, which looks identical on a screen and
    // means the opposite.
    expect(whatCameBackAboutWhatRuns(WhatIsRunning::these(Daemons::none(whatTheRunningVerbsCostHere()), WhatElseIsRunning::nothing(), TheServicesWaiting::none())))->toBe('0 running');
});

it('an obstacle takes the other arm, carrying which one it was', function (): void {
    foreach (AnObstacleOfEachKind::all() as $why) {
        expect(whatCameBackAboutWhatRuns(WhatIsRunning::met($why)))->toBe($why->kind()->value);
    }
});

it('carries what the stack holds back beside what it runs, and nothing held back where it met an obstacle', function (): void {
    $waiting = TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('gluetun'), WhatAServiceWaitsFor::aSecret('vpn.key')));

    expect(WhatIsRunning::these(Daemons::none(whatTheRunningVerbsCostHere()), WhatElseIsRunning::nothing(), $waiting)->waiting())->toBe($waiting)
        ->and(iterator_to_array(WhatIsRunning::met(AnObstacleOfEachKind::all()[0])->waiting(), preserve_keys: false))->toBe([]);
});

it('carries the marks the stack keeps on its services, none until it is given them, and none where it met an obstacle', function (): void {
    $marked = TheMarksOnServices::these(AServiceMark::stoppedAgain(ServiceId::called('sonarr')));
    $answer = WhatIsRunning::these(Daemons::none(whatTheRunningVerbsCostHere()), WhatElseIsRunning::nothing(), TheServicesWaiting::none());

    expect($answer->marked())->toHaveCount(0)
        ->and($answer->marking($marked)->marked())->toBe($marked)
        ->and(whatCameBackAboutWhatRuns($answer->marking($marked)))->toBe('0 running')
        ->and(WhatIsRunning::met(AnObstacleOfEachKind::all()[0])->marked())->toHaveCount(0);
});

it('carries each disk the stack says is low, none until it is given them, and none where it met an obstacle', function (): void {
    $low = TheVolumes::of(AVolume::measured(WhatAVolumeHolds::Data, '/srv', HowMuchRoomAVolumeHas::counted(AnAmountOfRoom::unread(), AnAmountOfRoom::unread(), 0, AnAmountOfRoom::unread()), WhereTheRoomStands::Critical, HowFreshAReadingIs::live()));
    $marked = TheMarksOnServices::these(AServiceMark::stoppedAgain(ServiceId::called('sonarr')));
    $answer = WhatIsRunning::these(Daemons::none(whatTheRunningVerbsCostHere()), WhatElseIsRunning::nothing(), TheServicesWaiting::none());

    expect($answer->low())->toHaveCount(0)
        ->and($answer->runningLowOn($low)->marking($marked)->low())->toBe($low)
        ->and($answer->marking($marked)->runningLowOn($low)->marked())->toBe($marked)
        ->and(WhatIsRunning::met(AnObstacleOfEachKind::all()[0])->low())->toHaveCount(0);
});
