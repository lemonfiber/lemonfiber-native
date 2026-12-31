<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function array_map;
use function expect;
use function it;
use function iterator_to_array;

use Lemonfiber\Sdk\Contract\Api;
use Modules\Kernel\Api\ASignOut;
use Modules\Kernel\Api\AWayIn;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhereTheyWereSignedOut;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;
use Modules\Sdk\Api\InvitationIsUnreadable;
use Modules\Sdk\Internal\TheWayInSent;

use function sprintf;

use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

const THE_LINK_SENT = 'https://loft.example/in/abc';

/**
 * An invitation's payload with a personal link, changed as asked.
 *
 * @param  array<string, mixed> $changed
 * @return array<string, mixed>
 */
function anInvitationWithALink(array $changed = []): array
{
    return [
        'name' => 'anna',
        'address' => 'https://loft.example',
        'hours' => 48,
        'linked' => 'made',
        'rehearsed' => false,
        'standing' => 'reset',
        'suspended' => [],
        'withdrawn' => [],
        'with_code' => false,
        'shared_before' => false,
        'link' => THE_LINK_SENT,
        'link_until' => 1_893_456_300,
        'encrypted' => true,
        'signed_out' => [
            ['place' => 'media-server', 'how' => 'signed-out', 'said' => 'Signed out of Jellyfin.'],
            ['place' => 'request-service', 'how' => 'still-signed-in', 'said' => 'Still signed in to Seerr.'],
            ['place' => 'somewhere-newer', 'how' => 'in-a-newer-way', 'said' => 'Something newer.'],
        ],
        ...$changed,
    ];
}

function theWayInAsRead(AWayIn $wayIn): string
{
    return $wayIn->link(
        by: static fn(string $link, Instant $until, WhetherTypingIsEncrypted $typing): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s|%d|%s', $link, $until->epochSeconds(), $typing->name)),
        none: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
    )->said;
}

it('reads the personal link, until when it is good and whether its page is encrypted', function (): void {
    expect(theWayInAsRead(TheWayInSent::in(anInvitationWithALink())))->toBe(sprintf('%s|1893456300|Encrypted', THE_LINK_SENT))
        ->and(theWayInAsRead(TheWayInSent::in(anInvitationWithALink(['encrypted' => false]))))->toBe(sprintf('%s|1893456300|InTheClear', THE_LINK_SENT));
});

it('reads no way in where the stack sent no link', function (): void {
    $without = anInvitationWithALink();
    unset($without['link'], $without['link_until'], $without['encrypted']);

    expect(theWayInAsRead(TheWayInSent::in($without)))->toBe('none')
        ->and(theWayInAsRead(TheWayInSent::in(anInvitationWithALink(['link' => null, 'link_until' => null, 'encrypted' => null]))))->toBe('none');
});

it('reads the one-time code where the stack gave one, beside the link or without it, and none where it gave none', function (): void {
    expect(TheWayInSent::in(anInvitationWithALink(['with_code' => true, 'code' => 'bcdfghjkmn']))->code())->toBe('bcdfg hjkmn')
        ->and(TheWayInSent::in(anInvitationWithALink(['link' => null, 'code' => 'bcdfghjkmn']))->code())->toBe('bcdfg hjkmn')
        ->and(TheWayInSent::in(anInvitationWithALink(['code' => null]))->code())->toBe('')
        ->and(TheWayInSent::in(anInvitationWithALink())->code())->toBe('');
});

it('refuses a link it cannot read whole', function (array $changed, string $field): void {
    /** @var array<string, mixed> $changed */
    expect(static fn(): AWayIn => TheWayInSent::in(anInvitationWithALink($changed)))->toThrow(InvitationIsUnreadable::class, sprintf('no readable `%s`', $field));
})->with([
    'a link that is not text' => [['link' => 3], 'link'],
    'a blank link' => [['link' => ' '], 'link'],
    'no moment it ends' => [['link_until' => null], 'link_until'],
    'a moment that is not one' => [['link_until' => 'tomorrow'], 'link_until'],
    'no word on encryption' => [['encrypted' => null], 'encrypted'],
    'a code that is not text' => [['code' => 3], 'code'],
    'a blank code' => [['code' => ' '], 'code'],
]);

it('reads each place a reset signed somebody out of or could not, a word it does not know as one, and none where there is none', function (): void {
    $places = array_map(
        static fn(ASignOut $place): string => sprintf('%s|%s|%s', $place->place()->name, $place->went()->name, $place->said()),
        iterator_to_array(TheWayInSent::signedOut(anInvitationWithALink()), preserve_keys: false),
    );

    expect($places)->toBe([
        'MediaServer|SignedOut|Signed out of Jellyfin.',
        'RequestService|StillSignedIn|Still signed in to Seerr.',
        'Something|Something|Something newer.',
    ])->and(TheWayInSent::signedOut(anInvitationWithALink(['signed_out' => []])))->toHaveCount(0);
});

it('refuses a list of places it cannot read', function (array $changed, string $field): void {
    /** @var array<string, mixed> $changed */
    expect(static fn(): WhereTheyWereSignedOut => TheWayInSent::signedOut(anInvitationWithALink($changed)))->toThrow(InvitationIsUnreadable::class, sprintf('no readable `%s`', $field));
})->with([
    'no list' => [['signed_out' => null], 'signed_out'],
    'a place that is no table' => [['signed_out' => ['media-server']], 'signed_out'],
    'no place' => [['signed_out' => [['how' => 'signed-out', 'said' => 'x']]], 'signed_out.place'],
    'no word on how it went' => [['signed_out' => [['place' => 'lemonfiber', 'said' => 'x']]], 'signed_out.how'],
    'a blank sentence' => [['signed_out' => [['place' => 'lemonfiber', 'how' => 'signed-out', 'said' => ' ']]], 'signed_out.said'],
]);

it('stands in with a payload the contract would accept', function (): void {
    $sent = anInvitationWithALink(['signed_out' => [['place' => 'media-server', 'how' => 'signed-out', 'said' => 'Signed out of Jellyfin.']]]);

    expect(WhatTheContractAccepts::complaintsAbout('InvitationEnvelope', ['api_version' => Api::VERSION, 'kind' => 'invitation', 'data' => $sent]))->toBe([]);
});
