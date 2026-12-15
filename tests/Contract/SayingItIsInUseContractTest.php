<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowSayingItIsInUseWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SayingItIsInUse;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\Speakers;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Tests\Support\Fakes\AHouseThatHearsItIsInUse;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** The first moment of the day after 2026-12-31, which a renewal lasting until that day lapses at. */
const A_RENEWAL_LAPSES_AT = 1_798_761_600;

/** The house a member's app says it is in use on. */
function aHouseTheAppIsInUseOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('Home'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/**
 * What the core answers the app saying it is in use with, changed where a case says.
 *
 * @param  array<mixed> $changed
 * @return array<string, mixed>
 */
function whatTheCoreSaidOfTheAppInUse(array $changed = []): array
{
    return ['api_version' => 1, 'kind' => 'renewed', 'data' => ['lasts_until' => '2026-12-31', 'member' => 'ada', 'rehearsed' => false, ...$changed]];
}

/**
 * What the core refuses the app saying it is in use with, where a session is the operator's.
 *
 * @return array<string, mixed>
 */
function aRefusalOfTheAppInUse(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'PLAY-23', 'severity' => 'warning', 'state' => 'actionable',
        'summary' => 'Only a member\'s own app says it is in use.', 'meaning' => 'No grant was renewed.',
        'remedies' => [['action' => 'Sign in as a member of the household']],
    ]];
}

/** The adapter, answered with these responses in order. */
function aSpeakerAnswered(MockResponse ...$answered): SayingItIsInUse
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new Speakers(new PinnedClients(), SequencedEntropy::counting());
}

/** What saying the app is in use came to, as a line. */
function sayingTheAppIsInUse(SayingItIsInUse $saying): string
{
    return $saying->spoke(aHouseTheAppIsInUseOn(), Session::of('a-session-not-a-secret'))->either(
        renewed: static fn(Instant $lapsesAt): TheWordCarriedOut => new TheWordCarriedOut((string) $lapsesAt->epochSeconds()),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->name),
    )->said;
}

it('reads when the renewed grant lapses: as the day after the last one it holds begins', function (): void {
    $fake = AHouseThatHearsItIsInUse::answering(HowSayingItIsInUseWent::renewed(Instant::atEpochSeconds(A_RENEWAL_LAPSES_AT)));
    $adapter = aSpeakerAnswered(MockResponse::make((string) json_encode(whatTheCoreSaidOfTheAppInUse())));

    foreach (['the fake' => $fake, 'the adapter' => $adapter] as $which => $saying) {
        expect(sayingTheAppIsInUse($saying))->toBe((string) A_RENEWAL_LAPSES_AT, $which);
    }
});

it('says it to the action with nothing in the body, under a key of its own each time', function (): void {
    $speakers = aSpeakerAnswered(
        MockResponse::make((string) json_encode(whatTheCoreSaidOfTheAppInUse())),
        MockResponse::make((string) json_encode(whatTheCoreSaidOfTheAppInUse())),
    );

    sayingTheAppIsInUse($speakers);
    sayingTheAppIsInUse($speakers);

    [$first, $again] = array_map(
        static fn(Response $recorded): array => [
            'to' => $recorded->getPendingRequest()->getRequest()->resolveEndpoint(),
            'body' => $recorded->getPendingRequest()->body()?->all(),
            'key' => $recorded->getPendingRequest()->headers()->get('Idempotency-Key'),
        ],
        MockClient::global()->getRecordedResponses(),
    );

    expect($first['to'])->toBe('/api/actions/spoke')
        ->and($first['body'])->toBeIn([[], null])
        ->and($first['key'])->not->toBeEmpty()
        ->and($first['key'])->not->toBe($again['key']);
});

it('comes away with the obstacle, in the core\'s words where it gave any, where the core renewed nothing', function (): void {
    $went = aSpeakerAnswered(MockResponse::make((string) json_encode(aRefusalOfTheAppInUse()), 403))
        ->spoke(aHouseTheAppIsInUseOn(), Session::of('a-session-not-a-secret'));

    expect($went->either(
        renewed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('renewed'),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->whatTheHouseholdWasTold()->sentence()),
    )->said)->toBe('Only a member\'s own app says it is in use.');

    foreach ([[MockResponse::make('{"error":"no"}', 401), KindOfObstacle::CredentialWasRefused], [MockResponse::make('not json at all'), KindOfObstacle::AnswerCouldNotBeRead]] as [$answered, $kind]) {
        expect(sayingTheAppIsInUse(aSpeakerAnswered($answered)))->toBe($kind->name);
    }
});

it('an answer this app cannot read is an answer it could not read, never a grant renewed', function (array $changed): void {
    expect(sayingTheAppIsInUse(aSpeakerAnswered(MockResponse::make((string) json_encode(whatTheCoreSaidOfTheAppInUse($changed))))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
})->with([
    'no last day' => [['lasts_until' => null]],
    'a number where a day belongs' => [['lasts_until' => 20_261_231]],
    'words where a day belongs' => [['lasts_until' => 'next month']],
    'a day that is not one' => [['lasts_until' => '2026-02-30']],
]);

it('an envelope with no payload is one it could not read', function (): void {
    expect(sayingTheAppIsInUse(aSpeakerAnswered(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'renewed', 'data' => 'renewed'])))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('RenewedEnvelope', whatTheCoreSaidOfTheAppInUse()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aRefusalOfTheAppInUse()))
        ->toBe([], "The refusal this suite stands in for a stack with is not one a stack would send.\n");
});
