<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFilterPassedOver;
use Modules\Kernel\Api\AGrabCap;
use Modules\Kernel\Api\AGrabTally;
use Modules\Kernel\Api\AHeldMatch;
use Modules\Kernel\Api\ANamedCredential;
use Modules\Kernel\Api\AnAnnounceChannel;
use Modules\Kernel\Api\AnAnnounceFilter;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowACredentialStands;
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
use Modules\Kernel\Api\TheAnnounceChannels;
use Modules\Kernel\Api\TheAnnounceFilters;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\TheHeldMatches;
use Modules\Kernel\Api\TheNamedCredentials;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatTheReloadCameTo;
use Modules\Kernel\Api\WhatTheReplayCameTo;
use Modules\Kernel\Api\WhatWasNotGrabbed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatTheAnnouncesCaught;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatWatchesAnnounces;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_THE_ANNOUNCES_ARE_READ = 1_795_563_600;

function theAnnouncingStack(): Stack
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
function anAnnouncesLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** A degraded watcher with a channel of each standing, a capped, a disabled, a silent and a plain filter, a match held each way and a destination of each standing. */
function announcesHeard(WhereTheAnnouncesStand $stands = WhereTheAnnouncesStand::Degraded): TheAnnounces
{
    return TheAnnounces::reported(
        $stands,
        'autobrr',
        ItsProof::of(WhatTheProofSays::Unproven, 'a test filter', WhenItSays::unsaid(), 'no known line has been replayed yet'),
        TheAnnounceChannels::these(
            AnAnnounceChannel::of('irc.example.org', '#ipt-announce', 'ipt', HowAChannelStands::Connected, WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_ANNOUNCES_ARE_READ - 600))),
            AnAnnounceChannel::of('irc.example.net', '#tl-announce', 'tl', HowAChannelStands::Disconnected, WhenItSays::unsaid()),
            AnAnnounceChannel::of('irc.example.org', '#ipt-requests', 'ipt', HowAChannelStands::Connected, WhenItSays::unsaid()),
        ),
        TheAnnounceFilters::these(
            AnAnnounceFilter::of('films-1080p', enabled: true, destination: 'qbittorrent', tally: AGrabTally::of(3, AGrabCap::of(3, 86_400), capped: true), silent: false, lastMatched: WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_ANNOUNCES_ARE_READ - 7_200))),
            AnAnnounceFilter::of('series', enabled: false, destination: 'qbittorrent', tally: AGrabTally::of(0, AGrabCap::none(), capped: false), silent: false, lastMatched: WhenItSays::unsaid()),
            AnAnnounceFilter::of('music', enabled: true, destination: 'deluge', tally: AGrabTally::of(0, AGrabCap::none(), capped: false), silent: true, lastMatched: WhenItSays::unsaid()),
            AnAnnounceFilter::of('series-2160p', enabled: true, destination: 'qbittorrent', tally: AGrabTally::of(1, AGrabCap::none(), capped: false), silent: false, lastMatched: WhenItSays::unsaid()),
        ),
        WhatWasNotGrabbed::of(TheHeldMatches::these(
            AHeldMatch::capped('films-1080p', 'Sintel.2010.1080p.BluRay'),
            AHeldMatch::unanswered('series', 'Tears.of.Steel.S01E01', 'qbittorrent', 'it timed out'),
        ), 2),
        TheNamedCredentials::these(ANamedCredential::of('qbittorrent', HowACredentialStands::taken()), ANamedCredential::of('deluge', HowACredentialStands::refused('the key expired'))),
    );
}

function announcesOfNothing(): TheAnnounces
{
    return TheAnnounces::reported(
        WhereTheAnnouncesStand::Disconnected,
        'autobrr',
        ItsProof::of(WhatTheProofSays::Unproven, 'a test filter', WhenItSays::unsaid(), ''),
        TheAnnounceChannels::these(),
        TheAnnounceFilters::these(),
        WhatWasNotGrabbed::of(TheHeldMatches::these(), 0),
        TheNamedCredentials::these(),
    );
}

function theAnnouncesScreen(AStackThatWatchesAnnounces $announcing, bool $signedIn = true): WhatTheAnnouncesCaught
{
    $stack = theAnnouncingStack();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new WhatTheAnnouncesCaught(
        $announcing,
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(WHEN_THE_ANNOUNCES_ARE_READ)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theAnnouncingStack()->id()->stored(), AStacksScreen::Announce->value)), 'class'))->toBe(WhatTheAnnouncesCaught::class);
});

