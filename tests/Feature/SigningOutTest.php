<?php

declare(strict_types=1);

use Modules\Connection\Api\HowTheSignInWent;
use Modules\Household\Internal\Screens\WhatYouCanWatch;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Findings;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Overall;
use Modules\Kernel\Api\Report;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatSigningOutCameTo;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\HowThisStackIs;
use Modules\Operator\Internal\Screens\SignIntoAStack;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeComponent;
use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\AroundThePhone;
use Tests\Support\AWayInRemembered;
use Tests\Support\Fakes\ADoorThatWasKnockedOn;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AMemberWhoIsOwed;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AShelfThatWasRead;
use Tests\Support\Fakes\AStackThatSaysHowItRunsWithout;
use Tests\Support\Fakes\AStackThatWasAsked;
use Tests\Support\Fakes\AStackToSignOutOf;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheChannelsOnScreen;
use Tests\Support\ThePicturesOnScreen;
use Tests\Support\TheTitlesOnScreen;
use Tests\Support\TheWayToItsWords;
use Tests\Support\WhatTheDeviceWouldDraw;

/** The stack signed out of. */
function theStackSignedOutOf(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('d', Nonce::SHORTEST))),
        StackName::of('The den'),
        Address::of('https://192.168.1.50:8443'),
        Fingerprint::of(str_repeat('e', Fingerprint::CHARACTERS)),
    );
}

/** A keychain holding a session for the stack, whose it is as `$whose` says. */
function aKeychainSigningOutAs(Whose $whose): AKeychainInMemory
{
    $keychain = AKeychainInMemory::working();
    $keychain->keep(theStackSignedOutOf()->id(), Session::of('a-session-not-a-secret'), $whose);

    return $keychain;
}

/** The operator's health screen for the stack, signing out through `$signing`. */
function anOperatorScreenSigningOut(AKeychainInMemory $keychain, AStackToSignOutOf $signing, ?StacksInMemory $stacks = null): HowThisStackIs
{
    $screen = new HowThisStackIs(
        AStackThatWasAsked::saying(Report::of(Overall::Healthy, Findings::of())),
        $keychain,
        AroundThePhone::holding($stacks ?? StacksInMemory::holding(theStackSignedOutOf()), storage: $keychain, signing: $signing),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AStackThatSaysHowItRunsWithout::bundled(),
    );
    $screen->setParams(['stack' => theStackSignedOutOf()->id()->stored()]);

    return $screen;
}

/** A member's home screen for the stack, signing out through `$signing`. */
function aMembersScreenSigningOut(AKeychainInMemory $keychain, AStackToSignOutOf $signing): WhatYouCanWatch
{
    $shelf = AShelfThatWasRead::holdingNothing();
    $screen = new WhatYouCanWatch(
        $shelf,
        ThePicturesOnScreen::none(),
        AMemberWhoIsOwed::owedNothing(),
        $keychain,
        TheTitlesOnScreen::over($shelf, $keychain),
        TheChannelsOnScreen::none($keychain),
        AroundThePhone::holding(StacksInMemory::holding(theStackSignedOutOf()), storage: $keychain, signing: $signing),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
    );
    $screen->setParams(['stack' => theStackSignedOutOf()->id()->stored()]);

    return $screen;
}

/** The sign-in signing out opened, handed what signing out came to. */
function theSignInAfterSigningOut(WhatSigningOutCameTo $came): SignIntoAStack
{
    $keychain = AKeychainInMemory::working();
    $screen = new SignIntoAStack(
        ADoorThatWasKnockedOn::opening(Session::of('a-session-not-a-secret'), Instant::atEpochSeconds(1_789_380_000)),
        $keychain,
        AWayInRemembered::nowhere(),
        AroundThePhone::holding(StacksInMemory::holding(theStackSignedOutOf()), storage: $keychain),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
    );
    $screen->setParams(['stack' => theStackSignedOutOf()->id()->stored()]);
    $screen->setData([AStacksScreen::SIGNING_OUT_CAME_TO => $came->value]);
    $screen->mount();

    return $screen;
}

/**
 * The labels of the controls a screen's bar carries.
 *
 * @return list<string>
 */
