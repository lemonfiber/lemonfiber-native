<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMember;
use Modules\Kernel\Api\AMomentOfTheirWayIn;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ASignOut;
use Modules\Kernel\Api\AWayIn;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowAMemberGetsIn;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\HowSomebodyGetsIn;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatHappenedToTheirWayIn;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhereAMemberStands;
use Modules\Kernel\Api\WhereAPasswordWasChosen;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheyAccept;
use Modules\Kernel\Api\WhereTheyWereSignedOut;
use Modules\Kernel\Api\WhetherACodeIsWanted;
use Modules\Kernel\Api\WhetherADeviceIsLost;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhoWasSwitchedOff;
use Modules\Kernel\Api\WhoWasTakenBack;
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

const THE_PAGE = 'https://films.example/in/a-made-up-link';

const THE_APPS_LINK = 'lemonfiber://join?stack=abc';

/** @return array{AnInvitationToHand, WhereTheInvitationStands, WhetherTheyCanAsk, WhoWasTakenBack, WhoWasSwitchedOff} */
function whatAnnaIsAnsweredWith(string $appsLink, WhereTheInvitationStands $standing): array
{
    $address = AnAddressToHand::at('http://films.example:8096', 'The number can change');

    return [
        AnInvitationToHand::to('anna', $appsLink === '' ? $address : AnAddressToHand::joinable($address, $appsLink), 48),
        $standing,
        WhetherTheyCanAsk::Made,
        WhoWasTakenBack::of(),
        WhoWasSwitchedOff::of(),
    ];
}

/** What the stack answers for Anna once it is done, with what she gets in with and where she was signed out. */
function annasWayIn(AWayIn $wayIn, string $appsLink = '', WhereTheInvitationStands $standing = WhereTheInvitationStands::Made, ASignOut ...$signedOut): AnInvitation
{
    return AnInvitation::carriedOut(...whatAnnaIsAnsweredWith($appsLink, $standing))->lettingInBy($wayIn)->signingOut(WhereTheyWereSignedOut::of(...$signedOut));
}

/** What the stack answers for Anna where it only says what it would do. */
function whatWouldBeDoneForAnna(WhereTheInvitationStands $standing = WhereTheInvitationStands::Made, ASignOut ...$signedOut): AnInvitation
{
    return AnInvitation::rehearsed(...whatAnnaIsAnsweredWith('', $standing))->signingOut(WhereTheyWereSignedOut::of(...$signedOut));
}

/** A line of the catalogue under the given one, as the message writes them. */
function theSentenceThen(string $key, string $line): string
{
    $said = __($key, ['name' => 'anna']);

    return sprintf("%s\n%s", is_string($said) ? $said : $key, $line);
}

function aPageForTwoDays(WhetherTypingIsEncrypted $typing = WhetherTypingIsEncrypted::Encrypted): AWayIn
{
    return AWayIn::by(THE_PAGE, Instant::atEpochSeconds(1798466400 + 2 * 86400), $typing);
}

/** @param WhatBecameOfTheWork<AnInvitation> ...$answers */
function aStackWithAnnaIn(WhatBecameOfTheWork ...$answers): AStackThatInvites
{
    return AStackThatInvites::answering(...$answers)->holding(TheMembers::of(AMember::joined('anna')));
}

function theScreenThatGivesAWayIn(AStackThatInvites $inviting, ?AShareSheetThatWasOffered $sharing = null): AskingSomebodyIn
{
    $stack = Stack::of(StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))), StackName::of('The loft'), Address::of('https://192.168.1.42:8443'), Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)));
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new AskingSomebodyIn(
        $inviting,
        ACodeOfWhatItWasGiven::working(),
        $sharing ?? AShareSheetThatWasOffered::working(),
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

/** The screen once the invitation the stack answers came back. */
function theScreenOnceAnswered(AnInvitation $invitation, ?AShareSheetThatWasOffered $sharing = null): AskingSomebodyIn
{
    $screen = theScreenThatGivesAWayIn(aStackWithAnnaIn(WhatBecameOfTheWork::answered($invitation)), $sharing);
    $screen->name = 'anna';
    $screen->offer();

    return $screen;
}

/** The text the phone's sharing was given. */
function theMessagePassedOn(AShareSheetThatWasOffered $sharing): string
{
    return $sharing->passed()?->text() ?? '';
}

it('hands over the app\'s link first, then the page with how long it works, then the address to sign in at afterwards', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenOnceAnswered(annasWayIn(aPageForTwoDays(), appsLink: THE_APPS_LINK)))->said();
    $places = array_map(static fn(string $line): int|false => array_search($line, $said, strict: true), [THE_APPS_LINK, THE_PAGE, 'http://films.example:8096']);
    $inOrder = $places;
    sort($inOrder);

    expect(array_filter($places, is_int(...)))->toHaveCount(3)
        ->and($places)->toBe($inOrder)
        ->and($said)->toContain(
            __('stacks.invitation.to_join'),
            __('stacks.invitation.page.heading'),
            __('stacks.invitation.page.until', ['until' => trans_choice('health.in.days', 2)]),
            __('stacks.invitation.page.they_sign_in'),
            'The number can change',
        );
});

