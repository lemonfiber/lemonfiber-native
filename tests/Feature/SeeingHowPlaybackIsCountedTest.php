<?php

declare(strict_types=1);

use Modules\Kernel\Api\ADayOfPlayback;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\ARefusalInItsWords;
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
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\HowPlaybackIsCounted;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatCountsPlayback;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_PLAYBACK_COUNTING_IS_READ = 1_795_563_600;

function thePlaybackCountingStack(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/**
 * @param array<string, string> $with
 */
function aPlaybackLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** Counting as `$stands` says, hosted, its backfill asked and part filled in, and two days kept. */
function playbackCountedAs(WherePlaybackCountingStands $stands = WherePlaybackCountingStands::Ingesting, bool $done = false, bool $stale = false): ThePlaybackCounted
{
    return ThePlaybackCounted::reported(
        $stands,
        proof: ItsProof::of(WhatTheProofSays::Unproven, 'the play recorded last', WhenItSays::unsaid(), 'no play has been read back yet'),
        heard: HowTheRecorderIsHeard::of(hosted: true, lastHeard: WhenItSays::at(Instant::atEpochSeconds(WHEN_PLAYBACK_COUNTING_IS_READ - 3_600)), stale: $stale),
        backfill: HowFarTheBackfillCame::of(
            asked: true,
            done: $done,
            reporting: WhetherTheServerKeepsPlays::Kept,
            horizon: WhenItSays::at(Instant::atEpochSeconds(WHEN_PLAYBACK_COUNTING_IS_READ - 7_200)),
            reached: WhenItSays::at(Instant::atEpochSeconds(WHEN_PLAYBACK_COUNTING_IS_READ - 3_600)),
        ),
        keepDays: 365,
        days: TheDaysOfPlayback::these(ADayOfPlayback::of('2026-12-14', 3, 7_200), ADayOfPlayback::of('2026-12-15', 1, 30)),
        rehearsed: false,
    );
}

/** Counting on a stack whose media server reports nothing: never heard, nothing kept and no backfill asked. */
function playbackNeverHeard(): ThePlaybackCounted
{
    return ThePlaybackCounted::reported(
        WherePlaybackCountingStands::Unconfigured,
        proof: ItsProof::of(WhatTheProofSays::Unproven, 'the play recorded last', WhenItSays::unsaid(), ''),
        heard: HowTheRecorderIsHeard::of(hosted: false, lastHeard: WhenItSays::unsaid(), stale: false),
        backfill: HowFarTheBackfillCame::of(asked: false, done: false, reporting: WhetherTheServerKeepsPlays::Unasked, horizon: WhenItSays::unsaid(), reached: WhenItSays::unsaid()),
        keepDays: 30,
        days: TheDaysOfPlayback::these(),
        rehearsed: false,
    );
}

function thePlaybackScreen(AStackThatCountsPlayback $counting, bool $signedIn = true): HowPlaybackIsCounted
{
    $stack = thePlaybackCountingStack();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new HowPlaybackIsCounted(
        $counting,
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(WHEN_PLAYBACK_COUNTING_IS_READ)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', thePlaybackCountingStack()->id()->stored(), AStacksScreen::PlaybackStats->value)), 'class'))->toBe(HowPlaybackIsCounted::class);
});

it('shows the state, that the recorder is hosted, the proof, when it last heard, the backfill and each day kept, naming nobody', function (): void {
    $said = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())))->said();

    expect($said)->toContain(aPlaybackLine('playback.state.ingesting'))
        ->and($said)->toContain(aPlaybackLine('playback.hosted'))
        ->and($said)->toContain(aPlaybackLine('automations.proof.unproven'))
        ->and($said)->toContain('no play has been read back yet')
        ->and($said)->toContain(aPlaybackLine('playback.last_heard', ['ago' => trans_choice('health.ago.hours', 1)]))
        ->and($said)->toContain(aPlaybackLine('playback.names_nobody'))
        ->and($said)->toContain(aPlaybackLine('playback.reporting.kept'))
        ->and($said)->toContain(aPlaybackLine('playback.backfill.horizon', ['ago' => trans_choice('health.ago.hours', 2)]))
        ->and($said)->toContain(aPlaybackLine('playback.backfill.asked'))
        ->and($said)->toContain(aPlaybackLine('playback.backfill.reached', ['ago' => trans_choice('health.ago.hours', 1)]))
        ->and($said)->toContain(aPlaybackLine('playback.days.title'), aPlaybackLine('playback.days.kept_for', ['days' => '365']))
        ->and($said)->toContain('2026-12-14')
        ->and($said)->toContain(sprintf('%s · %s', trans_choice('playback.days.plays', 3), trans_choice('playback.days.minutes', 120)))
        ->and($said)->toContain(sprintf('%s · %s', trans_choice('playback.days.plays', 1), trans_choice('playback.days.minutes', 0)))
        ->and($said)->not->toContain(aPlaybackLine('playback.stale'));
});

it('says each state counting can be in as itself', function (WherePlaybackCountingStands $stands): void {
    expect(WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs($stands))))->said())
        ->toContain(aPlaybackLine(sprintf('playback.state.%s', $stands->value)));
})->with(WherePlaybackCountingStands::cases());

