<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_diff_key;
use function expect;
use function implode;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Sdk\Api\InvitationIsUnreadable;
use Modules\Sdk\Api\Invitations;

use function sprintf;

use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

/**
 * An `invitation` envelope holding whatever the case under test is about.
 *
 * @return Envelope<mixed>
 */
function invitationSaying(mixed $data): Envelope
{
    return new Envelope(1, 'invitation', $data);
}

/**
 * A rehearsal for Anna that grants nothing and takes nobody back.
 *
 * @return array<string, mixed>
 */
function aPlainInvitation(): array
{
    return [
        'name' => 'anna',
        'address' => 'http://loft.local:8096',
        'hours' => 72,
        'linked' => 'not-tried',
        'rehearsed' => true,
        'standing' => 'made',
        'suspended' => [],
        'withdrawn' => [],
        'with_code' => false,
        'shared_before' => false,
        'signed_out' => [],
    ];
}

/**
 * What an invitation granted, where it granted something.
 *
 * @return array<string, mixed>
 */
function whatAnInvitationApplied(): array
{
    return [
        'libraries' => ['Films', 'Kids'],
        'limit' => 'PG-13',
        'unrated' => 'held-back',
        'requesting' => 'not-yet',
        'filtering' => 'A limit is not a lock',
    ];
}

/**
 * Everything a payload says, as one line per part.
 *
 * @param array<string, mixed> $data
 */
function everythingTheInvitationSays(array $data): string
{
    $invitation = Invitations::in(invitationSaying($data));
    $toHand = $invitation->toHand();
    $withdrawn = [];

    foreach ($invitation->withdrawn() as $name) {
        $withdrawn[] = $name;
    }

    return implode("\n", [
        sprintf('%s|%s|%s|%d', $toHand->name(), $toHand->address()->url(), $toHand->address()->caution(), $toHand->hours()),
        sprintf('%s|%s|%s', $invitation->standing()->value, $invitation->linked()->value, $invitation->wasRehearsed() ? 'rehearsed' : 'carried out'),
        implode(',', $withdrawn),
        whatTheInvitationGrants($invitation),
    ]);
}

/** What an invitation granted, as one line. */
function whatTheInvitationGrants(AnInvitation $invitation): string
{
    return $invitation->granted(
        these: static function (WhatWasGranted $granted): TheWordCarriedOut {
            $libraries = [];

            foreach ($granted->libraries() as $library) {
                $libraries[] = $library;
            }

            return new TheWordCarriedOut(sprintf(
                '%s|%s|%s|%s|%s|%s',
                implode(',', $libraries),
                $granted->limit(),
                $granted->unrated()->value,
                $granted->requesting()->value,
                $granted->asking(heldTo: static fn(HowTheHouseholdAsks $policy): TheWordCarriedOut => new TheWordCarriedOut($policy->value), untold: static fn(): TheWordCarriedOut => new TheWordCarriedOut('no policy told'))->said,
                $granted->filtering(),
            ));
        },
        nothing: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing'),
    )->said;
}

it('reads a rehearsal that grants nothing', function (): void {
    expect(everythingTheInvitationSays(aPlainInvitation()))->toBe("anna|http://loft.local:8096||72\nmade|not-tried|rehearsed\n\nnothing");
});

it('reads an invitation carried out, with its caution, what it granted, and who was taken back', function (): void {
    $data = [
        ...aPlainInvitation(),
        'rehearsed' => false,
        'standing' => 'waiting',
        'linked' => 'made',
        'caution' => 'The number can change',
        'suspended' => [],
        'withdrawn' => ['bob', 'carol'],
        'applied' => whatAnInvitationApplied(),
    ];

    expect(everythingTheInvitationSays($data))->toBe(
        "anna|http://loft.local:8096|The number can change|72\n"
        . "waiting|made|carried out\n"
        . "bob,carol\n"
        . 'Films,Kids|PG-13|held-back|not-yet|no policy told|A limit is not a lock',
    );
});

