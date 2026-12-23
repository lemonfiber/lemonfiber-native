<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFilterPassedOver;
use Modules\Kernel\Api\AGrabCap;
use Modules\Kernel\Api\AGrabTally;
use Modules\Kernel\Api\AHeldMatch;
use Modules\Kernel\Api\ALineToReplay;
use Modules\Kernel\Api\ANamedCredential;
use Modules\Kernel\Api\AnAnnounceChannel;
use Modules\Kernel\Api\AnAnnounceFilter;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\GrabbingFromAnnounces;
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
use Modules\Kernel\Api\WhatTheAnnouncesSay;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheReloadCameTo;
use Modules\Kernel\Api\WhatTheReplayCameTo;
use Modules\Kernel\Api\WhatWasNotGrabbed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Sdk\Api\AnnounceWatchers;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatWatchesAnnounces;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When a channel in these tests last delivered a line. */
const WHEN_THE_LAST_LINE_CAME = 1_795_563_000;

/** When a filter in these tests last matched. */
const WHEN_THE_FILTER_LAST_MATCHED = 1_795_562_000;

function aStackWatchingAnnounces(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: a degraded watcher, a channel of each standing, a capped and an uncapped filter, a match held each way, a destination of each standing, and a reload and a replay answered. */
function theSameAnnounces(): TheAnnounces
{
    return TheAnnounces::reported(
        WhereTheAnnouncesStand::Degraded,
        'autobrr',
        ItsProof::of(WhatTheProofSays::Unproven, 'a test filter', WhenItSays::unsaid(), 'no known line has been replayed yet'),
        TheAnnounceChannels::these(
            AnAnnounceChannel::of('irc.example.org', '#ipt-announce', 'ipt', HowAChannelStands::Connected, WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_LAST_LINE_CAME))),
            AnAnnounceChannel::of('irc.example.net', '#tl-announce', 'tl', HowAChannelStands::Disconnected, WhenItSays::unsaid()),
        ),
        TheAnnounceFilters::these(
            AnAnnounceFilter::of('films-1080p', enabled: true, destination: 'qbittorrent', tally: AGrabTally::of(3, AGrabCap::of(3, 86_400), capped: true), silent: false, lastMatched: WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_FILTER_LAST_MATCHED))),
            AnAnnounceFilter::of('series', enabled: false, destination: 'qbittorrent', tally: AGrabTally::of(0, AGrabCap::none(), capped: false), silent: true, lastMatched: WhenItSays::unsaid()),
        ),
        WhatWasNotGrabbed::of(TheHeldMatches::these(
            AHeldMatch::capped('films-1080p', 'Sintel.2010.1080p.BluRay'),
            AHeldMatch::unanswered('series', 'Tears.of.Steel.S01E01', 'qbittorrent', 'it timed out'),
        ), 2),
        TheNamedCredentials::these(ANamedCredential::of('qbittorrent', HowACredentialStands::taken()), ANamedCredential::of('deluge', HowACredentialStands::refused('the key expired'))),
    )->answering(
        WhatTheReloadCameTo::loaded(2),
        WhatTheReplayCameTo::uncaught(AFilterPassedOver::of('films-1080p', 'the size is over its limit'), AFilterPassedOver::of('series', 'it is disabled')),
        rehearsed: false,
    );
}

/**
 * The `announce` envelope a stack answers with, matching {@see theSameAnnounces()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfItsAnnounces(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'degraded',
        'watcher' => 'autobrr',
        'proof' => ['state' => 'unproven', 'against' => 'a test filter', 'why' => 'no known line has been replayed yet'],
        'channels' => [
            ['network' => 'irc.example.org', 'name' => '#ipt-announce', 'tracker' => 'ipt', 'state' => 'connected', 'last_line' => WHEN_THE_LAST_LINE_CAME],
            ['network' => 'irc.example.net', 'name' => '#tl-announce', 'tracker' => 'tl', 'state' => 'disconnected', 'last_line' => null],
        ],
        'filters' => [
            ['name' => 'films-1080p', 'enabled' => true, 'destination' => 'qbittorrent', 'grabs' => 3, 'cap' => ['grabs' => 3, 'window' => 86_400], 'capped' => true, 'silent' => false, 'last_matched' => WHEN_THE_FILTER_LAST_MATCHED],
            ['name' => 'series', 'enabled' => false, 'destination' => 'qbittorrent', 'grabs' => 0, 'capped' => false, 'silent' => true],
        ],
        'held' => [
            ['filter' => 'films-1080p', 'release' => 'Sintel.2010.1080p.BluRay', 'because' => ['state' => 'capped']],
            ['filter' => 'series', 'release' => 'Tears.of.Steel.S01E01', 'because' => ['state' => 'unanswered', 'destination' => 'qbittorrent', 'why' => 'it timed out']],
        ],
        'unparsed' => 2,
        'destinations' => [
            ['name' => 'qbittorrent', 'credential' => ['state' => 'accepted']],
            ['name' => 'deluge', 'credential' => ['state' => 'refused', 'why' => 'the key expired']],
        ],
        'reloaded' => ['state' => 'loaded', 'filters' => 2],
        'replayed' => ['state' => 'uncaught', 'filters' => [
            ['filter' => 'films-1080p', 'why' => 'the size is over its limit'],
            ['filter' => 'series', 'why' => 'it is disabled'],
        ]],
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'announce', 'data' => $data];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): GrabbingFromAnnounces>
 */