it('says where nothing was heard, nothing is kept, the recorder is not hosted and no backfill was asked', function (): void {
    $said = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackNeverHeard())))->said();

    expect($said)->toContain(aPlaybackLine('playback.not_hosted'))
        ->and($said)->toContain(aPlaybackLine('playback.never_heard'))
        ->and($said)->toContain(aPlaybackLine('playback.reporting.unasked'))
        ->and($said)->toContain(aPlaybackLine('playback.backfill.not_asked'))
        ->and($said)->toContain(aPlaybackLine('playback.days.none'))
        ->and($said)->not->toContain(aPlaybackLine('playback.backfill.horizon', ['ago' => trans_choice('health.ago.hours', 2)]));
});

it('says the figures are the last known where the media server stopped answering', function (): void {
    expect(WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs(WherePlaybackCountingStands::Degraded, stale: true))))->said())
        ->toContain(aPlaybackLine('playback.stale'));
});

it('offers the backfill and the proof, each saying first what it reads, and no backfill once it is complete', function (): void {
    $offers = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())))->offers();
    $complete = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs(WherePlaybackCountingStands::Backfilled, done: true))));

    $before = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())))->said();

    expect($offers)->toContain(aPlaybackLine('playback.now.backfill'))
        ->and($offers)->toContain(aPlaybackLine('playback.now.prove'))
        ->and($before)->toContain(aPlaybackLine('playback.now.backfill_reads_the_server'), aPlaybackLine('playback.now.the_proof_reads_one_play_back'))
        ->and($complete->said())->toContain(aPlaybackLine('playback.backfill.done'))
        ->and($complete->offers())->not->toContain(aPlaybackLine('playback.now.backfill'))
        ->and($complete->offers())->toContain(aPlaybackLine('playback.now.prove'));
});

it('asks for the backfill and shows counting as the stack answered at once', function (): void {
    $counting = AStackThatCountsPlayback::with(playbackCountedAs())->working(WhatBecameOfTheWork::answered(playbackCountedAs(WherePlaybackCountingStands::Backfilled, done: true)), WhatBecameOfTheWork::noOutcome());
    $screen = thePlaybackScreen($counting);
    $screen->backfill();

    expect($counting->asked())->toBe(['backfill'])
        ->and($screen->awaitsAnOutcome())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aPlaybackLine('playback.state.backfilled'));
});

it('runs the proof, sends nothing more while it runs, and shows counting as the proof left it', function (): void {
    $counting = AStackThatCountsPlayback::with(playbackCountedAs(WherePlaybackCountingStands::Verifying))->working(WhatBecameOfTheWork::underway(Job::named(AStackThatCountsPlayback::THE_WORK)), WhatBecameOfTheWork::answered(playbackCountedAs()));
    $screen = thePlaybackScreen($counting);
    $screen->prove();
    $screen->backfill();
    $running = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeTrue()
        ->and($running->said())->toContain(aPlaybackLine('playback.now.running'))
        ->and($running->offers())->not->toContain(aPlaybackLine('playback.now.prove'));

    $screen->whileItRuns();

    expect($counting->asked())->toBe(['prove', 'counted', sprintf('followed %s', AStackThatCountsPlayback::THE_WORK)])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aPlaybackLine('playback.state.ingesting'));
});

it('draws a refused backfill in the stack\'s own words, and says where the stack no longer says what came of the proof', function (): void {
    $refused = thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())->working(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('no media server reports playback', 'Nothing answers what is played.', WhatTheRefusalNamed::nothing())), WhatBecameOfTheWork::noOutcome()));
    $refused->backfill();
    $said = WhatTheDeviceWouldDraw::by($refused)->said();

    expect($said)->toContain(aPlaybackLine('playback.now.refused'))
        ->and($said)->toContain('no media server reports playback');

    $ended = thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())->working(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()));
    $ended->prove();

    expect(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(aPlaybackLine('playback.now.no_outcome'));
});

it('says what stood in the way of a backfill the stack could not be asked for, offering to ask again once', function (): void {
    $screen = thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())->working(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), WhatBecameOfTheWork::noOutcome()));
    $screen->backfill();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(aPlaybackLine(KindOfObstacle::StackDidNotAnswer->said()))
        ->and(array_count_values($drawn->offers())[aPlaybackLine('health.ask_again')])->toBe(1);
});

it('leads to the two settings that decide what is kept', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(thePlaybackScreen(AStackThatCountsPlayback::with(playbackCountedAs())));

    expect($drawn->offers())->toContain(aPlaybackLine('playback.settings.title'));
});

it('asks for a session rather than counting where this device holds none', function (): void {
    $counting = AStackThatCountsPlayback::with(playbackCountedAs());
    $screen = thePlaybackScreen($counting, signedIn: false);
    $screen->backfill();

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($counting->asked())->toBe([]);
});

it('says what stood in the way where the stack could not be asked', function (): void {
    $screen = thePlaybackScreen(AStackThatCountsPlayback::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));

    expect($screen->answer()->went->cameBack())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aPlaybackLine(KindOfObstacle::StackDidNotAnswer->said()));
});

it('asks once a frame, and again when asked again', function (): void {
    $counting = AStackThatCountsPlayback::with(playbackCountedAs());
    $screen = thePlaybackScreen($counting);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($counting->asked())->toBe(['counted']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($counting->asked())->toBe(['counted', 'counted']);
});
