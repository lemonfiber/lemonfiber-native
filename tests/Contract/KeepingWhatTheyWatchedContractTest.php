<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\APlayTheyWatched;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowFarTheyGot;
use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KeepingWhatTheyWatched;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePlaysTheyWatched;
use Modules\Kernel\Api\WhatTheirHistorySays;
use Modules\Kernel\Api\WhatTheyWatched;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\Whose;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\ViewingHistories;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatKeepsWhatTheyWatched;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** Where the member's history begins in these tests. */
const WHERE_THEIR_HISTORY_BEGINS = 1_790_000_000;

/** When the newest play in these tests was watched. */
const WHEN_THEY_LAST_WATCHED = 1_795_560_000;

function aStackKeepingWhatTheyWatched(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: a kept history with an episode part watched, a film finished and one the server gave no figure for. */
function theSameWatched(): WhatTheyWatched
{
    return WhatTheyWatched::answered(
        HowTheirHistoryIsKept::Kept,
        WhenItSays::at(Instant::atEpochSeconds(WHERE_THEIR_HISTORY_BEGINS)),
        ThePlaysTheyWatched::these(
            APlayTheyWatched::ofANumberedEpisode('The Long Night', 'Spring Tide', 2, 5, Instant::atEpochSeconds(WHEN_THEY_LAST_WATCHED), HowFarTheyGot::partly(40)),
            APlayTheyWatched::of('Sintel', Medium::Film, Instant::atEpochSeconds(WHEN_THEY_LAST_WATCHED - 86_400), HowFarTheyGot::finished()),
            APlayTheyWatched::of('Tears of Steel', Medium::Film, Instant::atEpochSeconds(WHEN_THEY_LAST_WATCHED - 172_800), HowFarTheyGot::unknown()),
        ),
        rehearsed: false,
    );
}

/**
 * The `viewing-history` envelope a stack answers with, matching {@see theSameWatched()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysTheyWatched(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'kept',
        'begins' => WHERE_THEIR_HISTORY_BEGINS,
        'plays' => [
            ['title' => 'The Long Night', 'medium' => 'episode', 'series' => 'Spring Tide', 'episode' => ['season' => 2, 'number' => 5], 'watched' => WHEN_THEY_LAST_WATCHED, 'completion' => ['state' => 'partly', 'percent' => 40]],
            ['title' => 'Sintel', 'medium' => 'film', 'watched' => WHEN_THEY_LAST_WATCHED - 86_400, 'completion' => ['state' => 'finished']],
            ['title' => 'Tears of Steel', 'medium' => 'film', 'series' => null, 'episode' => null, 'watched' => WHEN_THEY_LAST_WATCHED - 172_800, 'completion' => ['state' => 'unknown']],
        ],
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'viewing-history', 'data' => $data];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): KeepingWhatTheyWatched>
 */
function everyWayOfAskingWhatTheyWatched(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): KeepingWhatTheyWatched => $why instanceof Obstacle
            ? AStackThatKeepsWhatTheyWatched::met($why)
            : AStackThatKeepsWhatTheyWatched::with(theSameWatched()),
        'the adapter' => static fn(): KeepingWhatTheyWatched => viewingHistoriesAnswering($answered),
    ];
}

function viewingHistoriesAnswering(MockResponse ...$answered): ViewingHistories
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new ViewingHistories(new PinnedClients(), SequencedEntropy::counting());
}

function aPlayTheyWatchedSaid(APlayTheyWatched $play): string
{
    $placed = $play->medium() === Medium::Episode
        ? sprintf(' of %s %s', $play->series(), $play->placed(
            unnumbered: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unnumbered'),
            alone: static fn(int $episode): TheWordCarriedOut => new TheWordCarriedOut(sprintf('e%d', $episode)),
            numbered: static fn(int $season, int $episode): TheWordCarriedOut => new TheWordCarriedOut(sprintf('s%de%d', $season, $episode)),
        )->said)
        : '';

    return sprintf('%s %s%s at %d, %s', $play->medium()->value, $play->title(), $placed, $play->watched()->epochSeconds(), $play->got()->either(
        finished: static fn(): TheWordCarriedOut => new TheWordCarriedOut('finished'),
        partly: static fn(int $percent): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%d%%', $percent)),
        unknown: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unknown'),
    )->said);
}