it('reads the join link, or the stack\'s sentence for why there is none, and neither where each was sent as nothing or left out', function (): void {
    $joinable = Invitations::in(invitationSaying([...aPlainInvitation(), 'join' => 'lemonfiber://join?stack=abc', 'unjoinable' => null]))->toHand()->address();
    $unjoinable = Invitations::in(invitationSaying([...aPlainInvitation(), 'join' => null, 'unjoinable' => 'The house has no certificate to pin yet']))->toHand()->address();
    $silent = Invitations::in(invitationSaying(aPlainInvitation()))->toHand()->address();

    expect([$joinable->join(), $joinable->whyNotJoinable(), $joinable->carried()])->toBe(['lemonfiber://join?stack=abc', '', 'http://loft.local:8096'])
        ->and([$unjoinable->join(), $unjoinable->whyNotJoinable()])->toBe(['', 'The house has no certificate to pin yet'])
        ->and([$silent->join(), $silent->whyNotJoinable()])->toBe(['', ''])
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'join' => 3])))->toThrow(InvitationIsUnreadable::class, 'no readable `join`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'unjoinable' => ' '])))->toThrow(InvitationIsUnreadable::class, 'no readable `unjoinable`');
});

it('reads a caution or an application sent as nothing as none, and a limit sent as nothing or left out as none', function (): void {
    $applied = [...whatAnInvitationApplied(), 'limit' => null];
    $unlimited = array_diff_key(whatAnInvitationApplied(), ['limit' => true]);

    expect(everythingTheInvitationSays([...aPlainInvitation(), 'caution' => null, 'applied' => null]))->toBe("anna|http://loft.local:8096||72\nmade|not-tried|rehearsed\n\nnothing")
        ->and(everythingTheInvitationSays([...aPlainInvitation(), 'applied' => $applied]))->toEndWith('Films,Kids||held-back|not-yet|no policy told|A limit is not a lock')
        ->and(everythingTheInvitationSays([...aPlainInvitation(), 'applied' => $unlimited]))->toEndWith('Films,Kids||held-back|not-yet|no policy told|A limit is not a lock');
});

it('reads the policy what they ask for is held to in each of the stack\'s words, and none told where it was sent as nothing or left out', function (string $word): void {
    expect(everythingTheInvitationSays([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'asking' => $word]]))->toEndWith(sprintf('Films,Kids|PG-13|held-back|not-yet|%s|A limit is not a lock', $word))
        ->and(everythingTheInvitationSays([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'asking' => null]]))->toEndWith('Films,Kids|PG-13|held-back|not-yet|no policy told|A limit is not a lock');
})->with(['trusted', 'within-a-limit', 'everything-waits']);

it('refuses a payload that is not a table', function (): void {
    expect(fn(): AnInvitation => Invitations::in(invitationSaying('an invitation')))->toThrow(InvitationIsUnreadable::class, 'no readable `data`');
});

it('refuses a missing or blank field it cannot do without, naming it', function (): void {
    foreach (['name', 'address', 'standing', 'linked'] as $field) {
        expect(fn(): AnInvitation => Invitations::in(invitationSaying(array_diff_key(aPlainInvitation(), [$field => true]))))
            ->toThrow(InvitationIsUnreadable::class, sprintf('no readable `%s`', $field))
            ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), $field => ' '])))
            ->toThrow(InvitationIsUnreadable::class, sprintf('no readable `%s`', $field));
    }
});

it('refuses hours, a rehearsal flag or a list taken back that is not what the contract says', function (): void {
    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'hours' => '72'])))->toThrow(InvitationIsUnreadable::class, 'no readable `hours`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying(array_diff_key(aPlainInvitation(), ['hours' => true]))))->toThrow(InvitationIsUnreadable::class, 'no readable `hours`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'rehearsed' => 'yes'])))->toThrow(InvitationIsUnreadable::class, 'no readable `rehearsed`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying(array_diff_key(aPlainInvitation(), ['rehearsed' => true]))))->toThrow(InvitationIsUnreadable::class, 'no readable `rehearsed`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'withdrawn' => 'bob'])))->toThrow(InvitationIsUnreadable::class, 'no readable `withdrawn`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying(array_diff_key(aPlainInvitation(), ['withdrawn' => true]))))->toThrow(InvitationIsUnreadable::class, 'no readable `withdrawn`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'withdrawn' => ['bob', ' ']])))->toThrow(InvitationIsUnreadable::class, 'no readable `withdrawn`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'withdrawn' => [3]])))->toThrow(InvitationIsUnreadable::class, 'no readable `withdrawn`');
});

it('refuses hours below none, as the kernel would', function (): void {
    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'hours' => -1])))->toThrow(InvitationSaysNothing::class, 'its `hours` at -1');
});

