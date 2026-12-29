<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Generated\RefusalCode;
use Modules\Kernel\Api\AgreedTo;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APortHeld;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\AServiceLeftOut;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowTheCommandEnded;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Supervising;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\Supervisors;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheStackSupervised;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatAMovedOfferSays;
use Tests\Support\WhatTheContractAccepts;

// The Supervising contract for following a verb to what it came to, run against the adapter and against the fake.
//
// Apart from SupervisingContractTest for that file's length.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/**
 * The payload a stack reports a restart with, changed where a case says.
 *
 * A restart that brought one service back and left one failed, with a service
 * the configuration left out and a port something else already holds: every
 * part the screen draws, each carrying something.
 *
 * @param  array<mixed>         $changed
 * @return array<string, mixed>
 */
function whatAStackReportsOfARestart(array $changed = []): array
{
    return ['api_version' => 1, 'kind' => 'lifecycle', 'data' => [
        'action' => 'restart',
        'command' => ['docker', 'compose', '--profile', 'media', 'restart'],
        'condition' => 'partial',
        'plan' => [
            'forms' => ['library'],
            'profiles' => ['media', 'tv'],
            'services' => ['jellyfin', 'sonarr'],
            'dropped' => [['profile' => 'torrent', 'needs' => 'torrent']],
            'filtered' => [['id' => 'qbittorrent', 'name' => 'qBittorrent', 'profile' => 'torrent', 'needs' => 'torrent', 'forms' => ['library']]],
            'footprint' => ['estimated_mib' => 900, 'unestimated' => []],
        ],
        'port_conflicts' => [['port' => 8096, 'wanted_by' => 'jellyfin', 'held_by' => 'media-server']],
        'rehearsed' => false,
        'restarts' => [],
        'services' => [
            [
                'id' => 'jellyfin',
                'name' => 'Jellyfin',
                'describes' => 'The library everybody watches from',
                'profile' => 'media',
                'forms' => ['library'],
                'state' => 'healthy',
                'criticality' => 'core',
                'depends_on' => [],
            ],
            [
                'id' => 'sonarr',
                'name' => 'Sonarr',
                'describes' => 'Fetches the series somebody is following',
                'profile' => 'tv',
                'forms' => ['library'],
                'state' => 'failed',
                'criticality' => 'important',
                'depends_on' => ['jellyfin'],
                'exit' => 137,
            ],
        ],
        'stack_edits' => [],
        'status' => 0,
        ...$changed,
    ]];
}

/** The report that payload stands for, as the fake is handed it. */
function theSameRestartReported(): WhatTheVerbCameTo
{
    return WhatTheVerbCameTo::reported(
        WhetherItWasRehearsed::CarriedOut,
        WhereTheServicesEndedUp::of(
            WhereAServiceEndedUp::as('Jellyfin', HowAServiceRuns::Healthy),
            WhereAServiceEndedUp::as('Sonarr', HowAServiceRuns::Failed),
        ),
        TheServicesLeftOut::of(AServiceLeftOut::needing(ServiceId::called('qbittorrent'), 'qBittorrent', WhatItWouldNeed::Torrent, Forms::these(Form::called('library')))),
        ThePortsHeld::of(APortHeld::of(8096, 'jellyfin', 'media-server')),
        TheStackEdits::none(),
        TheCommandLine::of('docker', 'compose', '--profile', 'media', 'restart'),
        HowTheCommandEnded::succeeded(),
    )->amountingTo(HowTheStackIsRunning::Partial);
}

/**
 * Both ways of following a verb, each set up to say the same.
 *
 * @param HowAgreedWorkIsGoing<WhatTheVerbCameTo> $became
 *
 * @return array<string, Closure(): Supervising>
 */
function everyWayOfFollowingAVerb(MockResponse $answered, HowAgreedWorkIsGoing $became): array
{
    return [
        'the fake' => static fn(): Supervising => AStackThatSupervises::with(TheStackSupervised::theSameRunning())->whichCameTo($became),
        'the adapter' => static function () use ($answered): Supervising {
            MockClient::destroyGlobal();
            MockClient::global([$answered]);

            return new Supervisors(new PinnedClients(), SequencedEntropy::counting());
        },
    ];
}