it('says whether what is typed on the page is encrypted', function (WhetherTypingIsEncrypted $typing, string $said, string $unsaid): void {
    $drawn = WhatTheDeviceWouldDraw::by(theScreenOnceAnswered(annasWayIn(aPageForTwoDays($typing))))->said();

    expect($drawn)->toContain(__($said))
        ->and($drawn)->not->toContain(__($unsaid));
})->with([
    'encrypted' => [WhetherTypingIsEncrypted::Encrypted, 'stacks.invitation.page.encrypted', 'stacks.invitation.page.in_the_clear'],
    'in the clear' => [WhetherTypingIsEncrypted::InTheClear, 'stacks.invitation.page.in_the_clear', 'stacks.invitation.page.encrypted'],
]);

it('draws no page, no line about one and no code where the stack sent no link', function (): void {
    $screen = theScreenOnceAnswered(annasWayIn(AWayIn::none()));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain('http://films.example:8096')
        ->and($said)->not->toContain(__('stacks.invitation.page.heading'))
        ->and($said)->not->toContain(__('stacks.invitation.page.they_sign_in'))
        ->and($said)->not->toContain(__('stacks.invitation.one_time.shown_once'))
        ->and($screen->howItIsGoing()->invitation?->wayIn?->web)->toBeNull();
});

it('asks for a one-time code only where the switch was on when the rehearsal was asked for, and says one comes', function (): void {
    $inviting = aStackWithAnnaIn(WhatBecameOfTheWork::answered(whatWouldBeDoneForAnna()), WhatBecameOfTheWork::answered(whatWouldBeDoneForAnna()));
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->name = 'anna';
    $screen->offer();
    $without = [$inviting->rehearsedWith()?->code(), WhatTheDeviceWouldDraw::by($screen)->said()];
    $screen->inviteCodeTurned();
    $screen->offer();
    $with = [$inviting->rehearsedWith()?->code(), WhatTheDeviceWouldDraw::by($screen)->said()];

    expect($without[0])->toBe(WhetherACodeIsWanted::Unwanted)
        ->and($without[1])->not->toContain(__('stacks.invitation.one_time.comes'))
        ->and($with[0])->toBe(WhetherACodeIsWanted::Wanted)
        ->and($with[1])->toContain(__('stacks.invitation.one_time.comes'));
});

it('shows the one-time code in two groups, and puts it in the message only where told to', function (): void {
    $sharing = AShareSheetThatWasOffered::working();
    $screen = theScreenOnceAnswered(annasWayIn(AWayIn::withACode(aPageForTwoDays(), 'bcdfghjkmn'), appsLink: THE_APPS_LINK), $sharing);
    $said = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->passOn();
    $without = theMessagePassedOn($sharing);
    $screen->theCodeGoesAlongTurned();
    $screen->passOn();
    $with = theMessagePassedOn($sharing);

    expect($said)->toContain('bcdfg hjkmn', __('stacks.invitation.one_time.go_along_is', ['name' => 'anna']))
        ->and($without)->not->toContain('bcdfg')
        ->and($with)->toContain(theSentenceThen('stacks.invitation.one_time.covering', 'bcdfg hjkmn'));
});