function everyWayOfAskingAboutTheAnnounces(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): GrabbingFromAnnounces => $why instanceof Obstacle
            ? AStackThatWatchesAnnounces::met($why)
            : AStackThatWatchesAnnounces::with(theSameAnnounces()),
        'the adapter' => static fn(): GrabbingFromAnnounces => announceWatchersAnswering($answered),
    ];
}

function announceWatchersAnswering(MockResponse ...$answered): AnnounceWatchers
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new AnnounceWatchers(new PinnedClients(), SequencedEntropy::counting());
}

function anAnnounceMomentSaid(WhenItSays $when): string
{
    return $when->either(
        at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
        unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('never'),
    )->said;
}

function anAnnounceFilterSaid(AnAnnounceFilter $filter): string
{
    return sprintf(
        'filter %s%s to %s grabs %d cap %s%s%s last %s',
        $filter->name(),
        $filter->isEnabled() ? '' : ' disabled',
        $filter->destination(),
        $filter->grabs(),
        implode('', $filter->cap()->either(
            capped: static fn(int $grabs, int $windowSeconds): ArrayObject => new ArrayObject([sprintf('%d/%ds', $grabs, $windowSeconds)]),
            uncapped: static fn(): ArrayObject => new ArrayObject(['none']),
        )->getArrayCopy()),
        $filter->holdsAtItsCap() ? ' capped' : '',
        $filter->isSilent() ? ' silent' : '',
        anAnnounceMomentSaid($filter->lastMatched()),
    );
}

function aHeldMatchSaid(AHeldMatch $held): string
{
    return match (true) {
        $held->isHeldForSomethingElse() => sprintf('held %s by %s for something', $held->release(), $held->filter()),
        $held->isCapped() => sprintf('held %s by %s at its cap', $held->release(), $held->filter()),
        default => sprintf('held %s by %s: %s did not answer: %s', $held->release(), $held->filter(), $held->destination(), $held->why()),
    };
}

/**
 * What a reload came to, as one line; none where none was asked.
 *
 * @return array<int, string>
 */
function aReloadSaid(WhatTheReloadCameTo $reloaded): array
{
    return $reloaded->either(
        loaded: static fn(int $filters): ArrayObject => new ArrayObject([sprintf('reloaded %d', $filters)]),
        unanswered: static fn(string $why): ArrayObject => new ArrayObject([sprintf('reload unanswered: %s', $why)]),
        notAsked: static fn(): ArrayObject => new ArrayObject([]),
        something: static fn(): ArrayObject => new ArrayObject(['reload something']),
    )->getArrayCopy();
}

/**
 * What a replay came to, as one line; none where none was asked.
 *
 * @return array<int, string>
 */
function aReplaySaid(WhatTheReplayCameTo $replayed): array
{
    return $replayed->either(
        caught: static fn(string $filter): ArrayObject => new ArrayObject([sprintf('replay caught by %s', $filter)]),
        uncaught: static fn(AFilterPassedOver ...$passedOver): ArrayObject => new ArrayObject([sprintf('replay uncaught [%s]', implode(',', array_map(static fn(AFilterPassedOver $filter): string => sprintf('%s: %s', $filter->filter(), $filter->why()), $passedOver)))]),
        unparsed: static fn(): ArrayObject => new ArrayObject(['replay unparsed']),
        unsupported: static fn(string $why): ArrayObject => new ArrayObject([sprintf('replay unsupported: %s', $why)]),
        unanswered: static fn(string $why): ArrayObject => new ArrayObject([sprintf('replay unanswered: %s', $why)]),
        notAsked: static fn(): ArrayObject => new ArrayObject([]),
        something: static fn(): ArrayObject => new ArrayObject(['replay something']),
    )->getArrayCopy();
}