function theBarsLabelsOn(NativeComponent $screen): array
{
    return array_column(TheWayToItsWords::on($screen), 'label');
}

it('offers signing out in the bar of a screen about a stack this phone is signed in to, for the operator and a member alike', function (NativeComponent $screen): void {
    expect(theBarsLabelsOn($screen))->toContain(__('connection.sign_out'));
})->with([
    'the operator' => fn(): NativeComponent => anOperatorScreenSigningOut(aKeychainSigningOutAs(Whose::theOperator()), AStackToSignOutOf::hearing()),
    'a member' => fn(): NativeComponent => aMembersScreenSigningOut(aKeychainSigningOutAs(Whose::member('ada')), AStackToSignOutOf::hearing()),
]);

it('offers no signing out where this phone holds no session for the stack', function (): void {
    expect(theBarsLabelsOn(anOperatorScreenSigningOut(AKeychainInMemory::working(), AStackToSignOutOf::hearing())))->not->toContain(__('connection.sign_out'));
});

it('asks the stack to end the session, forgets it, keeps the pairing, and returns to signing in saying whether the stack heard', function (WhatSigningOutCameTo $came): void {
    $signing = AStackToSignOutOf::answering($came);
    $keychain = aKeychainSigningOutAs(Whose::theOperator());
    $stacks = StacksInMemory::holding(theStackSignedOutOf());
    $screen = anOperatorScreenSigningOut($keychain, $signing, $stacks);

    $screen->signOut();

    expect($signing->ended())->toBe(['a-session-not-a-secret'])
        ->and($keychain->isHolding(theStackSignedOutOf()->id()))->toBeFalse()
        ->and($stacks->configured()->knows(theStackSignedOutOf()->id()))->toBeTrue()
        ->and($screen->getNavigationIntent()?->uri)->toBe(AStacksScreen::SignIn->forTheStack(theStackSignedOutOf()->id()))
        ->and($screen->getNavigationIntent()?->data)->toBe([AStacksScreen::SIGNING_OUT_CAME_TO => $came->value]);
})->with([
    'heard' => [WhatSigningOutCameTo::Heard],
    'unheard' => [WhatSigningOutCameTo::Unheard],
]);

it('signs a member out as it signs the operator out', function (): void {
    $keychain = aKeychainSigningOutAs(Whose::member('ada'));
    $signing = AStackToSignOutOf::hearing();
    $screen = aMembersScreenSigningOut($keychain, $signing);

    $screen->signOut();

    expect($signing->ended())->toBe(['a-session-not-a-secret'])
        ->and($keychain->isHolding(theStackSignedOutOf()->id()))->toBeFalse()
        ->and($screen->getNavigationIntent()?->uri)->toBe(AStacksScreen::SignIn->forTheStack(theStackSignedOutOf()->id()));
});

it('returns to signing in saying the person signed out, and whether the house heard it', function (WhatSigningOutCameTo $came, HowTheSignInWent $went, string $title, string $body): void {
    $screen = theSignInAfterSigningOut($came);
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($screen->went())->toBe($went)
        ->and($screen->mayTry())->toBeTrue()
        ->and($said)->toContain($title)
        ->and($said)->toContain($body);
})->with([
    'heard' => [WhatSigningOutCameTo::Heard, HowTheSignInWent::SignedOut, 'You signed out.', 'Sign in again whenever you like.'],
    'unheard' => [WhatSigningOutCameTo::Unheard, HowTheSignInWent::SignedOutUnheard, 'You signed out on this phone.', 'The house could not be told, so this sign-in keeps working elsewhere until it runs out.'],
]);

it('opens the sign-in as it always did where signing out did not open it', function (): void {
    $keychain = AKeychainInMemory::working();
    $screen = new SignIntoAStack(
        ADoorThatWasKnockedOn::opening(Session::of('a-session-not-a-secret'), Instant::atEpochSeconds(1_789_380_000)),
        $keychain,
        AWayInRemembered::nowhere(),
        AroundThePhone::holding(StacksInMemory::holding(theStackSignedOutOf()), storage: $keychain),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
    );
    $screen->setParams(['stack' => theStackSignedOutOf()->id()->stored()]);

    $screen->mount();

    expect($screen->went())->toBe(HowTheSignInWent::NotYet);
});