it('writes the page first in the message, then where to sign in, then the app\'s link, and asks to keep it private', function (): void {
    $sharing = AShareSheetThatWasOffered::working();
    theScreenOnceAnswered(annasWayIn(aPageForTwoDays(), appsLink: THE_APPS_LINK), $sharing)->passOn();
    $keep = __('stacks.invitation.page.keep');

    expect($keep)->toBeString()
        ->and(theMessagePassedOn($sharing))->toBe(implode("\n\n", [
            trans_choice('stacks.invitation.page.covering', 48, ['name' => 'anna', 'stack' => 'The loft']),
            THE_PAGE,
            theSentenceThen('stacks.invitation.page.after', 'http://films.example:8096'),
            'The number can change',
            theSentenceThen('stacks.invitation.page.joining', THE_APPS_LINK),
            is_string($keep) ? $keep : '',
        ]));
});

it('gives a new way in at once where no device is lost, and says where they are signed out', function (): void {
    $inviting = aStackWithAnnaIn(WhatBecameOfTheWork::answered(annasWayIn(
        aPageForTwoDays(),
        '',
        WhereTheInvitationStands::Reset,
        ASignOut::at(WhereASessionStands::MediaServer, HowASignOutWent::SignedOut, 'Jellyfin'),
        ASignOut::at(WhereASessionStands::RequestService, HowASignOutWent::StillSignedIn, 'Seerr'),
        ASignOut::at(WhereASessionStands::Lemonfiber, HowASignOutWent::NotKnown, 'lemonfiber itself'),
    )));
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $screen->resetCodeTurned();
    $screen->giveANewWayIn();
    $signedOut = $screen->howItIsGoing()->invitation?->signedOut;
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($inviting->asked())->toBe(['reset'])
        ->and([$inviting->resetWith()?->code(), $inviting->resetWith()?->device()])->toBe([WhetherACodeIsWanted::Wanted, WhetherADeviceIsLost::NoneLost])
        ->and([$signedOut?->would, $signedOut?->signedOut, $signedOut?->stillIn, $signedOut?->notKnown])->toBe([[], ['Jellyfin'], ['Seerr'], ['lemonfiber itself']])
        ->and($said)->toContain('Jellyfin', 'Seerr', 'lemonfiber itself', THE_PAGE, __('stacks.invitation.lost.if_lost'));
});

it('says first what a reset for a lost device does at each place, and does it only after a yes to that', function (): void {
    $place = ASignOut::at(WhereASessionStands::RequestService, HowASignOutWent::SignedOut, 'Everybody signs in to Seerr again');
    $inviting = aStackWithAnnaIn(
        WhatBecameOfTheWork::answered(whatWouldBeDoneForAnna(WhereTheInvitationStands::Reset, $place)),
        WhatBecameOfTheWork::answered(annasWayIn(aPageForTwoDays(), '', WhereTheInvitationStands::Reset, $place)),
    );
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $screen->lostDeviceTurned();
    $screen->giveANewWayIn();
    $before = WhatTheDeviceWouldDraw::by($screen);
    $askedBefore = $inviting->asked();
    $screen->agreeToTheReset();
    $after = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->agreeToTheReset();

    expect($askedBefore)->toBe(['would-reset'])
        ->and($before->said())->toContain('Everybody signs in to Seerr again', __('stacks.invitation.lost.rehearsed', ['name' => 'anna']), __('stacks.invitation.lost.stops', ['name' => 'anna']), __('stacks.invitation.sign_out.would'))
        ->and($before->said())->not->toContain(__('stacks.invitation.sign_out.signed-out'))
        ->and($before->said())->not->toContain(THE_PAGE)
        ->and($before->offers())->toContain(__('stacks.invitation.take_it_off'))
        ->and($before->offers())->not->toContain(__('stacks.invitation.send', ['name' => 'anna']))
        ->and($inviting->asked())->toBe(['would-reset', 'reset'])
        ->and($inviting->resetWith()?->device())->toBe(WhetherADeviceIsLost::Lost)
        ->and($after)->toContain(THE_PAGE, __('stacks.invitation.sign_out.signed-out'))
        ->and($after)->not->toContain(__('stacks.invitation.lost.if_lost'));
});

