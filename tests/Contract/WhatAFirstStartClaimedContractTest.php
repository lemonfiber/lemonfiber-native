<?php

declare(strict_types=1);

use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowAServiceTookIt;
use Modules\Kernel\Api\HowItEnded;
use Modules\Kernel\Api\HowServicesTookIt;
use Modules\Kernel\Api\HowTheCommandEnded;
use Modules\Kernel\Api\HowTheNotesStand;
use Modules\Kernel\Api\HowToUndoIt;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KeepingCurrent;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Releases;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Supervising;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\Upkeep;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\Supervisors;
use Modules\Sdk\Api\Upkeepers;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatKeepsCurrent;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheStackSupervised;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatAFirstStartClaimed;
use Tests\Support\WhatTheContractAccepts;

// What a start and an update came to for each service they started for the
// first time, run against the adapters and against the fakes.
//
// Both acts carry the same seven fields beside their own report: the part in
// front of each service claimed, not claimed or left unchecked, the proofs
// asked, the services stopped again and those that could not be.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/**
 * A start that brought one service up for the first time, as the stack reports it, changed where a case says.
 *
 * @param  array<string, mixed> $changed
 * @return array<string, mixed>
 */
function whatAStackReportsOfAFirstStart(array $changed = []): array
{
    return ['api_version' => 1, 'kind' => 'lifecycle', 'data' => [
        'action' => 'up',
        'command' => ['docker', 'compose', 'up', '-d'],
        'plan' => [
            'forms' => [],
            'profiles' => [],
            'services' => ['sonarr'],
            'dropped' => [],
            'filtered' => [],
            'footprint' => ['estimated_mib' => 300, 'unestimated' => []],
        ],
        'rehearsed' => false,
        'restarts' => [],
        'services' => [],
        'stack_edits' => [],
        'status' => 0,
        ...WhatAFirstStartClaimed::onTheWire(),
        ...$changed,
    ]];
}

/**
 * An update that started one service for the first time, as the stack reports it.
 *
 * @return array<string, mixed>
 */
function whatAStackReportsOfAnUpdateThatStartedOne(): array
{
    return ['api_version' => 1, 'kind' => 'update', 'data' => [
        'state' => 'current',
        'confirmed' => true,
        'rehearsed' => false,
        'backs_up' => false,
        'in_flight' => [],
        'offer' => AStackThatKeepsCurrent::THE_OFFER,
        'stack_edits' => [],
        'applied' => [['service' => 'jellyfin', 'ending' => 'updated', 'from' => '4.0.14', 'to' => '4.0.15', 'reversal' => 'rollback']],
        'changes' => [],
        'changelog' => ['state' => 'current', 'requirements' => [], 'releases' => []],
        ...WhatAFirstStartClaimed::onTheWire(),
    ]];
}

/** The update that payload reports, as the kernel holds it. */
function theSameUpdateThatStartedOne(): Upkeep
{
    return Upkeep::reported(
        AgainstThePins::Current,
        Releases::these(),
        Services::none(),
        Services::none(),
        HowServicesTookIt::these(HowAServiceTookIt::of(ServiceId::called('jellyfin'), HowItEnded::Updated, HowToUndoIt::Rollback))->proving(WhatAFirstStartClaimed::asHeld()),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    );
}

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', whatAStackReportsOfAFirstStart()))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('UpdateEnvelope', whatAStackReportsOfAnUpdateThatStartedOne()))->toBe([]);
});

it('reads what a start came to for each service it started for the first time', function (): void {
    $reported = WhatTheVerbCameTo::reported(
        WhetherItWasRehearsed::CarriedOut,
        WhereTheServicesEndedUp::of(WhereAServiceEndedUp::as('Sonarr', HowAServiceRuns::Running)),
        TheServicesLeftOut::of(),
        ThePortsHeld::of(),
        TheStackEdits::none(),
        TheCommandLine::of('docker', 'compose', 'up', '-d'),
        HowTheCommandEnded::succeeded(),
    )->saying(WhatElseAVerbSaid::nothing()->proving(WhatAFirstStartClaimed::asHeld()));
    $ways = [
        'the fake' => static fn(): Supervising => AStackThatSupervises::with(TheStackSupervised::theSameRunning())->whichCameTo(HowAgreedWorkIsGoing::done($reported)),
        'the adapter' => static function (): Supervising {
            MockClient::destroyGlobal();
            MockClient::global([MockResponse::make((string) json_encode(whatAStackReportsOfAFirstStart()))]);

            return new Supervisors(new PinnedClients(), SequencedEntropy::counting());
        },
    ];

    foreach ($ways as $which => $build) {
        $said = $build()->whatBecameOf(TheStackSupervised::aStack(), TheStackSupervised::theSession(), Job::named(AStackThatSupervises::THE_JOB))->either(
            stillRunning: static fn(): TheWordCarriedOut => new TheWordCarriedOut('still running'),
            done: static fn(WhatTheVerbCameTo $report): TheWordCarriedOut => new TheWordCarriedOut(WhatAFirstStartClaimed::said($report->besides()->proofs())),
            ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
            met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
            moved: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut($why->summary()),
        )->said;

        expect($said)->toBe(WhatAFirstStartClaimed::readAs(), $which);
    }
});

it('reads what an update came to for each service it started for the first time', function (): void {
    $ways = [
        'the fake' => static fn(): KeepingCurrent => AStackThatKeepsCurrent::whichTook(theSameUpdateThatStartedOne(), HowAgreedWorkIsGoing::done(theSameUpdateThatStartedOne())),
        'the adapter' => static function (): KeepingCurrent {
            MockClient::destroyGlobal();
            MockClient::global([MockResponse::make((string) json_encode(whatAStackReportsOfAnUpdateThatStartedOne()))]);

            return new Upkeepers(new PinnedClients(), SequencedEntropy::counting());
        },
    ];

    foreach ($ways as $which => $build) {
        $said = $build()->whatBecameOf(TheStackSupervised::aStack(), TheStackSupervised::theSession(), Job::named(AStackThatKeepsCurrent::THE_JOB))->either(
            stillRunning: static fn(): TheWordCarriedOut => new TheWordCarriedOut('still running'),
            done: static fn(Upkeep $report): TheWordCarriedOut => new TheWordCarriedOut(WhatAFirstStartClaimed::said($report->howItWent()->proofs())),
            ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
            met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
            moved: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut($why->summary()),
        )->said;

        expect($said)->toBe(WhatAFirstStartClaimed::readAs(), $which);
    }
});

it('reads a claim this app has no word for as no word, through the adapter', function (): void {
    $report = whatAStackReportsOfAFirstStart(['claimed' => [['connection' => 'traefik in front of jellyfin', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'claimed-by-a-later-stack']]]]);
    MockClient::destroyGlobal();
    MockClient::global([MockResponse::make((string) json_encode($report))]);

    $state = new Supervisors(new PinnedClients(), SequencedEntropy::counting())
        ->whatBecameOf(TheStackSupervised::aStack(), TheStackSupervised::theSession(), Job::named(AStackThatSupervises::THE_JOB))
        ->either(
            stillRunning: static fn(): TheWordCarriedOut => new TheWordCarriedOut('still running'),
            done: static function (WhatTheVerbCameTo $report): TheWordCarriedOut {
                $states = [];

                foreach ($report->besides()->proofs()->claims()->claimed() as $connection) {
                    $states[] = $connection->ended()->state()->value;
                }

                return new TheWordCarriedOut(implode(',', $states));
            },
            ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
            met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
            moved: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut($why->summary()),
        )->said;

    expect($state)->toBe(WhereAConnectionStands::Something->value);
});