/** @return list<string> */
function eachChannelFilterAndHeldMatchSaid(TheAnnounces $announces): array
{
    $said = [];

    foreach ($announces->channels() as $channel) {
        $said[] = sprintf('channel %s on %s for %s %s last %s', $channel->name(), $channel->network(), $channel->tracker(), $channel->stands()->value, anAnnounceMomentSaid($channel->lastLine()));
    }

    foreach ($announces->filters() as $filter) {
        $said[] = anAnnounceFilterSaid($filter);
    }

    foreach ($announces->held() as $held) {
        $said[] = aHeldMatchSaid($held);
    }

    return $said;
}

/** @return list<string> */
function eachDestinationSaid(TheAnnounces $announces): array
{
    $said = [];

    foreach ($announces->destinations() as $destination) {
        $said[] = sprintf('destination %s %s', $destination->name(), match (true) {
            $destination->stands()->isSaidInSomethingElse() => 'something',
            $destination->stands()->isTaken() => 'taken',
            default => sprintf('refused: %s', $destination->stands()->why()),
        });
    }

    return $said;
}

function theAnnouncesSaid(TheAnnounces $announces): string
{
    return implode(' | ', [
        sprintf('%s by %s', $announces->stands()->value, $announces->watcher()),
        sprintf('proof %s against %s why %s', $announces->proof()->says()->value, $announces->proof()->against(), $announces->proof()->why()),
        ...eachChannelFilterAndHeldMatchSaid($announces),
        sprintf('unparsed %d', $announces->unparsed()),
        ...eachDestinationSaid($announces),
        ...aReloadSaid($announces->reloaded()),
        ...aReplaySaid($announces->replayed()),
        $announces->wasRehearsed() ? 'rehearsed' : 'done',
    ]);
}