it('offers the same reset again beneath the stack\'s own ways out where one for a lost device was refused', function (): void {
    $refused = WhatBecameOfTheWork::refused(ARefusalInItsWords::said('No new way in could be made', 'The account is switched off', WhatTheRefusalNamed::nothing(), Remedy::pointing('Run this on the machine itself', 'lemonfiber reissue anna --lost')));
    $inviting = aStackWithAnnaIn($refused, $refused, $refused);
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $screen->giveANewWayIn();
    $plain = WhatTheDeviceWouldDraw::by($screen)->offers();
    $plainly = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->startAgain();
    $screen->wouldGiveANewWayIn('anna');
    $screen->resetCodeTurned();
    $screen->lostDeviceTurned();
    $screen->giveANewWayIn();
    $lost = WhatTheDeviceWouldDraw::by($screen);
    $screen->resetAgain();

    expect($plain)->not->toContain(__('stacks.invitation.lost.again'))
        ->and($lost->offers())->toContain(__('stacks.invitation.lost.again'))
        ->and($lost->said())->toContain('The account is switched off', 'lemonfiber reissue anna --lost')
        ->and($lost->said())->not->toContain(__('stacks.invitation.refused', ['name' => 'anna']))
        ->and($plainly)->toContain(__('stacks.invitation.refused', ['name' => 'anna']))
        ->and($inviting->asked())->toBe(['reset', 'would-reset', 'would-reset'])
        ->and([$inviting->resetWith()?->who()->name(), $inviting->resetWith()?->code(), $inviting->resetWith()?->device()])->toBe(['anna', WhetherACodeIsWanted::Wanted, WhetherADeviceIsLost::Lost]);
});

it('reads who is in again once a reset was given, refused or ended without a word, since each can have changed it', function (WhatBecameOfTheWork $became): void {
    $inviting = aStackWithAnnaIn($became);
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $screen->answer();
    $before = $inviting->readings();
    $screen->giveANewWayIn();
    $screen->answer();
    $screen->answer();

    expect([$before, $inviting->readings()])->toBe([1, 2]);
})->with([
    'given' => [WhatBecameOfTheWork::answered(annasWayIn(aPageForTwoDays(), '', WhereTheInvitationStands::Reset))],
    'refused' => [WhatBecameOfTheWork::refused(ARefusalInItsWords::said('No new way in could be made', 'The account is switched off', WhatTheRefusalNamed::nothing()))],
    'ended' => [WhatBecameOfTheWork::noOutcome()],
]);

it('does nothing on a tap with no reset in hand, and forgets both switches when somebody is let be', function (): void {
    $inviting = aStackWithAnnaIn();
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->resetAgain();
    $screen->agreeToTheReset();
    $screen->wouldGiveANewWayIn('anna');
    $screen->resetCodeTurned();
    $screen->lostDeviceTurned();
    $screen->neverMind();

    expect($inviting->asked())->toBe([])
        ->and([$screen->member, $screen->resetGivesACode, $screen->aDeviceIsLost])->toBe(['', false, false]);
});

/** Two days before the screen's moment, or two days after it. */
function twoDaysOff(int $which): Instant
{
    return Instant::atEpochSeconds(1798466400 + $which * 2 * 86400);
}

/** The screen's list, with Anna getting in that way. */
function theListWhereAnnaGetsIn(HowAMemberGetsIn $getsIn): WhatTheDeviceWouldDraw
{
    return WhatTheDeviceWouldDraw::by(theScreenThatGivesAWayIn(AStackThatInvites::answering()->holding(TheMembers::of(AMember::joined('anna')->gettingIn($getsIn)))));
}

