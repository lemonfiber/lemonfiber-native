<?php

declare(strict_types=1);

use Modules\Kernel\Api\AMember;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\HowAMemberGetsIn;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\WhereAMemberStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheyAccept;
use Modules\Kernel\Api\WhereTheyWereSignedOut;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhoWasSwitchedOff;
use Modules\Kernel\Api\WhoWasTakenBack;

it('is here unless the stack named a host, and refuses a blank one', function (): void {
    $there = WhereTheyAccept::at('accounts.example', wasSharedBefore: true);

    expect([$there->isElsewhere(), $there->host(), $there->wasSharedBefore()])->toBe([true, 'accounts.example', true])
        ->and(WhereTheyAccept::at('accounts.example', wasSharedBefore: false)->wasSharedBefore())->toBeFalse()
        ->and([WhereTheyAccept::here()->isElsewhere(), WhereTheyAccept::here()->host(), WhereTheyAccept::here()->wasSharedBefore()])->toBe([false, '', false])
        ->and(static fn(): WhereTheyAccept => WhereTheyAccept::at(' ', wasSharedBefore: false))->toThrow(InvitationSaysNothing::class, '`own_account`')
        ->and(static fn(): HowAMemberGetsIn => HowAMemberGetsIn::withAnAccountAt(' ', hasAccepted: false))->toThrow(InvitationSaysNothing::class, '`own_account`');
});

it('stays with an invitation whatever is added to it after', function (): void {
    $invitation = AnInvitation::rehearsed(AnInvitationToHand::to('anna', AnAddressToHand::at('http://loft.local:8096', ''), 72), WhereTheInvitationStands::Made, WhetherTheyCanAsk::Made, WhoWasTakenBack::of(), WhoWasSwitchedOff::of());
    $there = WhereTheyAccept::at('accounts.example', wasSharedBefore: false);
    $accepting = $invitation->acceptedAt($there);

    expect($invitation->accepting()->isElsewhere())->toBeFalse()
        ->and($accepting->accepting())->toBe($there)
        ->and($accepting->signingOut(WhereTheyWereSignedOut::of())->accepting())->toBe($there)
        ->and($accepting->lettingInBy($invitation->wayIn())->accepting())->toBe($there)
        ->and($accepting->wasRehearsed())->toBeTrue();
});

it('says all there is to say of where a member stands, where their account is held elsewhere', function (): void {
    $joined = AMember::joined('anna')->gettingIn(HowAMemberGetsIn::withAnAccountAt('accounts.example', hasAccepted: true));
    $off = AMember::joined('anna', WhereAMemberStands::Suspended)->gettingIn(HowAMemberGetsIn::withAnAccountAt('accounts.example', hasAccepted: true));
    $locked = HowAMemberGetsIn::lockedOut(HowAMemberGetsIn::withAnAccountAt('accounts.example', hasAccepted: true), 'Locked');

    expect([$joined->standingSaysMore(), $off->standingSaysMore()])->toBe([false, true])
        ->and([$locked->host(), $locked->hasAccepted(), $locked->aboutTheLock()])->toBe(['accounts.example', true, 'Locked']);
});
