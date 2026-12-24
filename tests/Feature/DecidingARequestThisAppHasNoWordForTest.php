<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowARequestStands;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfRequest;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Requested;
use Modules\Kernel\Api\RequestId;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Size;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\Waiting;
use Modules\Kernel\Api\Wanted;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatTheHouseholdAsked;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AHouseholdThatAsked;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\WhatThePhoneKeeps;

/** A request waiting on a word this app has none for, beside one waiting for approval. */
function aHouseholdWaitingOnAWordThisAppLacks(): Requested
{
    return Requested::of(
        Wanted::of(RequestId::named('51'), 'Sam', 'A film from a newer stack', KindOfRequest::Film, Size::guessedAt(4_000_000_000), HowARequestStands::said(Waiting::Something)),
        Wanted::of(RequestId::named('52'), 'Robin', 'A film to decide on', KindOfRequest::Film, Size::guessedAt(4_000_000_000), HowARequestStands::said(Waiting::ForApproval)),
    );
}

/** The requests screen, signed in on a stack that answers with `$wanting`. */
function theRequestsScreenLackingAWord(AHouseholdThatAsked $wanting): WhatTheHouseholdAsked
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('n', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new WhatTheHouseholdAsked($wanting, $keychain, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), WhatThePhoneKeeps::noRequestsYet(), FrozenClock::at(Instant::atEpochSeconds(1_790_899_200)));
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('draws a request waiting on a word this app has none for as such, and says to update where the decision would be', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theRequestsScreenLackingAWord(AHouseholdThatAsked::wanting(aHouseholdWaitingOnAWordThisAppLacks())));

    expect($drawn->said())->toContain('A film from a newer stack', __(TheWordsForSomethingElse::SAID), __(TheWordsForSomethingElse::NOT_OFFERED))
        ->and(array_count_values($drawn->offers())[Catalogue::words()->for('household.approve')] ?? 0)->toBe(1)
        ->and(array_count_values($drawn->said())[Catalogue::words()->for(TheWordsForSomethingElse::NOT_OFFERED)] ?? 0)->toBe(1);
});

it('neither approves nor turns down a request waiting on a word this app has none for', function (): void {
    $wanting = AHouseholdThatAsked::wanting(aHouseholdWaitingOnAWordThisAppLacks());
    $screen = theRequestsScreenLackingAWord($wanting);
    $screen->approve('51');
    $screen->wouldDecline('51');
    $screen->decline();

    expect($wanting->whatItWasToldWasDecided())->toBe([])
        ->and($screen->turningDown())->toBeNull();
});