it('shows in the list how somebody gets in, in the stack\'s sentence, with each moment as a span from now', function (WhatHappenedToTheirWayIn $what, int $which, string $said): void {
    $drawn = theListWhereAnnaGetsIn(HowAMemberGetsIn::said(HowSomebodyGetsIn::Code, 'On a one-time code, without a password yet', AMomentOfTheirWayIn::of($what, twoDaysOff($which))));

    expect($drawn->said())->toContain('On a one-time code, without a password yet', __($said, ['when' => trans_choice($which < 0 ? 'health.ago.days' : 'health.in.days', 2)]))
        ->and($drawn->offers())->toContain(__('stacks.invitation.would_take_it_off', ['name' => 'anna']));
})->with([
    'on the page' => [WhatHappenedToTheirWayIn::choosingAt(WhereAPasswordWasChosen::Page), -1, 'stacks.invitation.gets_in.chose_on_the_page'],
    'in the app' => [WhatHappenedToTheirWayIn::choosingAt(WhereAPasswordWasChosen::App), -1, 'stacks.invitation.gets_in.chose_in_the_app'],
    'at the media server' => [WhatHappenedToTheirWayIn::choosingAt(WhereAPasswordWasChosen::MediaServer), -1, 'stacks.invitation.gets_in.chose_at_the_media_server'],
    'somewhere without a word' => [WhatHappenedToTheirWayIn::choosingAt(WhereAPasswordWasChosen::Something), -1, 'stacks.invitation.gets_in.chose'],
    'code used' => [WhatHappenedToTheirWayIn::UsedTheirCode, -1, 'stacks.invitation.gets_in.used_their_code'],
    'invited' => [WhatHappenedToTheirWayIn::WasInvited, -1, 'stacks.invitation.gets_in.invited'],
    'link good' => [WhatHappenedToTheirWayIn::TheirLinkEnds, 1, 'stacks.invitation.gets_in.link_works'],
    'link run out' => [WhatHappenedToTheirWayIn::TheirLinkEnds, -1, 'stacks.invitation.gets_in.link_ran_out'],
    'tried' => [WhatHappenedToTheirWayIn::WasTried, -1, 'stacks.invitation.gets_in.tried'],
    'locked' => [WhatHappenedToTheirWayIn::WasLocked, -1, 'stacks.invitation.gets_in.locked'],
    'lock running' => [WhatHappenedToTheirWayIn::TheLockEnds, 1, 'stacks.invitation.gets_in.lock_ends'],
    'lock over' => [WhatHappenedToTheirWayIn::TheLockEnds, -1, 'stacks.invitation.gets_in.lock_ended'],
]);

it('says an account is locked, in the stack\'s sentence, beside how they get in', function (): void {
    $said = theListWhereAnnaGetsIn(HowAMemberGetsIn::lockedOut(
        HowAMemberGetsIn::said(HowSomebodyGetsIn::Password, 'With a password of their own'),
        'Locked after wrong passwords',
        AMomentOfTheirWayIn::of(WhatHappenedToTheirWayIn::WasLocked, twoDaysOff(-1)),
        AMomentOfTheirWayIn::of(WhatHappenedToTheirWayIn::TheLockEnds, twoDaysOff(1)),
    ))->said();

    expect($said)->toContain('Locked after wrong passwords', 'With a password of their own', __('stacks.invitation.gets_in.locked', ['when' => trans_choice('health.ago.days', 2)]), __('stacks.invitation.gets_in.lock_ends', ['when' => trans_choice('health.in.days', 2)]));
});

it('refuses a way in or a lock the stack gave no sentence for, and says nothing where it said nothing', function (): void {
    expect(static fn(): HowAMemberGetsIn => HowAMemberGetsIn::said(HowSomebodyGetsIn::Open, ' '))->toThrow(InvitationSaysNothing::class, '`way_said`')
        ->and(static fn(): HowAMemberGetsIn => HowAMemberGetsIn::lockedOut(HowAMemberGetsIn::unsaid(), ' '))->toThrow(InvitationSaysNothing::class, '`locked`')
        ->and([HowAMemberGetsIn::unsaid()->way(), HowAMemberGetsIn::unsaid()->inTheStacksWords(), [...HowAMemberGetsIn::unsaid()]])->toBe([HowSomebodyGetsIn::NotKnown, '', []]);
});

it('never passes an invitation on without the address to sign in at afterwards', function (AWayIn $wayIn, string $appsLink, bool $withTheCode): void {
    $sharing = AShareSheetThatWasOffered::working();
    $screen = theScreenOnceAnswered(annasWayIn($wayIn, appsLink: $appsLink), $sharing);

    if ($withTheCode) {
        $screen->theCodeGoesAlongTurned();
    }

    $screen->passOn();

    expect(explode("\n", theMessagePassedOn($sharing)))->toContain('http://films.example:8096')
        ->and(static fn(): AnInvitationToHand => AnInvitationToHand::to('anna', AnAddressToHand::none(), 48))->toThrow(InvitationSaysNothing::class, '`address`');
})->with([
    'a link' => [aPageForTwoDays(), '', false],
    'a link and the app\'s' => [aPageForTwoDays(), THE_APPS_LINK, false],
    'a link and a code' => [AWayIn::withACode(aPageForTwoDays(), 'bcdfghjkmn'), THE_APPS_LINK, true],
    'no link' => [AWayIn::none(), '', false],
]);