it('shows the watcher, its state and proof, each channel and filter, each held match, the lines left unparsed and each destination', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard())))->said();

    expect($said)->toContain(anAnnouncesLine('announces.state.degraded'))
        ->and($said)->toContain(anAnnouncesLine('announces.watcher', ['watcher' => 'autobrr']))
        ->and($said)->toContain(anAnnouncesLine('automations.proof.unproven'))
        ->and($said)->not->toContain(anAnnouncesLine('automations.proof.working'))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.named', ['name' => '#ipt-announce', 'network' => 'irc.example.org']))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.connected'))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.disconnected'))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.tracker', ['tracker' => 'tl']))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.last_line', ['ago' => trans_choice('health.ago.minutes', 10)]))
        ->and($said)->toContain(anAnnouncesLine('announces.channel.no_line'))
        ->and($said)->toContain('films-1080p')
        ->and($said)->toContain(anAnnouncesLine('announces.filter.holding'))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.grabs_capped', ['grabs' => '3', 'cap' => '3', 'window' => trans_choice('announces.window.days', 1)]))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.last_matched', ['ago' => trans_choice('health.ago.hours', 2)]))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.disabled'))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.silent'))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.enabled'))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.grabs', ['grabs' => '0']))
        ->and($said)->toContain(anAnnouncesLine('announces.filter.never_matched'))
        ->and($said)->toContain('Sintel.2010.1080p.BluRay')
        ->and($said)->toContain(anAnnouncesLine('announces.held_because.capped', ['filter' => 'films-1080p']))
        ->and($said)->toContain(anAnnouncesLine('announces.held_because.unanswered', ['destination' => 'qbittorrent', 'why' => 'it timed out']))
        ->and($said)->toContain(trans_choice('announces.unparsed', 2))
        ->and($said)->toContain(anAnnouncesLine('announces.credential.taken'))
        ->and($said)->toContain(anAnnouncesLine('announces.credential.refused', ['name' => 'deluge']))
        ->and($said)->toContain('the key expired');
});

it('says each state the watcher can be in as itself', function (WhereTheAnnouncesStand $stands): void {
    expect(WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard($stands))))->said())
        ->toContain(anAnnouncesLine(sprintf('announces.state.%s', $stands->value)));
})->with(WhereTheAnnouncesStand::cases());

it('says a replayed line the watcher could not read, could not decide without grabbing, or did not decide', function (WhatTheReplayCameTo $replayed, string $key, array $with): void {
    /** @var array<string, string> $with */
    expect(WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard()->answering(WhatTheReloadCameTo::notAsked(), $replayed, rehearsed: false))))->said())
        ->toContain(anAnnouncesLine($key, $with));
})->with([
    'unparsed' => [WhatTheReplayCameTo::unparsed(), 'announces.replay.unparsed', []],
    'unsupported' => [WhatTheReplayCameTo::unsupported('this watcher cannot replay'), 'announces.replay.unsupported', ['why' => 'this watcher cannot replay']],
    'unanswered' => [WhatTheReplayCameTo::unanswered('it timed out'), 'announces.replay.unanswered', ['why' => 'it timed out']],
]);

it('says so where the watcher names no channel, filter, held match or destination', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesOfNothing())))->said();

    expect($said)->toContain(anAnnouncesLine('announces.state.disconnected'))
        ->and($said)->toContain(anAnnouncesLine('announces.no_channels'))
        ->and($said)->toContain(anAnnouncesLine('announces.no_filters'))
        ->and($said)->toContain(anAnnouncesLine('announces.none_held'))
        ->and($said)->toContain(anAnnouncesLine('announces.no_destinations'))
        ->and($said)->toContain(anAnnouncesLine('announces.replay.no_trackers'))
        ->and($said)->toContain(trans_choice('announces.unparsed', 0));
});

it('says before each act what it touches: a replay grabs nothing, a reload reads the filters, the proof replays one line', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard())));

    expect($drawn->said())->toContain(anAnnouncesLine('announces.now.a_replay_grabs_nothing'))
        ->and($drawn->said())->toContain(anAnnouncesLine('announces.now.reloading_reads_the_filters'))
        ->and($drawn->said())->toContain(anAnnouncesLine('announces.now.the_proof_is_one_line'))
        ->and($drawn->offers())->toContain(anAnnouncesLine('announces.now.reload'))
        ->and($drawn->offers())->toContain(anAnnouncesLine('announces.now.prove'));
});

it('offers each tracker a channel names once, and every filter or one the watcher loaded, and replays nothing until a line and a tracker are chosen', function (): void {
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard());
    $screen = theAnnouncesScreen($announcing);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect(array_count_values($drawn->offers())['ipt'] ?? 0)->toBe(1)
        ->and($drawn->offers())->toContain('tl')
        ->and($drawn->offers())->toContain(anAnnouncesLine('announces.replay.every_filter'))
        ->and($drawn->offers())->toContain('series')
        ->and($drawn->offersThatWait())->toContain(anAnnouncesLine('announces.now.replay'));

    $screen->replay();
    $screen->line = 'New Torrent: Sintel';
    $screen->replay();
    $screen->replayOn('a tracker no channel names');
    $screen->replay();

    expect($screen->tracker)->toBe('')
        ->and($announcing->asked())->toBe(['announces']);

    $screen->replayOn('ipt');
    $screen->replayThrough('a filter it never loaded');

    expect($screen->filter)->toBe('')
        ->and(WhatTheDeviceWouldDraw::by($screen)->offersThatWait())->not->toContain(anAnnouncesLine('announces.now.replay'));
});