function aWatchedSaid(WhatTheyWatched $watched): string
{
    $said = [sprintf('%s from %s', $watched->kept()->value, $watched->begins()->either(
        at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
        unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing'),
    )->said)];

    foreach ($watched->plays() as $play) {
        $said[] = aPlayTheyWatchedSaid($play);
    }

    $said[] = $watched->wasRehearsed() ? 'rehearsed' : 'done';

    return implode(' | ', $said);
}

function everythingTheirHistorySays(WhatTheirHistorySays $says): string
{
    return $says->either(
        said: static fn(WhatTheyWatched $watched): TheWordCarriedOut => new TheWordCarriedOut(aWatchedSaid($watched)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with where it begins and each play, newest first, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysTheyWatched()));
    $said = [];

    foreach (everyWayOfAskingWhatTheyWatched($answered) as $which => $make) {
        $said[$which] = everythingTheirHistorySays($make()->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            sprintf('kept from %d', WHERE_THEIR_HISTORY_BEGINS),
            sprintf('episode The Long Night of Spring Tide s2e5 at %d, 40%%', WHEN_THEY_LAST_WATCHED),
            sprintf('film Sintel at %d, finished', WHEN_THEY_LAST_WATCHED - 86_400),
            sprintf('film Tears of Steel at %d, unknown', WHEN_THEY_LAST_WATCHED - 172_800),
            'done',
        ]));
});

it('asks as the member it reads for, and asks for nobody where the operator reads', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysTheyWatched()));
    viewingHistoriesAnswering($answered)->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'));
    $asMember = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();
    viewingHistoriesAnswering($answered)->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $asOperator = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

    expect($asMember->getRequest()->resolveEndpoint())->toBe('/api/watched')
        ->and($asMember->query()->all())->toBe(['member' => 'ana'])
        ->and($asOperator->query()->all())->toBe([]);
});

it('reads a history turned off or hidden, which lists nothing and may not say where it begins', function (): void {
    foreach ([HowTheirHistoryIsKept::Off, HowTheirHistoryIsKept::Hidden] as $kept) {
        $answered = whatAStackSaysTheyWatched(['state' => $kept->value, 'plays' => []], leftOut: ['begins']);

        expect(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make((string) json_encode($answered)))->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'))))
            ->toBe(sprintf('%s from nothing | done', $kept->value));
    }
});

