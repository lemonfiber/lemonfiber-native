<?php

declare(strict_types=1);

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\ANewWayIn;
use Modules\Kernel\Api\ANewWayInAgreed;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\ASignOut;
use Modules\Kernel\Api\AWayIn;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ResetWasNotShown;
use Modules\Kernel\Api\SomebodyInTheHousehold;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheyWereSignedOut;
use Modules\Kernel\Api\WhetherACodeIsWanted;
use Modules\Kernel\Api\WhetherADeviceIsLost;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;
use Modules\Kernel\Api\WhoWasSwitchedOff;
use Modules\Kernel\Api\WhoWasTakenBack;

function aResetAnsweredFor(string $name, bool $rehearsed): AnInvitation
{
    $parts = [AnInvitationToHand::to($name, AnAddressToHand::at('http://loft.local:8096', ''), 72), WhereTheInvitationStands::Reset, WhetherTheyCanAsk::Made, WhoWasTakenBack::of(), WhoWasSwitchedOff::of()];

    return $rehearsed ? AnInvitation::rehearsed(...$parts) : AnInvitation::carriedOut(...$parts);
}

function aResetForALostPhone(): ANewWayIn
{
    return ANewWayIn::for(SomebodyInTheHousehold::called('anna'))->where(WhetherADeviceIsLost::Lost);
}

it('asks for no code and no lost device unless told, and keeps each when the other is set', function (): void {
    $plain = ANewWayIn::for(SomebodyInTheHousehold::called('anna'));
    $both = $plain->giving(WhetherACodeIsWanted::Wanted)->where(WhetherADeviceIsLost::Lost);
    $turned = $plain->where(WhetherADeviceIsLost::Lost)->giving(WhetherACodeIsWanted::Wanted);

    expect([$plain->who()->name(), $plain->code(), $plain->device()])->toBe(['anna', WhetherACodeIsWanted::Unwanted, WhetherADeviceIsLost::NoneLost])
        ->and([$both->who()->name(), $both->code(), $both->device()])->toBe(['anna', WhetherACodeIsWanted::Wanted, WhetherADeviceIsLost::Lost])
        ->and($turned)->toEqual($both);
});

it('takes a yes for no lost device without a rehearsal', function (): void {
    $asked = ANewWayIn::for(SomebodyInTheHousehold::called('anna'))->giving(WhetherACodeIsWanted::Wanted);

    expect(ANewWayInAgreed::plainly($asked)->asked())->toBe($asked);
});

it('takes a yes for a lost device only after the rehearsal for that person', function (): void {
    $asked = aResetForALostPhone();

    expect(ANewWayInAgreed::after($asked, aResetAnsweredFor('anna', rehearsed: true))->asked())->toBe($asked)
        ->and(static fn(): ANewWayInAgreed => ANewWayInAgreed::plainly($asked))->toThrow(ResetWasNotShown::class, 'without the rehearsal')
        ->and(static fn(): ANewWayInAgreed => ANewWayInAgreed::after($asked, aResetAnsweredFor('anna', rehearsed: false)))->toThrow(ResetWasNotShown::class, 'already carried out')
        ->and(static fn(): ANewWayInAgreed => ANewWayInAgreed::after($asked, aResetAnsweredFor('bram', rehearsed: true)))->toThrow(ResetWasNotShown::class, 'somebody else');
});

it('carries the way in and each sign-out beside each other, and neither where the stack sent none', function (): void {
    $bare = aResetAnsweredFor('anna', rehearsed: false);
    $wayIn = AWayIn::by('https://films.example/in/a-made-up-link', Instant::atEpochSeconds(1798725600), WhetherTypingIsEncrypted::InTheClear);
    $places = WhereTheyWereSignedOut::of(ASignOut::at(WhereASessionStands::Lemonfiber, HowASignOutWent::SignedOut, 'Signed out of lemonfiber.'));

    foreach ([$bare->lettingInBy($wayIn)->signingOut($places), $bare->signingOut($places)->lettingInBy($wayIn)] as $reset) {
        expect($reset->wayIn())->toBe($wayIn)
            ->and($reset->signedOut())->toBe($places)
            ->and($reset->wasRehearsed())->toBeFalse();
    }

    expect($bare->wayIn()->code())->toBe('')
        ->and($bare->signedOut())->toHaveCount(0);
});

it('takes a yes after a refused rehearsal only for a lost device', function (): void {
    $asked = aResetForALostPhone();

    expect(ANewWayInAgreed::havingReadTheRefusal($asked)->asked())->toBe($asked)
        ->and(static fn(): ANewWayInAgreed => ANewWayInAgreed::havingReadTheRefusal(ANewWayIn::for(SomebodyInTheHousehold::called('anna'))))->toThrow(ResetWasNotShown::class, 'no lost device');
});