it('replays a line through every filter or one, and shows what the watcher decided at once, grabbing nothing', function (): void {
    $replayed = announcesHeard()->answering(WhatTheReloadCameTo::notAsked(), WhatTheReplayCameTo::uncaught(AFilterPassedOver::of('films-1080p', 'the size is over its limit')), rehearsed: false);
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard())->working(WhatBecameOfTheWork::answered($replayed), WhatBecameOfTheWork::noOutcome());
    $screen = theAnnouncesScreen($announcing);
    $screen->line = 'New Torrent: Sintel';
    $screen->replayOn('ipt');
    $screen->replay();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anAnnouncesLine('announces.replay.uncaught'))
        ->and($said)->toContain(anAnnouncesLine('announces.replay.passed_over', ['filter' => 'films-1080p', 'why' => 'the size is over its limit']));

    $screen->replayThrough('films-1080p');
    $screen->replay();
    $screen->replayThrough('');
    $screen->replay();

    expect($announcing->asked())->toBe([
        'announces',
        'replay New Torrent: Sintel on ipt through every filter',
        'replay New Torrent: Sintel on ipt through films-1080p',
        'replay New Torrent: Sintel on ipt through every filter',
    ]);
});

it('says the filter that caught a replayed line', function (): void {
    $caught = announcesHeard()->answering(WhatTheReloadCameTo::notAsked(), WhatTheReplayCameTo::caught('films-1080p'), rehearsed: false);

    expect(WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with($caught)))->said())
        ->toContain(anAnnouncesLine('announces.replay.caught', ['filter' => 'films-1080p']));
});

it('reloads the filters and says how many the watcher loaded, or why it did not', function (): void {
    $reloaded = announcesHeard()->answering(WhatTheReloadCameTo::loaded(2), WhatTheReplayCameTo::notAsked(), rehearsed: false);
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard())->working(WhatBecameOfTheWork::answered($reloaded), WhatBecameOfTheWork::noOutcome());
    $screen = theAnnouncesScreen($announcing);
    $screen->reload();

    expect($announcing->asked())->toBe(['reload'])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(anAnnouncesLine('announces.reloaded.loaded', ['filters' => '2']));

    $unanswered = announcesHeard()->answering(WhatTheReloadCameTo::unanswered('the watcher is restarting'), WhatTheReplayCameTo::notAsked(), rehearsed: false);

    expect(WhatTheDeviceWouldDraw::by(theAnnouncesScreen(AStackThatWatchesAnnounces::with($unanswered)))->said())
        ->toContain(anAnnouncesLine('announces.reloaded.unanswered', ['why' => 'the watcher is restarting']));
});

it('runs the proof, sends nothing more while it runs, and shows the announces as the proof left them', function (): void {
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard())->working(WhatBecameOfTheWork::underway(Job::named(AStackThatWatchesAnnounces::THE_WORK)), WhatBecameOfTheWork::answered(announcesHeard(WhereTheAnnouncesStand::Watching)));
    $screen = theAnnouncesScreen($announcing);
    $screen->prove();
    $screen->reload();
    $running = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeTrue()
        ->and($running->said())->toContain(anAnnouncesLine('announces.now.running'))
        ->and($running->offers())->not->toContain(anAnnouncesLine('announces.now.reload'));

    $screen->whileItRuns();

    expect($announcing->asked())->toBe(['prove', 'announces', sprintf('followed %s', AStackThatWatchesAnnounces::THE_WORK)])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(anAnnouncesLine('announces.state.watching'));
});

it('draws a refused replay in the stack\'s own words', function (): void {
    $screen = theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard())->working(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('no filter is called that', 'The line was not decided.', WhatTheRefusalNamed::nothing())), WhatBecameOfTheWork::noOutcome()));
    $screen->reload();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anAnnouncesLine('announces.now.refused'))
        ->and($said)->toContain('no filter is called that');
});

it('says what stood in the way of a reload the stack could not be asked for, offering to ask again once', function (): void {
    $screen = theAnnouncesScreen(AStackThatWatchesAnnounces::with(announcesHeard())->working(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), WhatBecameOfTheWork::noOutcome()));
    $screen->reload();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(anAnnouncesLine(KindOfObstacle::StackDidNotAnswer->said()))
        ->and(array_count_values($drawn->offers())[anAnnouncesLine('health.ask_again')])->toBe(1);
});

it('asks for a session rather than the announces where this device holds none', function (): void {
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard());
    $screen = theAnnouncesScreen($announcing, signedIn: false);
    $screen->reload();

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($announcing->asked())->toBe([]);
});

it('says what stood in the way where the stack could not be asked', function (): void {
    $screen = theAnnouncesScreen(AStackThatWatchesAnnounces::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));

    expect($screen->answer()->went->cameBack())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(anAnnouncesLine(KindOfObstacle::StackDidNotAnswer->said()));
});

it('asks once a frame, and again when asked again', function (): void {
    $announcing = AStackThatWatchesAnnounces::with(announcesHeard());
    $screen = theAnnouncesScreen($announcing);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($announcing->asked())->toBe(['announces']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($announcing->asked())->toBe(['announces', 'announces']);
});