it('reads a word from a closed set it has no word for as one, never as the nearest one, with the rest of the invitation as it came', function (): void {
    $read = Invitations::in(invitationSaying([...aPlainInvitation(), 'standing' => 'declined', 'linked' => 'maybe', 'applied' => [...whatAnInvitationApplied(), 'unrated' => 'blocked', 'requesting' => 'maybe', 'asking' => 'unlimited']]));
    $granted = $read->granted(these: static fn(WhatWasGranted $granted): WhatWasGranted => $granted, nothing: static fn(): WhatWasGranted => WhatWasGranted::granted(TheLibraries::of('none'), WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::NotTried, 'none', ''));

    expect($read->standing())->toBe(WhereTheInvitationStands::Something)
        ->and($read->linked())->toBe(WhetherTheyCanAsk::Something)
        ->and($read->toHand()->name())->toBe('anna')
        ->and($granted->unrated())->toBe(WhatBecomesOfUnrated::Something)
        ->and($granted->requesting())->toBe(WhetherTheyCanAsk::Something)
        ->and($granted->asking(heldTo: static fn(HowTheHouseholdAsks $policy): TheWordCarriedOut => new TheWordCarriedOut($policy->value), untold: static fn(): TheWordCarriedOut => new TheWordCarriedOut('untold'))->said)->toBe(HowTheHouseholdAsks::Something->value)
        ->and($read->isOffered())->toBeFalse();
});

it('refuses a word for how they ask that is not one', function (): void {
    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'asking' => ' ']])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `applied.asking`')
        ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'asking' => 3]])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `applied.asking`');
});

it('refuses what was granted where it is not a table, or is missing what it owes', function (): void {
    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => 'everything'])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `applied`');

    foreach (['unrated', 'requesting', 'filtering'] as $field) {
        expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => array_diff_key(whatAnInvitationApplied(), [$field => true])])))
            ->toThrow(InvitationIsUnreadable::class, sprintf('no readable `applied.%s`', $field))
            ->and(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), $field => ' ']])))
            ->toThrow(InvitationIsUnreadable::class, sprintf('no readable `applied.%s`', $field));
    }

    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'limit' => ' ']])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `applied.limit`');
});

it('refuses libraries that are not a list of names', function (): void {
    foreach (['Films', ['Films', ' '], ['Films', 3]] as $libraries) {
        expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => [...whatAnInvitationApplied(), 'libraries' => $libraries]])))
            ->toThrow(InvitationIsUnreadable::class, 'no readable `applied.libraries`');
    }

    expect(fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'applied' => array_diff_key(whatAnInvitationApplied(), ['libraries' => true])])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `applied.libraries`');
});

it('reads only payloads the contract would accept as an invitation', function (): void {
    $full = [...aPlainInvitation(), 'caution' => 'The number can change', 'withdrawn' => ['bob'], 'applied' => [...whatAnInvitationApplied(), 'asking' => 'everything-waits']];

    expect(WhatTheContractAccepts::complaintsAbout('InvitationEnvelope', ['api_version' => 1, 'kind' => 'invitation', 'data' => aPlainInvitation()]))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('InvitationEnvelope', ['api_version' => 1, 'kind' => 'invitation', 'data' => $full]))->toBe([]);
});

it('reads where they accept it: here, or at the host that holds their account, shared before or not', function (): void {
    $here = Invitations::in(invitationSaying([...aPlainInvitation(), 'own_account' => null]))->accepting();
    $there = Invitations::in(invitationSaying([...aPlainInvitation(), 'own_account' => 'accounts.example']))->accepting();
    $shared = Invitations::in(invitationSaying([...aPlainInvitation(), 'own_account' => 'accounts.example', 'shared_before' => true]))->accepting();

    expect(Invitations::in(invitationSaying(aPlainInvitation()))->accepting()->isElsewhere())->toBeFalse()
        ->and($here->isElsewhere())->toBeFalse()
        ->and([$there->host(), $there->wasSharedBefore()])->toBe(['accounts.example', false])
        ->and($shared->wasSharedBefore())->toBeTrue();
});

it('refuses an invitation accepted elsewhere with no word on whether it was shared before', function (): void {
    expect(static fn(): AnInvitation => Invitations::in(invitationSaying([...aPlainInvitation(), 'own_account' => 'accounts.example', 'shared_before' => null])))
        ->toThrow(InvitationIsUnreadable::class, 'no readable `shared_before`');
});
