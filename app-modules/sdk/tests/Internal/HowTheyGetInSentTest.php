<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function implode;
use function it;

use Modules\Kernel\Api\HowAMemberGetsIn;
use Modules\Sdk\Api\HouseholdIsUnreadable;
use Modules\Sdk\Internal\HowTheyGetInSent;

use function sprintf;

/**
 * How a member with these fields gets in, as one line.
 *
 * @param array<string, mixed> $member
 */
function howTheyGetInAsRead(array $member): string
{
    $getsIn = HowTheyGetInSent::in($member, HouseholdIsUnreadable::member(0));
    $moments = [];

    foreach ($getsIn as $moment) {
        $moments[] = sprintf('%s %d', $moment->what()->name, $moment->at()->epochSeconds());
    }

    return sprintf('%s|%s|%s|%s', $getsIn->way()->name, $getsIn->inTheStacksWords(), $getsIn->aboutTheLock(), implode(', ', $moments));
}

it('reads how a member gets in, in the stack\'s sentence, with each moment on record', function (): void {
    expect(howTheyGetInAsRead([
        'way_in' => 'code',
        'way_said' => 'On a one-time code, without a password yet',
        'chosen' => ['at' => 10, 'by' => 'page'],
        'code_used' => 20,
        'invited_at' => 30,
        'link_until' => 40,
        'tried_at' => 50,
        'locked' => ['at' => 60, 'until' => 70, 'standing' => 'held', 'said' => 'Locked after wrong passwords'],
    ]))->toBe('Code|On a one-time code, without a password yet|Locked after wrong passwords|ChoseOnThePage 10, UsedTheirCode 20, WasInvited 30, TheirLinkEnds 40, WasTried 50, WasLocked 60, TheLockEnds 70');
});

it('says nothing where the stack said nothing, left out or none, and still says a lock', function (): void {
    $none = ['way_in' => null, 'way_said' => null, 'chosen' => null, 'code_used' => null, 'invited_at' => null, 'link_until' => null, 'tried_at' => null, 'locked' => null];

    expect(howTheyGetInAsRead([]))->toBe('NotKnown|||')
        ->and(howTheyGetInAsRead($none))->toBe('NotKnown|||')
        ->and(howTheyGetInAsRead([...$none, 'way_in' => 'open', 'way_said' => 'With the name alone']))->toBe('Open|With the name alone||')
        ->and(howTheyGetInAsRead(['locked' => ['at' => 1, 'until' => 2, 'standing' => 'left-off', 'said' => 'It stays off']]))->toBe('NotKnown||It stays off|WasLocked 1');
});

it('says when a lock is over only where the account opens again by itself', function (string $stands, string $moments): void {
    expect(howTheyGetInAsRead(['locked' => ['at' => 1, 'until' => 2, 'standing' => $stands, 'said' => 'Locked']]))->toBe(sprintf('NotKnown||Locked|%s', $moments));
})->with([
    'held' => ['held', 'WasLocked 1, TheLockEnds 2'],
    'left off' => ['left-off', 'WasLocked 1'],
    'not told' => ['not-told', 'WasLocked 1'],
    'in a word this app has no word for' => ['in-a-newer-way', 'WasLocked 1'],
]);

it('reads an account held outside the stack by its host, whether they accepted, and when they were invited', function (): void {
    $outside = HowTheyGetInSent::in(['way_in' => null, 'own_account' => 'accounts.example', 'accepted' => false, 'invited_at' => 30], HouseholdIsUnreadable::member(0));
    $accepted = HowTheyGetInSent::in(['own_account' => 'accounts.example', 'accepted' => true], HouseholdIsUnreadable::member(0));
    $moments = [];

    foreach ($outside as $moment) {
        $moments[] = $moment->what()->name;
    }

    expect([$outside->host(), $outside->hasAccepted(), $outside->isSaid(), $moments])->toBe(['accounts.example', false, true, ['WasInvited']])
        ->and([$accepted->host(), $accepted->hasAccepted()])->toBe(['accounts.example', true])
        ->and(HowTheyGetInSent::in([], HouseholdIsUnreadable::member(0))->isSaid())->toBeFalse();
});

it('reads a way in or a place a password was chosen in a word this app has no word for as one', function (): void {
    expect(howTheyGetInAsRead(['way_in' => 'by-a-newer-way', 'way_said' => 'In a newer way', 'chosen' => ['at' => 10, 'by' => 'somewhere-newer']]))->toBe('Something|In a newer way||ChoseSomewhere 10');
});

it('refuses a row it cannot read whole', function (array $member): void {
    expect(static fn(): HowAMemberGetsIn => HowTheyGetInSent::in($member, HouseholdIsUnreadable::member(0)))->toThrow(HouseholdIsUnreadable::class);
})->with([
    'a way that is not a word' => [['way_in' => 3]],
    'a way with no sentence' => [['way_in' => 'password']],
    'a choice that is no table' => [['way_in' => 'password', 'way_said' => 'x', 'chosen' => 10]],
    'a choice with no moment' => [['way_in' => 'password', 'way_said' => 'x', 'chosen' => ['by' => 'app']]],
    'a choice made nowhere' => [['way_in' => 'password', 'way_said' => 'x', 'chosen' => ['at' => 10]]],
    'a moment that is not one' => [['way_in' => 'code', 'way_said' => 'x', 'code_used' => 'yesterday']],
    'a lock that is no table' => [['locked' => 'yes']],
    'a lock with no sentence' => [['locked' => ['at' => 1, 'until' => 2, 'standing' => 'held', 'said' => ' ']]],
    'an account held elsewhere with no word on accepting' => [['own_account' => 'accounts.example', 'accepted' => null]],
    'a lock with no word on how it stands' => [['locked' => ['at' => 1, 'until' => 2, 'said' => 'x']]],
    'a lock with no end' => [['locked' => ['at' => 1, 'standing' => 'held', 'said' => 'x']]],
]);