function everythingTheAnnouncesSay(WhatTheAnnouncesSay $says): string
{
    return $says->either(
        said: static fn(TheAnnounces $announces): TheWordCarriedOut => new TheWordCarriedOut(theAnnouncesSaid($announces)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** @param WhatBecameOfTheWork<TheAnnounces> $became */
function whatTheAnnounceWorkCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(TheAnnounces $announces): TheWordCarriedOut => new TheWordCarriedOut(theAnnouncesSaid($announces)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s', $why->summary())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with the watcher, each channel, filter, held match and destination, and what a reload and a replay came to, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces()));
    $said = [];

    foreach (everyWayOfAskingAboutTheAnnounces($answered) as $which => $make) {
        $said[$which] = everythingTheAnnouncesSay($make()->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'degraded by autobrr',
            'proof unproven against a test filter why no known line has been replayed yet',
            sprintf('channel #ipt-announce on irc.example.org for ipt connected last %d', WHEN_THE_LAST_LINE_CAME),
            'channel #tl-announce on irc.example.net for tl disconnected last never',
            sprintf('filter films-1080p to qbittorrent grabs 3 cap 3/86400s capped last %d', WHEN_THE_FILTER_LAST_MATCHED),
            'filter series disabled to qbittorrent grabs 0 cap none silent last never',
            'held Sintel.2010.1080p.BluRay by films-1080p at its cap',
            'held Tears.of.Steel.S01E01 by series: qbittorrent did not answer: it timed out',
            'unparsed 2',
            'destination qbittorrent taken',
            'destination deluge refused: the key expired',
            'reloaded 2',
            'replay uncaught [films-1080p: the size is over its limit,series: it is disabled]',
            'done',
        ]));
});

it('reads every way a replay can go and a reload left unanswered', function (array $replayed, string $said): void {
    /** @var array<string, mixed> $replayed */
    $answered = whatAStackSaysOfItsAnnounces(['reloaded' => ['state' => 'unanswered', 'why' => 'the watcher is restarting'], 'replayed' => $replayed]);
    $read = everythingTheAnnouncesSay(announceWatchersAnswering(MockResponse::make((string) json_encode($answered)))->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret')));

    expect($read)->toContain('reload unanswered: the watcher is restarting')
        ->and($read)->toContain($said);
})->with([
    'caught' => [['state' => 'caught', 'filter' => 'films-1080p'], 'replay caught by films-1080p'],
    'unparsed' => [['state' => 'unparsed'], 'replay unparsed'],
    'unsupported' => [['state' => 'unsupported', 'why' => 'this watcher cannot replay'], 'replay unsupported: this watcher cannot replay'],
    'unanswered' => [['state' => 'unanswered', 'why' => 'it timed out'], 'replay unanswered: it timed out'],
]);

it('reads every word this app has no word for as something, with the rest of the announces as the stack gave them', function (): void {
    $answered = whatAStackSaysOfItsAnnounces([
        'state' => 'from-a-newer-stack',
        'channels' => [['network' => 'irc.example.org', 'name' => '#ipt-announce', 'tracker' => 'ipt', 'state' => 'from-a-newer-stack', 'last_line' => WHEN_THE_LAST_LINE_CAME]],
        'held' => [['filter' => 'films-1080p', 'release' => 'Sintel.2010.1080p.BluRay', 'because' => ['state' => 'from-a-newer-stack']]],
        'destinations' => [['name' => 'qbittorrent', 'credential' => ['state' => 'from-a-newer-stack']], ['name' => 'deluge', 'credential' => ['state' => 'halted', 'why' => 'the key expired']]],
        'reloaded' => ['state' => 'from-a-newer-stack'],
        'replayed' => ['state' => 'from-a-newer-stack'],
    ]);

    expect(everythingTheAnnouncesSay(announceWatchersAnswering(MockResponse::make((string) json_encode($answered)))->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))
        ->toBe(implode(' | ', [
            'something by autobrr',
            'proof unproven against a test filter why no known line has been replayed yet',
            sprintf('channel #ipt-announce on irc.example.org for ipt something last %d', WHEN_THE_LAST_LINE_CAME),
            sprintf('filter films-1080p to qbittorrent grabs 3 cap 3/86400s capped last %d', WHEN_THE_FILTER_LAST_MATCHED),
            'filter series disabled to qbittorrent grabs 0 cap none silent last never',
            'held Sintel.2010.1080p.BluRay by films-1080p for something',
            'unparsed 2',
            'destination qbittorrent something',
            'destination deluge something',
            'reload something',
            'replay something',
            'done',
        ]));
});

it('reads a watcher with no channel, filter, held match or destination, and nothing reloaded or replayed', function (): void {
    $answered = whatAStackSaysOfItsAnnounces(['state' => 'disconnected', 'channels' => [], 'filters' => [], 'held' => [], 'unparsed' => 0, 'destinations' => [], 'reloaded' => null], leftOut: ['replayed']);

    expect(everythingTheAnnouncesSay(announceWatchersAnswering(MockResponse::make((string) json_encode($answered)))->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))
        ->toBe('disconnected by autobrr | proof unproven against a test filter why no known line has been replayed yet | unparsed 0 | done');
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingAboutTheAnnounces($answered, $why) as $which => $make) {
            expect(everythingTheAnnouncesSay($make()->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses announces it cannot read, rather than drawing a grab it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingTheAnnouncesSay(announceWatchersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces($with, $leftOut))))->announces(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'no watcher' => [[], ['watcher']],
    'no proof' => [[], ['proof']],
    'no channels' => [[], ['channels']],
    'no filters' => [[], ['filters']],
    'no held' => [[], ['held']],
    'no unparsed count' => [[], ['unparsed']],
    'a negative unparsed count' => [['unparsed' => -1], []],
    'no destinations' => [[], ['destinations']],
    'no rehearsed' => [[], ['rehearsed']],
    'a channel that is not an object' => [['channels' => ['#ipt']], []],
    'a channel with no tracker' => [['channels' => [['network' => 'n', 'name' => 'c', 'state' => 'connected']]], []],
    'a channel whose last line is before the epoch' => [['channels' => [['network' => 'n', 'name' => 'c', 'tracker' => 't', 'state' => 'connected', 'last_line' => -1]]], []],
    'a filter that is not an object' => [['filters' => ['films']], []],
    'a filter not saying whether it is enabled' => [['filters' => [['name' => 'f', 'destination' => 'd', 'grabs' => 0, 'capped' => false, 'silent' => false]]], []],
    'a filter with no destination' => [['filters' => [['name' => 'f', 'enabled' => true, 'grabs' => 0, 'capped' => false, 'silent' => false]]], []],
    'a filter cap with no window' => [['filters' => [['name' => 'f', 'enabled' => true, 'destination' => 'd', 'grabs' => 0, 'cap' => ['grabs' => 1], 'capped' => false, 'silent' => false]]], []],
    'a held match that is not an object' => [['held' => ['Sintel']], []],
    'a held match with no release' => [['held' => [['filter' => 'f', 'because' => ['state' => 'capped']]]], []],
    'an unanswered hold with no destination' => [['held' => [['filter' => 'f', 'release' => 'r', 'because' => ['state' => 'unanswered', 'why' => 'x']]]], []],
    'a destination with no credential' => [['destinations' => [['name' => 'qbittorrent']]], []],
    'a loaded reload with no count' => [['reloaded' => ['state' => 'loaded']], []],
    'a caught replay with no filter' => [['replayed' => ['state' => 'caught']], []],
    'an uncaught replay with a filter passed over that is not an object' => [['replayed' => ['state' => 'uncaught', 'filters' => ['films']]], []],
]);

it('reloads and replays through actions answered at once, and runs the proof as a job', function (): void {
    $fake = AStackThatWatchesAnnounces::with(theSameAnnounces())->working(WhatBecameOfTheWork::answered(theSameAnnounces()), WhatBecameOfTheWork::noOutcome());
    $answeredAtOnce = MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces()));
    $asked = [
        'reload' => [static fn(GrabbingFromAnnounces $announcing): WhatBecameOfTheWork => $announcing->reload(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret')), '/api/actions/announce-reload', []],
        'replay through every filter' => [static fn(GrabbingFromAnnounces $announcing): WhatBecameOfTheWork => $announcing->replay(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'), ALineToReplay::throughEvery('New Torrent: Sintel', 'ipt')), '/api/actions/announce-replay', ['line' => 'New Torrent: Sintel', 'tracker' => 'ipt', 'filter' => null]],
        'replay through one filter' => [static fn(GrabbingFromAnnounces $announcing): WhatBecameOfTheWork => $announcing->replay(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'), ALineToReplay::through('New Torrent: Sintel', 'ipt', 'films-1080p')), '/api/actions/announce-replay', ['line' => 'New Torrent: Sintel', 'tracker' => 'ipt', 'filter' => 'films-1080p']],
    ];

    foreach ($asked as $which => [$asking, $to, $body]) {
        $said = whatTheAnnounceWorkCameTo($asking(announceWatchersAnswering($answeredAtOnce)));
        $sent = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

        expect($said)->toBe(whatTheAnnounceWorkCameTo($asking($fake)), $which)
            ->and($said)->toBe(theAnnouncesSaid(theSameAnnounces()), $which)
            ->and($sent->getRequest()->resolveEndpoint())->toBe($to, $which)
            ->and($sent->body()?->all() ?? [])->toBe($body, $which)
            ->and($sent->headers()->get('Idempotency-Key'))->toMatch('/\S/');
    }

    $proving = announceWatchersAnswering(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'announce-prove', 'job' => AStackThatWatchesAnnounces::THE_WORK]]), 202));

    expect(whatTheAnnounceWorkCameTo($proving->prove(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatWatchesAnnounces::THE_WORK))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/actions/announce-prove')
        ->and(whatTheAnnounceWorkCameTo(AStackThatWatchesAnnounces::with(theSameAnnounces())->prove(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatWatchesAnnounces::THE_WORK))
        ->and($fake->asked())->toBe(['reload', 'replay New Torrent: Sintel on ipt through every filter', 'replay New Torrent: Sintel on ipt through films-1080p']);
});

it('reads what a proof came to once its job answers, says one still going is underway, and one the stack no longer has is ended', function (): void {
    $follow = static fn(MockResponse $answered): string => whatTheAnnounceWorkCameTo(announceWatchersAnswering($answered)->whatBecameOf(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'), Job::named('a-job')));

    expect($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces()))))->toBe(theAnnouncesSaid(theSameAnnounces()))
        ->and($follow(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'announce-prove', 'job' => 'a-job', 'state' => 'running']]), 202)))->toBe('following a-job')
        ->and($follow(MockResponse::make('{"error":"no such job"}', 404)))->toBe('ended')
        ->and($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces(['state' => 3])))))->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('reads a refusal of a replay as the stack\'s own sentence, and an unreadable answer to a reload as one it could not read', function (): void {
    $refused = MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'HOST-7',
        'severity' => 'error',
        'state' => 'guided',
        'summary' => 'no filter is called that',
        'meaning' => 'The watcher has loaded no filter by that name, so the line was not decided.',
        'remedies' => [['action' => 'Reload the filters', 'detail' => 'lemonfiber act announce-reload']],
    ]]), 404);

    expect(whatTheAnnounceWorkCameTo(announceWatchersAnswering($refused)->replay(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'), ALineToReplay::through('a line', 'ipt', 'gone'))))
        ->toBe('refused: no filter is called that')
        ->and(whatTheAnnounceWorkCameTo(announceWatchersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsAnnounces(['state' => 3]))))->reload(aStackWatchingAnnounces(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('AnnounceEnvelope', whatAStackSaysOfItsAnnounces()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('AnnounceEnvelope', whatAStackSaysOfItsAnnounces(['state' => 'disconnected', 'channels' => [], 'filters' => [], 'held' => [], 'unparsed' => 0, 'destinations' => [], 'reloaded' => null], leftOut: ['replayed'])))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
