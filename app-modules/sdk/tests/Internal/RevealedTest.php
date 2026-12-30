<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function array_key_exists;

use Closure;

use function expect;
use function hash;

use InvalidArgumentException;

use function is_array;
use function it;
use function json_encode;

use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use LogicException;
use Modules\Kernel\Api\ALiveStream;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Sentence;
use Modules\Sdk\Api\GrantIsUnreadable;
use Modules\Sdk\Api\Grants;
use Modules\Sdk\Api\InvitationIsUnreadable;
use Modules\Sdk\Api\Invitations;
use Modules\Sdk\Api\KeyClaimed;
use Modules\Sdk\Api\MintingIsUnreadable;
use Modules\Sdk\Api\TunedIsUnreadable;
use Modules\Sdk\Api\WhatTheTunerOpened;

use function sprintf;
use function str_contains;
use function str_repeat;

use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheAppWasHanded;
use Tests\Support\WhatTheContractAccepts;
use Throwable;

/**
 * Where the marked contract holds a value it marks secret in each answer this app reads one of, as the SDK's reader conceals by.
 */
const WHAT_THE_MARKED_CONTRACT_CONCEALS = [
    'grant' => ['fields' => ['token' => true]],
    'invitation' => ['fields' => ['decline' => true, 'join' => true]],
    'key-claim' => ['fields' => ['link' => true]],
    'tuned' => ['fields' => ['direct' => true, 'transcoded' => true]],
];

/** A word each secret in this file carries, and which nothing else in it does. */
function theMarkOfASecret(): string
{
    return hash('xxh128', 'what the sdk conceals');
}

/** The grant's token: thirty-two hexadecimal digits, as a door's is. */
function aConcealedGrantsToken(): string
{
    return theMarkOfASecret();
}

/** A link with the mark in it, as each marked link and address carries its claim or its pass. */
function aLinkCarryingTheMark(string $at): string
{
    return sprintf('%s%s', $at, theMarkOfASecret());
}

/**
 * Each answer, as a stack sends it, with what it is read into.
 *
 * @return array<string, array{array{api_version: int, kind: string, data: array<string, mixed>}, Closure(Envelope<mixed>): string, string}>
 */
function eachAnswerWithASecretTheAppReads(): array
{
    return [
        'a grant' => [
            ['api_version' => Api::VERSION, 'kind' => 'grant', 'data' => ['member' => 'ana', 'granted' => true, 'rehearsed' => false, 'lasts_until' => '2026-11-08', 'token' => aConcealedGrantsToken()]],
            static fn(Envelope $envelope): string => Grants::in($envelope)->forTheDoor(),
            aConcealedGrantsToken(),
        ],
        'an invitation' => [
            ['api_version' => Api::VERSION, 'kind' => 'invitation', 'data' => [
                'name' => 'anna',
                'address' => 'http://loft.local:8096',
                'hours' => 72,
                'linked' => 'not-tried',
                'rehearsed' => false,
                'standing' => 'made',
                'suspended' => [],
                'withdrawn' => [],
                'with_code' => false,
                'signed_out' => [],
                'join' => aLinkCarryingTheMark('lemonfiber://join?claim='),
                'decline' => aLinkCarryingTheMark('http://loft.local:5056/decline/'),
            ]],
            static function (Envelope $envelope): string {
                $address = Invitations::in($envelope)->toHand()->address();

                return sprintf('%s | %s', $address->join(), $address->decline());
            },
            sprintf('%s | %s', aLinkCarryingTheMark('lemonfiber://join?claim='), aLinkCarryingTheMark('http://loft.local:5056/decline/')),
        ],
        'a key claim' => [
            ['api_version' => Api::VERSION, 'kind' => 'key-claim', 'data' => ['name' => 'Home Assistant', 'scope' => 'read', 'purpose' => 'home-assistant', 'lapses' => 1893456300, 'link' => aLinkCarryingTheMark('lemonfiber://key?claim=')]],
            static fn(Envelope $envelope): string => KeyClaimed::in($envelope)->carried(),
            aLinkCarryingTheMark('lemonfiber://key?claim='),
        ],
        'a live stream' => [
            ['api_version' => Api::VERSION, 'kind' => 'tuned', 'data' => [
                'channel' => 'c1',
                'member' => 'ana',
                'rehearsed' => false,
                'stream' => 's1',
                'fingerprint' => str_repeat('c', 64),
                'lapses' => 1893456300,
                'direct' => aLinkCarryingTheMark('https://192.168.1.20:8920/media/live/s1/stream.ts?lfpass='),
                'transcoded' => aLinkCarryingTheMark('https://192.168.1.20:8920/media/live/s1/main.m3u8?lfpass='),
            ]],
            static fn(Envelope $envelope): string => WhatTheTunerOpened::in($envelope)->either(
                tuned: static fn(ALiveStream $stream): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s | %s', $stream->directForThePlayer(), $stream->transcodedForThePlayer())),
                cannot: static fn(Sentence $why): TheWordCarriedOut => new TheWordCarriedOut($why->shown()),
                refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
            )->said,
            sprintf('%s | %s', aLinkCarryingTheMark('https://192.168.1.20:8920/media/live/s1/stream.ts?lfpass='), aLinkCarryingTheMark('https://192.168.1.20:8920/media/live/s1/main.m3u8?lfpass=')),
        ],
    ];
}

