<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowTheWalkthroughIsGoing;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWalkOnOffer;
use Modules\Kernel\Api\WalkingThrough;
use Modules\Kernel\Api\WhatTheStackWouldWalk;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Modules\Sdk\Api\Guides;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatWalksThrough;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

function aStackWithAWalkOnOffer(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('o', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
}

/**
 * The `walkthrough-offer` envelope a stack answers with.
 *
 * @param  array<mixed>         $data
 * @return array<string, mixed>
 */
function whatAStackSaysItWouldWalk(array $data): array
{
    return ['api_version' => 1, 'kind' => 'walkthrough-offer', 'data' => $data];
}

/** The offer, as a word: the walk's, the reason's, or what stood in the way. */
function whatTheOfferSaid(WhatTheStackWouldWalk $answer): string
{
    return $answer->either(
        told: static fn(TheWalkOnOffer $offer): TheWordCarriedOut => $offer->either(
            walking: static fn(WhichWalk $walk): TheWordCarriedOut => new TheWordCarriedOut(sprintf('walk %s', $walk->value)),
            stopping: static fn(WhyTheWalkthroughStopped $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('stop %s', $why->value)),
        ),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

function guidesAnsweringTheOffer(MockResponse $answered): Guides
{
    MockClient::destroyGlobal();
    MockClient::global([$answered]);

    return new Guides(new PinnedClients(), SequencedEntropy::counting());
}

/**
 * Both ways of asking, each set up to give the same answer.
 *
 * @return array<string, Closure(): WalkingThrough>
 */
function everyWayOfAskingTheOffer(MockResponse $answered, WhatTheStackWouldWalk $faked): array
{
    return [
        'the fake' => static fn(): WalkingThrough => AStackThatWalksThrough::whichWalked(HowTheWalkthroughIsGoing::stillRunning())->offering($faked),
        'the adapter' => static fn(): WalkingThrough => guidesAnsweringTheOffer($answered),
    ];
}

it('comes away with the walk the stack would give, or the reason a walk would stop at first', function (array $data, TheWalkOnOffer $offer, string $said): void {
    foreach (everyWayOfAskingTheOffer(MockResponse::make((string) json_encode(whatAStackSaysItWouldWalk($data))), WhatTheStackWouldWalk::told($offer)) as $which => $make) {
        expect(whatTheOfferSaid($make()->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'))))->toBe($said, $which);
    }
})->with([
    'the whole road' => [['offer' => 'pipeline'], TheWalkOnOffer::walking(WhichWalk::Pipeline), 'walk pipeline'],
    'media already on disk' => [['offer' => 'library-only'], TheWalkOnOffer::walking(WhichWalk::LibraryOnly), 'walk library-only'],
    'no indexer to search' => [['not' => 'no-indexers'], TheWalkOnOffer::stoppingAt(WhyTheWalkthroughStopped::NoIndexers), 'stop no-indexers'],
    'no media server' => [['not' => 'no-media-server'], TheWalkOnOffer::stoppingAt(WhyTheWalkthroughStopped::NoMediaServer), 'stop no-media-server'],
]);

it('asks for the offer where the stack serves it, and starts nothing', function (): void {
    guidesAnsweringTheOffer(MockResponse::make((string) json_encode(whatAStackSaysItWouldWalk(['offer' => 'pipeline']))))
        ->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'));

    $sent = MockClient::global()->getRecordedResponses();

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/walkthrough/offer')
        ->and($sent[0]->getPendingRequest()->getMethod()->value)->toBe('GET');
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingTheOffer($answered, WhatTheStackWouldWalk::refused($why)) as $which => $make) {
            expect(whatTheOfferSaid($make()->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'))))
                ->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }

    expect(whatTheOfferSaid(AStackThatWalksThrough::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::StackDidNotAnswer->value);
});

it('reads a walk or a reason this app has no word for as one', function (array $data, string $said): void {
    expect(whatTheOfferSaid(guidesAnsweringTheOffer(MockResponse::make((string) json_encode(whatAStackSaysItWouldWalk($data))))
        ->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'))))
        ->toBe($said);
})->with([
    'a walk' => [['offer' => 'stroll'], 'walk something'],
    'a reason' => [['not' => 'tired'], 'stop something'],
]);

it('refuses an offer it cannot read, rather than offering a walk the stack did not name', function (array $data): void {
    expect(whatTheOfferSaid(guidesAnsweringTheOffer(MockResponse::make((string) json_encode(whatAStackSaysItWouldWalk($data))))
        ->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'neither' => [[]],
    'both' => [['offer' => 'pipeline', 'not' => 'no-indexers']],
    'a walk that is not text' => [['offer' => 7]],
]);

it('stands in for a stack with what the contract accepts', function (array $data): void {
    expect(WhatTheContractAccepts::complaintsAbout('WalkthroughOfferEnvelope', whatAStackSaysItWouldWalk($data)))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
})->with([
    'a walk' => [['offer' => 'library-only']],
    'a reason' => [['not' => 'no-indexers']],
]);

it('the fake says how often it was asked', function (): void {
    $walking = AStackThatWalksThrough::whichWalked(HowTheWalkthroughIsGoing::stillRunning());
    $walking->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'));
    $walking->walkOnOffer(aStackWithAWalkOnOffer(), Session::of('a-session-not-a-secret'));

    expect($walking->offersAsked())->toBe(2)
        ->and($walking->walked())->toBe([]);
});