it('says a reset nobody takes up switches the account off and keeps it, and draws neither the form nor what an invitation allows', function (): void {
    $screen = theScreenThatGivesAWayIn(aStackWithAnnaIn(WhatBecameOfTheWork::answered(annasWayIn(aPageForTwoDays(), '', WhereTheInvitationStands::Reset))));
    $before = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->wouldGiveANewWayIn('anna');
    $screen->giveANewWayIn();
    $after = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->startAgain();
    $again = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($after)->toContain(trans_choice('stacks.invitation.reset_lapses', 48))
        ->and($after)->not->toContain(trans_choice('stacks.invitation.lapses', 48))
        ->and($before)->toContain(__('stacks.invitation.one_time.ask_is'))
        ->and($again)->toContain(__('stacks.invitation.one_time.ask_is'));

    foreach (['stacks.invitation.one_time.ask_is', 'stacks.invitation.grants', 'stacks.invitation.grants_nothing', 'stacks.invitation.nobody_withdrawn'] as $ofAnInvitation) {
        expect($after)->not->toContain(__($ofAnInvitation));
    }
});

it('says where somebody stands beside how they get in only where it says more', function (AMember $anna, string $standing, bool $isSaid): void {
    $said = static fn(AMember $member): array => WhatTheDeviceWouldDraw::by(theScreenThatGivesAWayIn(AStackThatInvites::answering()->holding(TheMembers::of($member))))->said();
    $getsIn = HowAMemberGetsIn::said(HowSomebodyGetsIn::Password, 'With a password of their own');

    expect(in_array(__($standing), $said($anna->gettingIn($getsIn)), strict: true))->toBe($isSaid)
        ->and($said($anna))->toContain(__($standing));
})->with([
    'in the household' => [AMember::joined('anna'), 'stacks.invitation.member.active', false],
    'invited' => [AMember::stillInvited('anna'), 'stacks.invitation.member.invited', false],
    'switched off' => [AMember::joined('anna', WhereAMemberStands::Suspended), 'stacks.invitation.member.suspended', true],
    'lapsed' => [AMember::stillInvited('anna', WhereAMemberStands::Lapsed), 'stacks.invitation.member.expired', true],
]);

it('says once that they can ask for things, where what the invitation allows says it already', function (): void {
    $invitation = annasWayIn(aPageForTwoDays())->granting(WhatWasGranted::granted(TheLibraries::of('Films'), WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::Made, 'A limit holds back what is rated above it', ''));
    $times = static fn(AnInvitation $answered): int => count(array_keys(WhatTheDeviceWouldDraw::by(theScreenOnceAnswered($answered))->said(), __('stacks.invitation.asking.made'), strict: true));

    expect($times($invitation))->toBe(1)
        ->and($times(annasWayIn(aPageForTwoDays())))->toBe(1);
});

it('reads who is in again once somebody was given a new way in', function (): void {
    $inviting = aStackWithAnnaIn(WhatBecameOfTheWork::answered(annasWayIn(aPageForTwoDays(), '', WhereTheInvitationStands::Reset)));
    $screen = theScreenThatGivesAWayIn($inviting);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->wouldGiveANewWayIn('anna');
    $before = $inviting->readings();
    $screen->giveANewWayIn();
    WhatTheDeviceWouldDraw::by($screen);

    expect($inviting->readings())->toBe($before + 1);
});

it('offers to go ahead for a lost device where the rehearsal was refused, once, and not after a refused yes', function (): void {
    $refused = WhatBecameOfTheWork::refused(ARefusalInItsWords::said('Their password is elsewhere', 'Nothing was reset', WhatTheRefusalNamed::nothing(), Remedy::pointing('This signs the lost device out', 'lemonfiber reissue anna --lost --confirm')));
    $inviting = aStackWithAnnaIn($refused, $refused);
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->goAheadForTheLostDevice();
    $screen->wouldGiveANewWayIn('anna');
    $screen->lostDeviceTurned();
    $screen->giveANewWayIn();
    $before = WhatTheDeviceWouldDraw::by($screen)->offers();
    $askedBefore = $inviting->asked();
    $screen->goAheadForTheLostDevice();
    $after = WhatTheDeviceWouldDraw::by($screen)->offers();
    $screen->goAheadForTheLostDevice();

    expect($before)->toContain(__('stacks.invitation.lost.go_ahead'), __('stacks.invitation.lost.again'))
        ->and($askedBefore)->toBe(['would-reset'])
        ->and($after)->not->toContain(__('stacks.invitation.lost.go_ahead'))
        ->and($after)->toContain(__('stacks.invitation.lost.again'))
        ->and($inviting->asked())->toBe(['would-reset', 'reset'])
        ->and($inviting->resetWith()?->device())->toBe(WhetherADeviceIsLost::Lost);
});

