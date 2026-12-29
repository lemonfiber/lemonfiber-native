<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhetherTheyCanAsk;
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

// An invitation the stack rehearsed in a word this app has no word for: shown,
// and not sent from here.

/** A rehearsal of Anna's invitation, with one word of it a word this app has no word for. */
function annasRehearsalSaying(WhatBecomesOfUnrated $unrated, WhetherTheyCanAsk $linked, ?HowTheHouseholdAsks $asking): AnInvitation
{
    $invitation = AnInvitation::rehearsed(
        AnInvitationToHand::to('anna', AnAddressToHand::at('http://192.168.1.42:8096', 'The number can change when the router restarts'), 72),
        WhereTheInvitationStands::Made,
        $linked,
        WhoWasTakenBack::of(),
        WhoWasSwitchedOff::of(),
    );
    $granted = WhatWasGranted::granted(TheLibraries::of('Films'), $unrated, $linked, 'A limit holds back what is rated above it, and nothing else', 'PG-13');

    return $invitation->granting($asking instanceof HowTheHouseholdAsks ? $granted->holdingTheirAskingTo($asking) : $granted);
}

/** The screen, with Anna typed in and the stack's rehearsal answered. */
function annaRehearsedInAnUnnamedWord(AStackThatInvites $inviting): AskingSomebodyIn
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('i', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());

    $screen = new AskingSomebodyIn(
        $inviting,
        ACodeOfWhatItWasGiven::working(),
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
    $screen->name = 'anna';
    $screen->libraries = 'Films';
    $screen->offer();
    $screen->whileItRuns();
    $screen->howItIsGoing();

    return $screen;
}

it('shows a rehearsal in a word this app has no word for, says the app must be updated to send it, and sends nothing', function (WhatBecomesOfUnrated $unrated, WhetherTheyCanAsk $linked, ?HowTheHouseholdAsks $asking): void {
    $rehearsal = annasRehearsalSaying($unrated, $linked, $asking);
    $inviting = AStackThatInvites::answering(WhatBecameOfTheWork::underway(Job::named('j-1')), WhatBecameOfTheWork::answered($rehearsal));
    $screen = annaRehearsedInAnUnnamedWord($inviting);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    $screen->send();

    expect(implode("\n", $drawn->said()))->toContain(__(TheWordsForSomethingElse::SAID), __(TheWordsForSomethingElse::NOT_OFFERED), 'Films')
        ->and($drawn->offers())->not->toContain(__('stacks.invitation.send', ['name' => 'anna']))
        ->and($inviting->asked())->not->toContain('invite')
        ->and($inviting->agreedTo())->toBeNull();
})->with([
    'what becomes of unrated material' => [WhatBecomesOfUnrated::Something, WhetherTheyCanAsk::NotTried, null],
    'whether they can ask' => [WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::Something, null],
    'how their asking is held' => [WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::NotTried, HowTheHouseholdAsks::Something],
]);

it('sends the same rehearsal once every word of it is one this app reads', function (): void {
    $rehearsal = annasRehearsalSaying(WhatBecomesOfUnrated::HeldBack, WhetherTheyCanAsk::NotTried, null);
    $inviting = AStackThatInvites::answering(WhatBecameOfTheWork::underway(Job::named('j-1')), WhatBecameOfTheWork::answered($rehearsal));
    $screen = annaRehearsedInAnUnnamedWord($inviting);

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->toContain(__('stacks.invitation.send', ['name' => 'anna']));

    $screen->send();

    expect($inviting->agreedTo())->not->toBeNull();
});

it('chooses no rule for unrated material this app has no word for', function (): void {
    $screen = annaRehearsedInAnUnnamedWord(AStackThatInvites::answering());

    $screen->unratedIs(TheWordsForSomethingElse::WORD);

    expect($screen->unrated)->toBe('');
});