it('reads an episode the server numbered in no season, one it did not number, and one of no series, as itself', function (): void {
    $answered = whatAStackSaysTheyWatched(['plays' => [
        ['title' => 'Interlude', 'medium' => 'episode', 'series' => 'Spring Tide', 'episode' => ['season' => null, 'number' => 3], 'watched' => 3, 'completion' => ['state' => 'finished']],
        ['title' => 'Pilot', 'medium' => 'episode', 'series' => 'Spring Tide', 'watched' => 1, 'completion' => ['state' => 'finished']],
        ['title' => 'Stray', 'medium' => 'episode', 'watched' => 2, 'completion' => ['state' => 'finished']],
    ]]);

    expect(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make((string) json_encode($answered)))->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'))))
        ->toBe(sprintf('kept from %d | episode Interlude of Spring Tide e3 at 3, finished | episode Pilot of Spring Tide unnumbered at 1, finished | episode Stray of  unnumbered at 2, finished | done', WHERE_THEIR_HISTORY_BEGINS));
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingWhatTheyWatched($answered, $why) as $which => $make) {
            expect(everythingTheirHistorySays($make()->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses a history it cannot read, rather than drawing a play it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make((string) json_encode(whatAStackSaysTheyWatched($with, $leftOut))))->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'no state' => [[], ['state']],
    'a beginning that is not a moment' => [['begins' => 'long ago'], []],
    'no plays' => [[], ['plays']],
    'no rehearsed' => [[], ['rehearsed']],
    'a play that is not an object' => [['plays' => ['Sintel']], []],
    'a play with no title' => [['plays' => [['medium' => 'film', 'watched' => 1, 'completion' => ['state' => 'finished']]]], []],
    'a play with no moment' => [['plays' => [['title' => 'Sintel', 'medium' => 'film', 'completion' => ['state' => 'finished']]]], []],
    'a play with no completion' => [['plays' => [['title' => 'Sintel', 'medium' => 'film', 'watched' => 1]]], []],
    'a part watched with no figure' => [['plays' => [['title' => 'Sintel', 'medium' => 'film', 'watched' => 1, 'completion' => ['state' => 'partly']]]], []],
    'an episode placed by something that is not an object' => [['plays' => [['title' => 'Pilot', 'medium' => 'episode', 'series' => 'Spring Tide', 'episode' => 'S1E1', 'watched' => 1, 'completion' => ['state' => 'finished']]]], []],
]);

it('reads a state, a medium or a completion this app has no word for as such, and the rest of the history beside it', function (array $with, string $said): void {
    /** @var array<string, mixed> $with */
    expect(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make((string) json_encode(whatAStackSaysTheyWatched($with))))->watched(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'), Whose::member('ana'))))
        ->toBe($said);
})->with([
    'a state' => [['state' => 'from-a-newer-stack'], 'something from 1790000000 | episode The Long Night of Spring Tide s2e5 at 1795560000, 40% | film Sintel at 1795473600, finished | film Tears of Steel at 1795387200, unknown | done'],
    'a medium' => [['plays' => [['title' => 'Sintel', 'medium' => 'from-a-newer-stack', 'watched' => 1, 'completion' => ['state' => 'finished']], ['title' => 'Tears of Steel', 'medium' => 'film', 'watched' => 2, 'completion' => ['state' => 'finished']]]], 'kept from 1790000000 | something Sintel at 1, finished | film Tears of Steel at 2, finished | done'],
    'a completion' => [['plays' => [['title' => 'Sintel', 'medium' => 'film', 'watched' => 1, 'completion' => ['state' => 'from-a-newer-stack']], ['title' => 'Tears of Steel', 'medium' => 'film', 'watched' => 2, 'completion' => ['state' => 'finished']]]], 'kept from 1790000000 | film Sintel at 1, unknown | film Tears of Steel at 2, finished | done'],
]);

it('hides their history and shows it again through the action, reading what the stack answered', function (): void {
    $hidden = whatAStackSaysTheyWatched(['state' => 'hidden', 'plays' => []], leftOut: ['begins']);
    $asked = [
        'hide' => [static fn(KeepingWhatTheyWatched $keeping): WhatTheirHistorySays => $keeping->hide(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret')), true, 'hidden from nothing | done'],
        'show again' => [static fn(KeepingWhatTheyWatched $keeping): WhatTheirHistorySays => $keeping->showAgain(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret')), false, aWatchedSaid(theSameWatched())],
    ];

    foreach ($asked as $which => [$asking, $hiddenAsked, $expected]) {
        $answer = $hiddenAsked ? $hidden : whatAStackSaysTheyWatched();
        $said = everythingTheirHistorySays($asking(viewingHistoriesAnswering(MockResponse::make((string) json_encode($answer)))));
        $sent = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

        expect($said)->toBe($expected, $which)
            ->and($sent->getRequest()->resolveEndpoint())->toBe('/api/actions/watched-hide', $which)
            ->and($sent->body()?->all() ?? [])->toBe(['hidden' => $hiddenAsked], $which)
            ->and($sent->headers()->get('Idempotency-Key'))->toMatch('/\S/');
    }

    $fake = AStackThatKeepsWhatTheyWatched::with(theSameWatched())->acting(WhatTheyWatched::answered(HowTheirHistoryIsKept::Hidden, WhenItSays::unsaid(), ThePlaysTheyWatched::these(), rehearsed: false));

    expect(everythingTheirHistorySays($fake->hide(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'))))->toBe('hidden from nothing | done')
        ->and(everythingTheirHistorySays($fake->showAgain(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'))))->toBe('hidden from nothing | done')
        ->and($fake->asked())->toBe(['hide', 'show again']);
});

it('reads a hiding the stack did not answer, or answered with something it cannot read, as what stood in the way', function (): void {
    expect(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make('{"error":"gone"}', 500))->hide(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::StackDidNotAnswer->value)
        ->and(everythingTheirHistorySays(viewingHistoriesAnswering(MockResponse::make((string) json_encode(whatAStackSaysTheyWatched([], ['state']))))->showAgain(aStackKeepingWhatTheyWatched(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('ViewingHistoryEnvelope', whatAStackSaysTheyWatched()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('ViewingHistoryEnvelope', whatAStackSaysTheyWatched(['state' => 'hidden', 'plays' => []], leftOut: ['begins'])))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
