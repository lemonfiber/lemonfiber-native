<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowFlaggingASubtitleWent;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatCameOfTheFlag;
use Modules\Sdk\Api\Flaggers;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Tests\Support\Fakes\AHouseThatTakesFlags;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** The house a member flags a subtitle in. */
function aHouseToSendAFlagTo(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('Home'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/**
 * What the core answers a flag with, changed where a case says.
 *
 * @param  array<mixed> $changed
 * @return array<string, mixed>
 */
function whatTheCoreSaidOfTheFlag(array $changed = []): array
{
    return ['api_version' => 1, 'kind' => 'subtitle-flag', 'data' => ['flagged' => 'looking', 'id' => '0123456789abcdef0123456789abcdef', 'language' => 'English', 'rehearsed' => false, ...$changed]];
}

/**
 * What the core refuses a flag with where it cannot act on it.
 *
 * @return array<string, mixed>
 */
function aRefusalOfTheFlag(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'PLAY-21', 'severity' => 'error', 'state' => 'actionable',
        'summary' => 'That subtitle can\'t be flagged right now.', 'meaning' => 'The subtitle was not flagged.',
        'remedies' => [['action' => 'Try again later, and tell whoever runs the house if it keeps happening.']],
    ]];
}

/** The adapter, answered with these responses in order. */
function aFlaggerAnswered(MockResponse ...$answered): FlaggingASubtitle
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new Flaggers(new PinnedClients(), SequencedEntropy::counting());
}

/** What flagging the English subtitle on this title came to, as a line. */
function flaggingTheSubtitle(FlaggingASubtitle $flagging, string $title = '0123456789abcdef0123456789abcdef'): string
{
    return $flagging->flag(aHouseToSendAFlagTo(), Session::of('a-session-not-a-secret'), HoldingId::called($title), Language::English)->either(
        answered: static fn(WhatCameOfTheFlag $came): TheWordCarriedOut => new TheWordCarriedOut($came->value),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->name),
    )->said;
}

it('reads what came of the flag, either way', function (): void {
    foreach (WhatCameOfTheFlag::cases() as $came) {
        $fake = AHouseThatTakesFlags::answering(HowFlaggingASubtitleWent::answered($came));
        $adapter = aFlaggerAnswered(MockResponse::make((string) json_encode(whatTheCoreSaidOfTheFlag(['flagged' => $came->value]))));

        foreach (['the fake' => $fake, 'the adapter' => $adapter] as $which => $flagging) {
            expect(flaggingTheSubtitle($flagging))->toBe($came->value, $which);
        }
    }
});

it('sends the title by the shelf\'s id and the language by the name the house gives it, to the action under a key of its own, and nobody by name', function (): void {
    $flaggers = aFlaggerAnswered(
        MockResponse::make((string) json_encode(whatTheCoreSaidOfTheFlag())),
        MockResponse::make((string) json_encode(whatTheCoreSaidOfTheFlag())),
    );

    flaggingTheSubtitle($flaggers);
    flaggingTheSubtitle($flaggers);

    [$first, $again] = array_map(
        static fn(Response $recorded): array => [
            'to' => $recorded->getPendingRequest()->getRequest()->resolveEndpoint(),
            'body' => $recorded->getPendingRequest()->body()?->all(),
            'key' => $recorded->getPendingRequest()->headers()->get('Idempotency-Key'),
        ],
        MockClient::global()->getRecordedResponses(),
    );

    expect($first['to'])->toBe('/api/actions/subtitle-flag')
        ->and($first['body'])->toBe(['language' => 'English', 'name' => null, 'id' => '0123456789abcdef0123456789abcdef'])
        ->and($first['key'])->not->toBeEmpty()
        ->and($first['key'])->not->toBe($again['key']);
});

it('comes away with the obstacle, in the core\'s words where it gave any, where the core would not take the flag', function (): void {
    $went = aFlaggerAnswered(MockResponse::make((string) json_encode(aRefusalOfTheFlag()), 409))
        ->flag(aHouseToSendAFlagTo(), Session::of('a-session-not-a-secret'), HoldingId::called('0123456789abcdef0123456789abcdef'), Language::English);

    expect($went->either(
        answered: static fn(): TheWordCarriedOut => new TheWordCarriedOut('answered'),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->whatTheHouseholdWasTold()->sentence()),
    )->said)->toBe('That subtitle can\'t be flagged right now.');

    foreach ([[MockResponse::make('{"error":"no"}', 401), KindOfObstacle::CredentialWasRefused], [MockResponse::make('not json at all'), KindOfObstacle::AnswerCouldNotBeRead]] as [$answered, $kind]) {
        expect(flaggingTheSubtitle(aFlaggerAnswered($answered)))->toBe($kind->name);
    }
});

it('reads what came of the flag in a word this app has no word for as something, never as a flag taken', function (): void {
    expect(flaggingTheSubtitle(aFlaggerAnswered(MockResponse::make((string) json_encode(whatTheCoreSaidOfTheFlag(['flagged' => 'from-a-newer-stack']))))))
        ->toBe(WhatCameOfTheFlag::Something->value);
});

it('an answer this app cannot read is an answer it could not read, never a flag taken', function (array $changed): void {
    expect(flaggingTheSubtitle(aFlaggerAnswered(MockResponse::make((string) json_encode(whatTheCoreSaidOfTheFlag($changed))))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
})->with([
    'no saying what came of it' => [['flagged' => null]],
    'a yes where a word belongs' => [['flagged' => true]],
]);

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('SubtitleFlagEnvelope', whatTheCoreSaidOfTheFlag()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aRefusalOfTheFlag()))
        ->toBe([], "The refusal this suite stands in for a stack with is not one a stack would send.\n");
});