it('offers no going ahead where a reset for no lost device was refused', function (): void {
    $refused = WhatBecameOfTheWork::refused(ARefusalInItsWords::said('Their password is elsewhere', 'Nothing was reset', WhatTheRefusalNamed::nothing()));
    $inviting = aStackWithAnnaIn($refused);
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $screen->giveANewWayIn();
    $screen->goAheadForTheLostDevice();

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(__('stacks.invitation.lost.go_ahead'))
        ->and($inviting->asked())->toBe(['reset']);
});

it('says where an account held elsewhere is, whether they accepted, and offers only to shut a lost device out', function (): void {
    $inviting = AStackThatInvites::answering()->holding(TheMembers::of(AMember::stillInvited('anna')->gettingIn(HowAMemberGetsIn::withAnAccountAt('accounts.example', hasAccepted: false))));
    $screen = theScreenThatGivesAWayIn($inviting);
    $screen->wouldGiveANewWayIn('anna');
    $picked = WhatTheDeviceWouldDraw::by($screen);
    $screen->lostDeviceTurned();
    $lost = WhatTheDeviceWouldDraw::by($screen)->offers();

    expect($picked->said())->toContain(__('stacks.invitation.elsewhere.not_accepted', ['host' => 'accounts.example']), __('stacks.invitation.elsewhere.no_reset', ['host' => 'accounts.example']))
        ->and($picked->said())->not->toContain(__('stacks.invitation.taking_it_off_means', ['name' => 'anna']))
        ->and($picked->offers())->not->toContain(__('stacks.invitation.take_it_off'))
        ->and($picked->offers())->not->toContain(__('stacks.invitation.lost.see'))
        ->and($lost)->toContain(__('stacks.invitation.lost.see'))
        ->and($lost)->not->toContain(__('stacks.invitation.take_it_off'))
        ->and(theListWhereAnnaGetsIn(HowAMemberGetsIn::withAnAccountAt('accounts.example', hasAccepted: true))->said())->toContain(__('stacks.invitation.elsewhere.gets_in', ['host' => 'accounts.example']));
});

it('says an invitation accepted elsewhere is accepted there, and never speaks of choosing a password', function (bool $before): void {
    $sharing = AShareSheetThatWasOffered::working();
    $screen = theScreenOnceAnswered(annasWayIn(AWayIn::none())->acceptedAt(WhereTheyAccept::at('accounts.example', $before)), $sharing);
    $said = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->passOn();
    $message = theMessagePassedOn($sharing);
    $shared = __('stacks.invitation.elsewhere.shared_before');

    expect($said)->toContain(
        __('stacks.invitation.elsewhere.invited', ['name' => 'anna']),
        __('stacks.invitation.elsewhere.accepts', ['host' => 'accounts.example']),
        trans_choice('stacks.invitation.elsewhere.lapses', 48),
        __('stacks.invitation.elsewhere.code'),
    )
        ->and($said)->not->toContain(__('stacks.invitation.standing.made', ['name' => 'anna']))
        ->and($said)->not->toContain(__('stacks.invitation.code'))
        ->and($said)->not->toContain(trans_choice('stacks.invitation.lapses', 48))
        ->and(in_array($shared, $said, strict: true))->toBe($before)
        ->and(str_starts_with($message, trans_choice('stacks.invitation.elsewhere.covering', 48, ['stack' => 'The loft', 'host' => 'accounts.example'])))->toBeTrue()
        ->and($message)->toContain('http://films.example:8096');
})->with(['shared by nobody before' => [false], 'shared before' => [true]]);

it('says of somebody already in, whose account is held elsewhere, only that they are in', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenOnceAnswered(annasWayIn(AWayIn::none(), '', WhereTheInvitationStands::Joined)->acceptedAt(WhereTheyAccept::at('accounts.example', wasSharedBefore: true))))->said();

    expect($said)->toContain(__('stacks.invitation.standing.joined', ['name' => 'anna']))
        ->and($said)->not->toContain(__('stacks.invitation.elsewhere.accepts', ['host' => 'accounts.example']))
        ->and($said)->not->toContain(__('stacks.invitation.elsewhere.shared_before'));
});
