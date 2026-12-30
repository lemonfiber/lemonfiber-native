<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMember;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\WherePeopleSignIn;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\AskingSomebodyIn;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\ACodeOfWhatItWasGiven;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AShareSheetThatWasOffered;
use Tests\Support\Fakes\AStackThatInvites;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

// Some media servers sign their own people in. Nobody is invited to one, so
// the screen says where an account is made instead of offering an invitation.

const WHERE_THEY_SIGN_IN = 'People sign in to Navidrome with an account made in Navidrome itself.';

const THE_SERVER_THEY_SIGN_IN_AT = 'http://192.168.1.42:4533';

function theInvitingScreenOf(AStackThatInvites $inviting, ?ACodeOfWhatItWasGiven $encoding = null): AskingSomebodyIn
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('n', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());

    $screen = new AskingSomebodyIn(
        $inviting,
        $encoding ?? ACodeOfWhatItWasGiven::working(),
        AShareSheetThatWasOffered::working(),
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        app(Translator::class),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
        FrozenClock::at(Instant::atEpochSeconds(1798466400)),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

function signingInAt(AnAddressToHand $address): WherePeopleSignIn
{
    return WherePeopleSignIn::there(WHERE_THEY_SIGN_IN, $address);
}

it('says where people make their account, with the address as text and as a code, and offers no invitation', function (): void {
    $encoding = ACodeOfWhatItWasGiven::working();
    $inviting = AStackThatInvites::answering()->signingIn(signingInAt(AnAddressToHand::at(THE_SERVER_THEY_SIGN_IN_AT, caution: '')));
    $drawn = WhatTheDeviceWouldDraw::by(theInvitingScreenOf($inviting, $encoding));

    expect($drawn->said())->toContain(WHERE_THEY_SIGN_IN)
        ->and($drawn->said())->toContain(THE_SERVER_THEY_SIGN_IN_AT)
        ->and($drawn->said())->toContain(__('stacks.invitation.sign_in_code'))
        ->and($encoding->carried())->toBe([THE_SERVER_THEY_SIGN_IN_AT])
        ->and($drawn->offers())->not->toContain(__('stacks.invitation.what_would_it_grant'));
});

it('asks the stack for no invitation, whatever is typed or tapped', function (): void {
    $inviting = AStackThatInvites::answering()->signingIn(signingInAt(AnAddressToHand::none()));
    $screen = theInvitingScreenOf($inviting);
    $screen->answer();
    $screen->name = 'anna';
    $screen->offer();
    $screen->send();

    expect($inviting->asked())->toBe([]);
});

it('says it alone where the stack could not say the address', function (): void {
    $encoding = ACodeOfWhatItWasGiven::working();
    $drawn = WhatTheDeviceWouldDraw::by(theInvitingScreenOf(AStackThatInvites::answering()->signingIn(signingInAt(AnAddressToHand::none())), $encoding));

    expect($drawn->said())->toContain(WHERE_THEY_SIGN_IN)
        ->and($drawn->said())->not->toContain(__('stacks.invitation.sign_in_code'))
        ->and($drawn->said())->not->toContain(__('stacks.invitation.no_code'))
        ->and($encoding->carried())->toBe([]);
});

it('says it where the household could not be read as well, beside what stood in the way', function (): void {
    $inviting = AStackThatInvites::answering()
        ->readingAs(Obstacle::of(KindOfObstacle::HouseholdCouldNotBeRead))
        ->signingIn(signingInAt(AnAddressToHand::at(THE_SERVER_THEY_SIGN_IN_AT, caution: '')));
    $drawn = WhatTheDeviceWouldDraw::by(theInvitingScreenOf($inviting));

    expect($drawn->said())->toContain(WHERE_THEY_SIGN_IN)
        ->and($drawn->said())->toContain(THE_SERVER_THEY_SIGN_IN_AT)
        ->and($drawn->said())->toContain(__('connection.household_unread'))
        ->and($drawn->said())->not->toContain(__('stacks.invitation.nobody_in'));
});

it('leaves everybody invited before as they are, with what can be done for each', function (): void {
    $inviting = AStackThatInvites::answering()
        ->holding(TheMembers::of(AMember::joined('robin')))
        ->signingIn(signingInAt(AnAddressToHand::none()));
    $drawn = WhatTheDeviceWouldDraw::by(theInvitingScreenOf($inviting));

    expect($drawn->said())->toContain('robin')
        ->and($drawn->offers())->toContain(__('stacks.invitation.would_take_it_off', ['name' => 'robin']));
});
