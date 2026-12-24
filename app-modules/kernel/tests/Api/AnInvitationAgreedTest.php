<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnAllowanceChange;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationAgreed;
use Modules\Kernel\Api\AnInvitationAskedFor;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\ARequestLimit;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\InvitationWasNotOffered;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhoAnAllowanceIsFor;
use Modules\Kernel\Api\WhoWasSwitchedOff;
use Modules\Kernel\Api\WhoWasTakenBack;

/** A rehearsal for this name, finding what is given. */
function aRehearsalFor(string $name, WhereTheInvitationStands $standing): AnInvitation
{
    return AnInvitation::rehearsed(
        AnInvitationToHand::to($name, AnAddressToHand::at('http://loft.local:8096', ''), 72),
        $standing,
        WhetherTheyCanAsk::NotTried,
        WhoWasTakenBack::of(),
        WhoWasSwitchedOff::of(),
    );
}

it('carries what the rehearsal was asked with, for every standing that leaves something to hand over, under whatever name it answered', function (): void {
    $asked = AnInvitationAskedFor::for('anna', TheLibraries::of('Films'));

    foreach ([WhereTheInvitationStands::Made, WhereTheInvitationStands::Waiting, WhereTheInvitationStands::Reset] as $standing) {
        expect(AnInvitationAgreed::after($asked, aRehearsalFor('anna', $standing))->asked())->toBe($asked, $standing->value);
    }

    expect(AnInvitationAgreed::after($asked, aRehearsalFor('Anna', WhereTheInvitationStands::Waiting))->asked())->toBe($asked);
});

it('refuses an answer that was carried out, and somebody already in', function (): void {
    $asked = AnInvitationAskedFor::for('anna', TheLibraries::of());
    $carriedOut = AnInvitation::carriedOut(
        AnInvitationToHand::to('anna', AnAddressToHand::at('http://loft.local:8096', ''), 72),
        WhereTheInvitationStands::Made,
        WhetherTheyCanAsk::Made,
        WhoWasTakenBack::of(),
        WhoWasSwitchedOff::of(),
    );

    expect(fn(): AnInvitationAgreed => AnInvitationAgreed::after($asked, $carriedOut))->toThrow(InvitationWasNotOffered::class, 'already been carried out')
        ->and(fn(): AnInvitationAgreed => AnInvitationAgreed::after($asked, aRehearsalFor('anna', WhereTheInvitationStands::Joined)))->toThrow(InvitationWasNotOffered::class, 'already in the household');
});

/** A rehearsed invitation granting as given. */
function aRehearsalAgreedTo(WhatBecomesOfUnrated $unrated, WhetherTheyCanAsk $linked, WhetherTheyCanAsk $requesting): AnInvitation
{
    return AnInvitation::rehearsed(
        AnInvitationToHand::to('anna', AnAddressToHand::at('http://192.168.1.42:8096', 'It can change'), 72),
        WhereTheInvitationStands::Made,
        $linked,
        WhoWasTakenBack::of(),
        WhoWasSwitchedOff::of(),
    )->granting(WhatWasGranted::granted(TheLibraries::of('Films'), $unrated, $requesting, 'A limit holds back what is rated above it', 'PG-13'));
}

it('refuses to agree to a rehearsal it would not offer, and to ask with a word it has no word for', function (): void {
    $asked = AnInvitationAskedFor::for('anna', TheLibraries::of('Films'));

    expect(static fn(): AnInvitationAgreed => AnInvitationAgreed::after($asked, aRehearsalAgreedTo(WhatBecomesOfUnrated::Something, WhetherTheyCanAsk::NotTried, WhetherTheyCanAsk::NotTried)))
        ->toThrow(NotAWordToSend::class, 'rule in what the invitation would grant')
        ->and(static fn(): AnInvitationAskedFor => $asked->withUnrated(WhatBecomesOfUnrated::Something))->toThrow(NotAWordToSend::class, 'rule for unrated material')
        ->and(static fn(): string => WhatBecomesOfUnrated::Something->asked())->toThrow(NotAWordToSend::class, 'rule for unrated material')
        ->and(static fn(): AnAllowanceChange => AnAllowanceChange::ofPolicy(WhoAnAllowanceIsFor::everybody(), HowTheHouseholdAsks::Something))->toThrow(NotAWordToSend::class, 'policy')
        ->and(static fn(): AnAllowanceChange => AnAllowanceChange::ofBoth(WhoAnAllowanceIsFor::everybody(), HowTheHouseholdAsks::Something, ARequestLimit::of(3, 7)))->toThrow(NotAWordToSend::class, 'policy');
});