/** Every part of a finished verb's report, folded to one line. */
function everyPartOfWhatTheVerbCameTo(WhatTheVerbCameTo $report): string
{
    $notBack = [];
    $leftOut = [];
    $ports = [];

    foreach ($report->whatDidNotComeBack() as $service) {
        $notBack[] = sprintf('%s:%s', $service->name(), $service->runs()->value);
    }

    foreach ($report->leftOut() as $service) {
        $leftOut[] = sprintf('%s:%s', $service->name(), $service->needs()->value);
    }

    foreach ($report->portsHeld() as $held) {
        $ports[] = sprintf('%d:%s:%s', $held->port(), $held->wantedBy(), $held->heldBy());
    }

    return sprintf(
        '%s|%s|not back %s|left out %s|ports %s|%s',
        $report->was()->value,
        $report->amountsTo(
            said: static fn(HowTheStackIsRunning $condition): TheWordCarriedOut => new TheWordCarriedOut($condition->value),
            unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unsaid'),
        )->said,
        implode(',', $notBack),
        implode(',', $leftOut),
        implode(',', $ports),
        $report->whetherItRan(
            ran: static fn(TheCommandLine $command): TheWordCarriedOut => new TheWordCarriedOut(sprintf('ran: %s', $command->asTyped())),
            declined: static fn(string $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('declined: %s', $why)),
        )->said,
    );
}

/** What asking after a verb came to, as one line. */
function whatBecameOfTheVerb(Supervising $supervising): string
{
    return $supervising->whatBecameOf(TheStackSupervised::aStack(), TheStackSupervised::theSession(), Job::named(AStackThatSupervises::THE_JOB))->either(
        stillRunning: static fn(): TheWordCarriedOut => new TheWordCarriedOut('still running'),
        done: static fn(WhatTheVerbCameTo $report): TheWordCarriedOut => new TheWordCarriedOut(everyPartOfWhatTheVerbCameTo($report)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
        moved: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('moved: %s', $why->summary())),
    )->said;
}

/** What a stack answers where the verb is still being carried out. */
function aVerbStillRunning(): MockResponse
{
    return MockResponse::make((string) json_encode(TheStackSupervised::whatATakenVerbSends()), 202);
}

it('reads every part of what a finished verb came to', function (): void {
    $finished = MockResponse::make((string) json_encode(whatAStackReportsOfARestart()));

    foreach (everyWayOfFollowingAVerb($finished, HowAgreedWorkIsGoing::done(theSameRestartReported())) as $which => $build) {
        expect(whatBecameOfTheVerb($build()))
            ->toBe('carried_out|partial|not back Sonarr:failed|left out qBittorrent:torrent|ports 8096:jellyfin:media-server|ran: docker compose --profile media restart', $which);
    }
});

it('reads a restart refused because what it would restart moved as that, in the stack\'s own words', function (): void {
    $moved = HowAgreedWorkIsGoing::moved(ARefusalInItsWords::said(WhatAMovedOfferSays::SUMMARY, WhatAMovedOfferSays::MEANING, WhatTheRefusalNamed::nothing()));

    foreach (everyWayOfFollowingAVerb(WhatAMovedOfferSays::endedOn(RefusalCode::RestartMoved), $moved) as $which => $build) {
        expect(whatBecameOfTheVerb($build()))->toBe(sprintf('moved: %s', WhatAMovedOfferSays::SUMMARY), $which);
    }
});

it('reads any other refusal that ends a verb as the stack refusing it, not as a moved offer', function (): void {
    MockClient::destroyGlobal();
    MockClient::global([WhatAMovedOfferSays::endedOn(RefusalCode::UpdateMoved)]);

    expect(whatBecameOfTheVerb(new Supervisors(new PinnedClients(), SequencedEntropy::counting())))
        ->toBe(KindOfObstacle::StackRefused->value);
});

it('comes away from a rehearsal with the name the stack gave what it would restart', function (): void {
    $rehearsed = MockResponse::make((string) json_encode(whatAStackReportsOfARestart(['rehearsed' => true, 'offer' => TheStackSupervised::THE_RESTART_OFFERED])));
    $reported = WhatTheVerbCameTo::reported(
        WhetherItWasRehearsed::Rehearsed,
        WhereTheServicesEndedUp::of(),
        TheServicesLeftOut::of(),
        ThePortsHeld::of(),
        TheStackEdits::none(),
        TheCommandLine::of('docker', 'compose', 'restart'),
        HowTheCommandEnded::succeeded(),
    )->offering(AnOffer::named(TheStackSupervised::THE_RESTART_OFFERED));

    foreach (everyWayOfFollowingAVerb($rehearsed, HowAgreedWorkIsGoing::done($reported)) as $which => $build) {
        $offer = $build()->whatBecameOf(TheStackSupervised::aStack(), TheStackSupervised::theSession(), Job::named(AStackThatSupervises::THE_JOB))->either(
            stillRunning: static fn(): AnOffer => AnOffer::none(),
            done: static fn(WhatTheVerbCameTo $report): AnOffer => $report->offer(),
            ended: static fn(): AnOffer => AnOffer::none(),
            met: static fn(): AnOffer => AnOffer::none(),
            moved: static fn(): AnOffer => AnOffer::none(),
        );

        expect($offer)->toEqual(AnOffer::named(TheStackSupervised::THE_RESTART_OFFERED), $which);
    }
});

