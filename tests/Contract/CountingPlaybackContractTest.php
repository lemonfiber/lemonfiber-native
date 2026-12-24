<?php

declare(strict_types=1);

use Modules\Kernel\Api\ADayOfPlayback;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\CountingPlayback;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowFarTheBackfillCame;
use Modules\Kernel\Api\HowTheRecorderIsHeard;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheDaysOfPlayback;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatPlaybackCountingSays;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\PlaybackCounters;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatCountsPlayback;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When a session was last heard in these tests. */
const WHEN_PLAYBACK_WAS_LAST_HEARD = 1_795_560_000;

/** The oldest play the server reports in these tests. */
const WHERE_THE_SERVER_RECORD_BEGINS = 1_790_000_000;

/** The newest play the backfill filled in, in these tests. */
const WHERE_THE_BACKFILL_REACHED = 1_792_000_000;

function aStackCountingPlayback(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: recording, hosted, proved, a backfill under way and two days kept. */
function theSamePlaybackCounted(): ThePlaybackCounted
{
    return ThePlaybackCounted::reported(
        WherePlaybackCountingStands::Ingesting,
        proof: ItsProof::of(WhatTheProofSays::Working, 'the play recorded last', WhenItSays::unsaid(), ''),
        heard: HowTheRecorderIsHeard::of(hosted: true, lastHeard: WhenItSays::at(Instant::atEpochSeconds(WHEN_PLAYBACK_WAS_LAST_HEARD)), stale: false),
        backfill: HowFarTheBackfillCame::of(asked: true, done: false, reporting: WhetherTheServerKeepsPlays::Kept, horizon: WhenItSays::at(Instant::atEpochSeconds(WHERE_THE_SERVER_RECORD_BEGINS)), reached: WhenItSays::at(Instant::atEpochSeconds(WHERE_THE_BACKFILL_REACHED))),
        keepDays: 365,
        days: TheDaysOfPlayback::these(ADayOfPlayback::of('2026-12-14', 3, 7_200), ADayOfPlayback::of('2026-12-15', 1, 1_500)),
        rehearsed: false,
    );
}

/**
 * The `playback-stats` envelope a stack answers with, matching {@see theSamePlaybackCounted()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfCountingPlayback(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'ingesting',
        'hosted' => true,
        'proof' => ['state' => 'working', 'against' => 'the play recorded last'],
        'backfill' => ['asked' => true, 'done' => false, 'reporting' => 'kept', 'horizon' => WHERE_THE_SERVER_RECORD_BEGINS, 'reached' => WHERE_THE_BACKFILL_REACHED],
        'keep_days' => 365,
        'last_heard' => WHEN_PLAYBACK_WAS_LAST_HEARD,
        'stale' => false,
        'days' => [
            ['day' => '2026-12-14', 'plays' => 3, 'seconds' => 7_200],
            ['day' => '2026-12-15', 'plays' => 1, 'seconds' => 1_500],
        ],
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'playback-stats', 'data' => $data];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): CountingPlayback>
 */
function everyWayOfAskingAboutPlayback(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): CountingPlayback => $why instanceof Obstacle
            ? AStackThatCountsPlayback::met($why)
            : AStackThatCountsPlayback::with(theSamePlaybackCounted()),
        'the adapter' => static fn(): CountingPlayback => playbackCountersAnswering($answered),
    ];
}

function playbackCountersAnswering(MockResponse ...$answered): PlaybackCounters
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new PlaybackCounters(new PinnedClients(), SequencedEntropy::counting());
}

function aPlaybackMomentSaid(WhenItSays $when): string
{
    return $when->either(
        at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
        unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('never'),
    )->said;
}