/**
 * The answer as the SDK's own reader hands it over: concealing what the marked contract marks, or what the pinned SDK marks.
 *
 * @param  array{api_version: int, kind: string, data: array<string, mixed>} $answer
 * @return Envelope<mixed>
 */
function readBy(array $answer, bool $concealing): Envelope
{
    $reader = $concealing ? new EnvelopeReader(Api::VERSION, WHAT_THE_MARKED_CONTRACT_CONCEALS) : new EnvelopeReader();

    return $reader->read((string) json_encode($answer));
}

/** What a payload holds at one field, or null where it holds nothing there. */
function heldAt(mixed $data, string $field): mixed
{
    return is_array($data) && array_key_exists($field, $data) ? $data[$field] : null;
}

/** How reading refused. */
function whatReadingThrew(Closure $reading): InvalidArgumentException
{
    try {
        $reading();
    } catch (InvalidArgumentException $thrown) {
        return $thrown;
    }

    throw new LogicException('Reading refused nothing.');
}

/** Whether the refusal, and every refusal it carries, says the mark nowhere: not in its message and not in what its trace holds of the app's calls. */
function saysNothingOfTheMark(Throwable $thrown): bool
{
    for ($one = $thrown; $one instanceof Throwable; $one = $one->getPrevious()) {
        if (str_contains($one->getMessage(), theMarkOfASecret()) || str_contains(WhatTheAppWasHanded::on($one), theMarkOfASecret())) {
            return false;
        }
    }

    return true;
}

it('stands in with answers the contract would accept', function (): void {
    $complaints = [];

    foreach (eachAnswerWithASecretTheAppReads() as $which => [$answer]) {
        $complaints[$which] = WhatTheContractAccepts::complaintsAbout(sprintf('%sEnvelope', match ($answer['kind']) {
            'grant' => 'Grant',
            'invitation' => 'Invitation',
            'key-claim' => 'KeyClaim',
            default => 'Tuned',
        }), $answer);
    }

    expect($complaints)->toBe(['a grant' => [], 'an invitation' => [], 'a key claim' => [], 'a live stream' => []]);
});

it('reads a marked value alike whether the SDK hands it over as itself or concealed', function (string $which): void {
    [$answer, $read, $expected] = eachAnswerWithASecretTheAppReads()[$which];

    expect($read(readBy($answer, concealing: false)))->toBe($expected)
        ->and($read(readBy($answer, concealing: true)))->toBe($expected);
})->with(['a grant', 'an invitation', 'a key claim', 'a live stream']);

it('is handed the marked values concealed by the reader it stands in with', function (): void {
    $tuned = readBy(eachAnswerWithASecretTheAppReads()['a live stream'][0], concealing: true)->data;

    expect(heldAt($tuned, 'direct'))->toBeInstanceOf(Concealed::class)
        ->and(heldAt($tuned, 'transcoded'))->toBeInstanceOf(Concealed::class)
        ->and(heldAt($tuned, 'stream'))->toBe('s1');
});

it('refuses a concealed value that is not one it would take, and says nothing of it', function (string $which, string $field, mixed $value, string $refusal): void {
    [$answer, $read] = eachAnswerWithASecretTheAppReads()[$which];
    $answer['data'][$field] = $value;
    $thrown = whatReadingThrew(static fn(): string => $read(readBy($answer, concealing: true)));

    expect($thrown::class)->toBe($refusal)
        ->and(saysNothingOfTheMark($thrown))->toBeTrue();
})->with([
    'a token the door would not take' => ['a grant', 'token', sprintf('not-a-token-%s', theMarkOfASecret()), GrantIsUnreadable::class],
    'a token that is not text' => ['a grant', 'token', [theMarkOfASecret()], GrantIsUnreadable::class],
    'a join link that is not text' => ['an invitation', 'join', [theMarkOfASecret()], InvitationIsUnreadable::class],
    'a decline address that is not text' => ['an invitation', 'decline', [theMarkOfASecret()], InvitationIsUnreadable::class],
    'a key link that is not text' => ['a key claim', 'link', [theMarkOfASecret()], MintingIsUnreadable::class],
    'a stream not served at the door' => ['a live stream', 'direct', aLinkCarryingTheMark('http://192.168.1.20:8920/media/live/s1/stream.ts?lfpass='), TunedIsUnreadable::class],
]);

it('reads a marked value the stack left out as one it left out, concealed or not', function (bool $concealing): void {
    $answer = eachAnswerWithASecretTheAppReads()['an invitation'][0];
    unset($answer['data']['join']);
    $answer['data']['decline'] = null;
    $address = Invitations::in(readBy($answer, $concealing))->toHand()->address();

    expect([$address->join(), $address->decline()])->toBe(['', '']);
})->with(['as itself' => [false], 'concealed' => [true]]);