it('carries the offer the rehearsal named back with the restart agreed to', function (): void {
    $sent = [];
    MockClient::destroyGlobal();
    MockClient::global([
        '*' => static function (PendingRequest $asked) use (&$sent): MockResponse {
            $sent[] = $asked->body()?->all();

            return TheStackSupervised::aStartedAnswer();
        },
    ]);

    $agreed = AgreedTo::theService(WhatToDoWithIt::Restart, ServiceId::called('sonarr'))->quoting(AnOffer::named(TheStackSupervised::THE_RESTART_OFFERED));
    new Supervisors(new PinnedClients(), SequencedEntropy::counting())->told(TheStackSupervised::aStack(), TheStackSupervised::theSession(), $agreed);

    expect($sent)->toBe([['forms' => [], 'services' => ['sonarr'], 'offer' => TheStackSupervised::THE_RESTART_OFFERED]]);
});

it('a verb still being carried out is its own answer', function (): void {
    foreach (everyWayOfFollowingAVerb(aVerbStillRunning(), HowAgreedWorkIsGoing::stillRunning()) as $which => $build) {
        expect(whatBecameOfTheVerb($build()))->toBe('still running', $which);
    }
});

it('a verb the stack no longer has a job for is ended, not unreachable and not running', function (MockResponse $forgotten): void {
    foreach (everyWayOfFollowingAVerb($forgotten, HowAgreedWorkIsGoing::noOutcome()) as $which => $build) {
        expect(whatBecameOfTheVerb($build()))->toBe('ended', $which);
    }
})->with([
    'let go of' => [MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'ended', 'data' => ['action' => 'restart', 'job' => 'a-verb-job', 'ended' => 'let-go']]))],
    'never known' => [MockResponse::make('{"error":"no such job"}', 404)],
]);

it('asking after a verb tells a refused session from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfFollowingAVerb($answered, HowAgreedWorkIsGoing::met($why)) as $which => $build) {
            expect(whatBecameOfTheVerb($build()))->toBe($why->kind()->value, $which);
        }
    }
});

it('a report this app cannot read is an answer it could not read, never a shorter report', function (array $changed): void {
    MockClient::destroyGlobal();
    MockClient::global([MockResponse::make((string) json_encode(whatAStackReportsOfARestart($changed)))]);

    expect(whatBecameOfTheVerb(new Supervisors(new PinnedClients(), SequencedEntropy::counting())))->toEqual(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'no word on whether it was rehearsed' => [['rehearsed' => 'no']],
    'a declined start with a blank reason' => [['held' => ' ']],
    'a port held by nothing named' => [['port_conflicts' => [['port' => 8096, 'wanted_by' => 'jellyfin', 'held_by' => '']]]],
    'no plan' => [['plan' => null]],
]);

it('asking after a verb names the handle telling it answered', function (): void {
    $supervising = AStackThatSupervises::with(TheStackSupervised::theSameRunning())->whichCameTo(HowAgreedWorkIsGoing::stillRunning());
    whatBecameOfTheVerb($supervising);

    expect($supervising->followed())->toHaveCount(1)
        ->and($supervising->followed()[0]->shown())->toBe(AStackThatSupervises::THE_JOB);
});

it('the fake follows a verb as still running until a test says what it came to', function (): void {
    // A default a screen test can rely on without spelling it: a verb just
    // sent is running. A stack that could not be reached cannot be asked
    // after either, which is the obstacle every half of it meets.
    expect(whatBecameOfTheVerb(AStackThatSupervises::with(TheStackSupervised::theSameRunning())))->toBe('still running')
        ->and(whatBecameOfTheVerb(AStackThatSupervises::met(Obstacle::of(KindOfObstacle::DeviceHasNoNetwork))))->toEqual(KindOfObstacle::DeviceHasNoNetwork->value);
});

it('stands in for a stack with a report the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', whatAStackReportsOfARestart()))
        ->toBe([], "The report this suite stands in for a stack with is not one a stack would send.\n");
});

it('reads a report with a condition or a service state this app has no word for as a report, not as an answer it could not read', function (array $changed): void {
    MockClient::destroyGlobal();
    MockClient::global([MockResponse::make((string) json_encode(whatAStackReportsOfARestart($changed)))]);

    expect(whatBecameOfTheVerb(new Supervisors(new PinnedClients(), SequencedEntropy::counting())))->not->toEqual(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'a condition this app has no word for' => [['condition' => 'fine']],
    'a service in a state this app has no word for' => [['services' => [['id' => 'sonarr', 'name' => 'Sonarr', 'describes' => '', 'profile' => 'tv', 'forms' => [], 'state' => 'resting', 'criticality' => 'core', 'depends_on' => []]]]],
]);