function aPlaybackCountedSaid(ThePlaybackCounted $counted): string
{
    $backfill = $counted->backfill();
    $said = [
        sprintf('%s %s', $counted->stands()->value, $counted->heard()->isHosted() ? 'hosted' : 'not hosted'),
        sprintf('proof %s against %s why %s', $counted->proof()->says()->value, $counted->proof()->against(), $counted->proof()->why()),
        sprintf(
            'backfill %s %s %s from %s to %s',
            $backfill->wasAsked() ? 'asked' : 'not asked',
            $backfill->isDone() ? 'done' : 'not done',
            $backfill->reporting()->value,
            aPlaybackMomentSaid($backfill->horizon()),
            aPlaybackMomentSaid($backfill->reached()),
        ),
        sprintf('kept %d days, last heard %s%s', $counted->keepDays(), aPlaybackMomentSaid($counted->heard()->lastHeard()), $counted->heard()->isStale() ? ', stale' : ''),
    ];

    foreach ($counted->days() as $day) {
        $said[] = sprintf('%s: %d plays, %d seconds', $day->day(), $day->plays(), $day->seconds());
    }

    $said[] = $counted->wasRehearsed() ? 'rehearsed' : 'done';

    return implode(' | ', $said);
}

function everythingPlaybackCountingSays(WhatPlaybackCountingSays $says): string
{
    return $says->either(
        said: static fn(ThePlaybackCounted $counted): TheWordCarriedOut => new TheWordCarriedOut(aPlaybackCountedSaid($counted)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** @param WhatBecameOfTheWork<ThePlaybackCounted> $became */
function whatThePlaybackWorkCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(ThePlaybackCounted $counted): TheWordCarriedOut => new TheWordCarriedOut(aPlaybackCountedSaid($counted)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s', $why->summary())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with the state, the proof, the backfill, how long it is kept and each day, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback()));
    $said = [];

    foreach (everyWayOfAskingAboutPlayback($answered) as $which => $make) {
        $said[$which] = everythingPlaybackCountingSays($make()->counted(aStackCountingPlayback(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'ingesting hosted',
            'proof working against the play recorded last why ',
            sprintf('backfill asked not done kept from %d to %d', WHERE_THE_SERVER_RECORD_BEGINS, WHERE_THE_BACKFILL_REACHED),
            sprintf('kept 365 days, last heard %d', WHEN_PLAYBACK_WAS_LAST_HEARD),
            '2026-12-14: 3 plays, 7200 seconds',
            '2026-12-15: 1 plays, 1500 seconds',
            'done',
        ]));
});

it('reads a stack that has heard nothing, keeps no day and was never backfilled', function (): void {
    $answered = whatAStackSaysOfCountingPlayback([
        'state' => 'unconfigured',
        'hosted' => false,
        'proof' => ['state' => 'unproven', 'against' => 'the play recorded last', 'why' => 'its proof has not run'],
        'backfill' => ['asked' => false, 'done' => false, 'reporting' => 'unasked'],
        'stale' => true,
        'days' => [],
        'rehearsed' => true,
    ], leftOut: ['last_heard']);

    expect(everythingPlaybackCountingSays(playbackCountersAnswering(MockResponse::make((string) json_encode($answered)))->counted(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))
        ->toBe('unconfigured not hosted | proof unproven against the play recorded last why its proof has not run | backfill not asked not done unasked from never to never | kept 365 days, last heard never, stale | rehearsed');
});

it('reads a state and a server answer this app has no word for as something, with the rest of the counting as the stack gave it', function (): void {
    $answered = whatAStackSaysOfCountingPlayback(['state' => 'from-a-newer-stack', 'backfill' => ['asked' => true, 'done' => true, 'reporting' => 'from-a-newer-stack']]);

    expect(everythingPlaybackCountingSays(playbackCountersAnswering(MockResponse::make((string) json_encode($answered)))->counted(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))
        ->toBe(implode(' | ', [
            'something hosted',
            'proof working against the play recorded last why ',
            'backfill asked done something from never to never',
            sprintf('kept 365 days, last heard %d', WHEN_PLAYBACK_WAS_LAST_HEARD),
            '2026-12-14: 3 plays, 7200 seconds',
            '2026-12-15: 1 plays, 1500 seconds',
            'done',
        ]));
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingAboutPlayback($answered, $why) as $which => $make) {
            expect(everythingPlaybackCountingSays($make()->counted(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses counting it cannot read, rather than drawing a figure it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingPlaybackCountingSays(playbackCountersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback($with, $leftOut))))->counted(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'a state that is not a word' => [['state' => 3], []],
    'no hosted' => [[], ['hosted']],
    'no proof' => [[], ['proof']],
    'no backfill' => [[], ['backfill']],
    'a backfill not saying whether it was asked' => [['backfill' => ['done' => false, 'reporting' => 'kept']], []],
    'a backfill not saying whether it is done' => [['backfill' => ['asked' => false, 'reporting' => 'kept']], []],
    'a horizon that is not a moment' => [['backfill' => ['asked' => false, 'done' => false, 'reporting' => 'kept', 'horizon' => 'long ago']], []],
    'no keep_days' => [[], ['keep_days']],
    'a last heard that is not a moment' => [['last_heard' => 'yesterday'], []],
    'no stale' => [[], ['stale']],
    'no days' => [[], ['days']],
    'a day that is not an object' => [['days' => ['2026-12-14']], []],
    'a day with no plays' => [['days' => [['day' => '2026-12-14', 'seconds' => 1]]], []],
    'a day with no seconds' => [['days' => [['day' => '2026-12-14', 'plays' => 1]]], []],
    'no rehearsed' => [[], ['rehearsed']],
]);

it('asks a backfill and reads the answer given at once, and the proof as a job', function (): void {
    $fake = AStackThatCountsPlayback::with(theSamePlaybackCounted())->working(WhatBecameOfTheWork::answered(theSamePlaybackCounted()), WhatBecameOfTheWork::noOutcome());
    $said = whatThePlaybackWorkCameTo(playbackCountersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback())))->backfill(aStackCountingPlayback(), Session::of('a-session-not-a-secret')));
    $sent = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

    expect($said)->toBe(whatThePlaybackWorkCameTo($fake->backfill(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))
        ->and($said)->toBe(aPlaybackCountedSaid(theSamePlaybackCounted()))
        ->and($sent->getRequest()->resolveEndpoint())->toBe('/api/actions/playback-stats-backfill')
        ->and($sent->headers()->get('Idempotency-Key'))->toMatch('/\S/');

    $proving = playbackCountersAnswering(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'playback-stats-prove', 'job' => AStackThatCountsPlayback::THE_WORK]]), 202));

    expect(whatThePlaybackWorkCameTo($proving->prove(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatCountsPlayback::THE_WORK))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/actions/playback-stats-prove')
        ->and(whatThePlaybackWorkCameTo(AStackThatCountsPlayback::with(theSamePlaybackCounted())->prove(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatCountsPlayback::THE_WORK))
        ->and($fake->asked())->toBe(['backfill']);
});

it('reads a backfill answered with something it cannot read as an answer it could not read', function (): void {
    expect(whatThePlaybackWorkCameTo(playbackCountersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback(['state' => 3]))))->backfill(aStackCountingPlayback(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('reads what a proof came to once its job answers, says one still going is underway, and one the stack no longer has is ended', function (): void {
    $follow = static fn(MockResponse $answered): string => whatThePlaybackWorkCameTo(playbackCountersAnswering($answered)->whatBecameOf(aStackCountingPlayback(), Session::of('a-session-not-a-secret'), Job::named('a-job')));

    expect($follow(MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback()))))->toBe(aPlaybackCountedSaid(theSamePlaybackCounted()))
        ->and($follow(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'playback-stats-prove', 'job' => 'a-job', 'state' => 'running']]), 202)))->toBe('following a-job')
        ->and($follow(MockResponse::make('{"error":"no such job"}', 404)))->toBe('ended')
        ->and($follow(MockResponse::make((string) json_encode(whatAStackSaysOfCountingPlayback(['state' => 3])))))->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('PlaybackStatsEnvelope', whatAStackSaysOfCountingPlayback()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
