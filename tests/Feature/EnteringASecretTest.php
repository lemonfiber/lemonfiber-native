<?php

declare(strict_types=1);

use Modules\Kernel\Api\AChoice;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\AServiceReadingIt;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\ASetting;
use Modules\Kernel\Api\ASettingChange;
use Modules\Kernel\Api\ASettingValue;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheChoices;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\TheSecretsRead;
use Modules\Kernel\Api\TheServicesReadingIt;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingAsChanged;
use Modules\Kernel\Api\TheSettingsRead;
use Modules\Kernel\Api\WhatAChoiceNeeds;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatBecameOfAMoveInPlace;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatFollowedTheAct;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatTheSettingRunDid;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhoseASettingIs;
use Modules\Operator\Internal\Screens\WhatThisServiceWaitsFor;
use Modules\Operator\Internal\Screens\WhatThisStackRuns;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Tests\Support\AProofNotHeld;
use Tests\Support\AroundThePhone;
use Tests\Support\ASettingChangeAsReported;
use Tests\Support\AStepLeftUnsettled;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\AStackThatSwitches;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\AStackThatTunesItsSettings;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheHealthScreenOfTheLoft;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\WhatThePhoneKeeps;

/** What the operator types for the tunnel's key, which nothing but the one exchange may ever hold. */
const THE_KEY_TYPED_FOR_THE_TUNNEL = 'typed-once-and-never-drawn';

/** The machine a secret is entered on. */
function theMachineASecretIsEnteredOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** The guard's provider, holding nothing yet, among two providers. */
function theProviderTheGuardReads(): ASetting
{
    return ASetting::read('vpn.provider', WhoseASettingIs::theNamespaces('gluetun'), TheServicesReadingIt::these(AServiceReadingIt::of(ServiceId::called('gluetun'), 'VPN_SERVICE_PROVIDER', ASettingValue::nothing())), ASettingValue::nothing())
        ->among(TheChoices::these(AChoice::of('mullvad', WhatAChoiceNeeds::nothing(), open: true), AChoice::of('pia', WhatAChoiceNeeds::nothing(), open: true)));
}

/** The guard held back on its provider and its key. */
function theGuardWaitingForItsKey(): TheServicesSettings
{
    return TheServicesSettings::of(TheSettingsRead::these(theProviderTheGuardReads()), TheSecretsRead::these())
        ->holdingBack(TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('gluetun'), WhatAServiceWaitsFor::aSetting('vpn.provider', 'mullvad', 'pia'), WhatAServiceWaitsFor::aSecret('vpn.key'))));
}

/** The guard's key as the stack says it was entered, held or not. */
function theKeyAsEntered(bool $held = true): TheSecretAsEntered
{
    return TheSecretAsEntered::said(
        'vpn.key',
        WhoseASettingIs::theNamespaces('gluetun'),
        $held,
        WhatTheChangeReaches::said(Services::none(), Services::these(ServiceId::called('gluetun')), Services::none(), TheServicesWaiting::none(), ''),
        TheServicesSettings::of(TheSettingsRead::these(theProviderTheGuardReads()), TheSecretsRead::these()),
    );
}

/** A change to the guard's provider leaving the indexer waiting for its own key, rehearsed or written. */
function aChangeLeavingTheIndexerWaiting(WhatTheSettingRunDid $did): TheSettingAsChanged
{
    $change = ASettingChange::toHold('vpn.provider', 'mullvad');

    return TheSettingAsChanged::said(
        ASettingChangeAsReported::moves($change, ASettingValue::nothing()),
        WhatTheChangeReaches::said(Services::none(), Services::none(), Services::none(), TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('prowlarr'), WhatAServiceWaitsFor::aSecret('indexer.key'))), ''),
        $did,
        AnOffer::named('settings-set:vpn.provider:1'),
        theGuardWaitingForItsKey(),
    );
}

/** The page about the guard, entering its key through `$keeping`, on a phone signed in to it or not. */
function thePageTheKeyIsEnteredOn(EnteringASecret $keeping, ?AStackThatTunesItsSettings $tuning = null, bool $signedIn = true): WhatThisServiceWaitsFor
{
    $stack = theMachineASecretIsEnteredOn();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $tuning ??= AStackThatTunesItsSettings::answering(theGuardWaitingForItsKey(), WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome());
    $screen = new WhatThisServiceWaitsFor($tuning, $keychain, $keeping, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored(), 'about' => 'gluetun']);

    return $screen;
}

/** The key typed into its open field and entered. */
function theKeyTypedAndEntered(WhatThisServiceWaitsFor $screen): void
{
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->openTheSecret('vpn.key');
    $screen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $screen->enterTheSecret();
}

it('offers entering the secret the service waits for, and says before the yes that the stack gives no bound for what it disturbs', function (): void {
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::neverAsked());
    $closed = WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->openTheSecret('vpn.key');
    $open = WhatTheDeviceWouldDraw::by($screen);

    expect($closed->offers())->toContain(__('plugins.waiting.enter_secret', ['secret' => 'vpn.key']))
        ->and($closed->offers())->not->toContain(__('plugins.waiting.enter'))
        ->and($open->offers())->toContain(__('plugins.waiting.enter'), __('plugins.waiting.leave_secret'))
        ->and($open->said())->toContain(__('plugins.waiting.secret_unseen'), __('plugins.waiting.secret_unbounded'))
        ->and($closed->said())->not->toContain(__('plugins.waiting.secret_unbounded'))
        ->and($screen->secretOpen)->toBe('vpn.key');
});

it('sends what is typed once, empties the field before anything is drawn, and never draws it', function (): void {
    $keeping = AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered(theKeyAsEntered()));
    $tuning = AStackThatTunesItsSettings::answering(theGuardWaitingForItsKey(), WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome());
    $screen = thePageTheKeyIsEnteredOn($keeping, $tuning);

    theKeyTypedAndEntered($screen);
    $emptied = $screen->secretTyped;
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    WhatTheDeviceWouldDraw::by($screen);

    expect($keeping->taken())->toBe(['vpn.key' => THE_KEY_TYPED_FOR_THE_TUNNEL])
        ->and($emptied)->toBe('')
        ->and($screen->secretOpen)->toBe('')
        ->and(implode("\n", $drawn->said()))->not->toContain(THE_KEY_TYPED_FOR_THE_TUNNEL)
        ->and($drawn->said())->toContain(__('plugins.waiting.entered', ['secret' => 'vpn.key']), __('plugins.waiting.entered_restarts', ['services' => 'gluetun']))
        ->and($tuning->askings())->toBe(2);
});

it('says a secret entered that the stack still holds no value for', function (): void {
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered(theKeyAsEntered(held: false))));

    theKeyTypedAndEntered($screen);

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__('plugins.waiting.entered_unheld', ['secret' => 'vpn.key']));
});

it('follows an entry the stack takes on, taking no other while it runs', function (): void {
    $keeping = AStackThatTakesASecret::answering(WhatBecameOfTheWork::answered(theKeyAsEntered()));
    $screen = thePageTheKeyIsEnteredOn($keeping);

    theKeyTypedAndEntered($screen);
    $running = WhatTheDeviceWouldDraw::by($screen);
    $screen->secretTyped = 'a-second-value';
    $screen->enterTheSecret();
    $screen->whileItRuns();
    $done = WhatTheDeviceWouldDraw::by($screen);

    expect($running->said())->toContain(__('plugins.waiting.entering', ['secret' => 'vpn.key']))
        ->and($running->offersThatWait())->toContain(__('plugins.waiting.enter'))
        ->and($keeping->taken())->toBe(['vpn.key' => THE_KEY_TYPED_FOR_THE_TUNNEL])
        ->and($screen->secretTyped)->toBe('')
        ->and(array_map(static fn(Job $job): string => $job->shown(), $keeping->followed()))->toBe([AStackThatTakesASecret::THE_ENTRY])
        ->and($done->said())->toContain(__('plugins.waiting.entered', ['secret' => 'vpn.key']));
});

it('draws a refusal in the stack\'s own words, never with the value', function (): void {
    $refused = ARefusalInItsWords::said('vpn.key is held already; change it at the terminal', '', WhatTheRefusalNamed::nothing());
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::refused($refused)));

    theKeyTypedAndEntered($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('plugins.waiting.entered_refused'), 'vpn.key is held already; change it at the terminal')
        ->and(implode("\n", $drawn->said()))->not->toContain(THE_KEY_TYPED_FOR_THE_TUNNEL);
});

it('sends nothing with nothing typed, with no field open, or from a phone holding no session', function (): void {
    $blank = AStackThatTakesASecret::neverAsked();
    $blankScreen = thePageTheKeyIsEnteredOn($blank);
    WhatTheDeviceWouldDraw::onTheSecondFrame($blankScreen);
    $blankScreen->openTheSecret('vpn.key');
    $blankScreen->secretTyped = '   ';
    $blankScreen->enterTheSecret();

    $unopened = AStackThatTakesASecret::neverAsked();
    $unopenedScreen = thePageTheKeyIsEnteredOn($unopened);
    WhatTheDeviceWouldDraw::onTheSecondFrame($unopenedScreen);
    $unopenedScreen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $unopenedScreen->enterTheSecret();

    $signedOut = AStackThatTakesASecret::neverAsked();
    $signedOutScreen = thePageTheKeyIsEnteredOn($signedOut, signedIn: false);
    $signedOutScreen->openTheSecret('vpn.key');
    $signedOutScreen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $signedOutScreen->enterTheSecret();

    expect([$blank->taken(), $unopened->taken(), $signedOut->taken()])->toBe([[], [], []])
        ->and([$blankScreen->secretTyped, $unopenedScreen->secretTyped, $signedOutScreen->secretTyped])->toBe(['', '', ''])
        ->and($signedOutScreen->howEnteringGoes()->stands->went->isSignedIn)->toBeFalse();
});

it('empties what was typed when the field is left', function (): void {
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::neverAsked());
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->openTheSecret('vpn.key');
    $screen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $screen->leaveTheSecret();

    expect([$screen->secretOpen, $screen->secretTyped])->toBe(['', '']);
});

it('offers entering a secret a change leaves waiting only once the change landed', function (): void {
    $tuning = AStackThatTunesItsSettings::answering(
        theGuardWaitingForItsKey(),
        WhatBecameOfTheWork::answered(aChangeLeavingTheIndexerWaiting(WhatTheSettingRunDid::Rehearsed)),
        WhatBecameOfTheWork::answered(aChangeLeavingTheIndexerWaiting(WhatTheSettingRunDid::Applied)),
    );
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::neverAsked(), $tuning);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->change('vpn.provider');
    $screen->choose('vpn.provider', 'mullvad');
    $screen->rehearse();
    $screen->whileItRuns();
    $rehearsed = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();
    $screen->whileItRuns();
    $landed = WhatTheDeviceWouldDraw::by($screen);

    expect($rehearsed->said())->toContain(__('plugins.waiting.held_back', ['service' => 'prowlarr']))
        ->and($rehearsed->offers())->not->toContain(__('plugins.waiting.enter_secret', ['secret' => 'indexer.key']))
        ->and($landed->offers())->toContain(__('plugins.waiting.enter_secret', ['secret' => 'indexer.key']));
});

it('opens no field for a secret with no name, nor another while a value is on its way', function (): void {
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::answering(WhatBecameOfTheWork::answered(theKeyAsEntered())));
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->openTheSecret('  ');
    $blank = $screen->secretOpen;

    theKeyTypedAndEntered($screen);
    $screen->openTheSecret('vpn.other');

    expect($blank)->toBe('')
        ->and($screen->secretOpen)->toBe('vpn.key');
});

it('says what stood in the way where following an entry met an obstacle', function (): void {
    $obstacle = Obstacle::of(KindOfObstacle::StackDidNotAnswer);
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::answering(WhatBecameOfTheWork::met($obstacle)));

    theKeyTypedAndEntered($screen);
    $screen->whileItRuns();

    expect($screen->howEnteringGoes()->stands->went)->toEqual(HowTheReadingWent::somethingStopped($obstacle))
        ->and(implode("\n", WhatTheDeviceWouldDraw::by($screen)->said()))->not->toContain(THE_KEY_TYPED_FOR_THE_TUNNEL);
});

it('follows a secret entered where what the stack runs is drawn, and says the session ended once it has', function (): void {
    $stack = TheHealthScreenOfTheLoft::theStackBeingLookedAt();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $keeping = AStackThatTakesASecret::answering(WhatBecameOfTheWork::answered(theKeyAsEntered()));
    $screen = new WhatThisStackRuns(AStackThatSupervises::with(WhatAMachineRuns::twoThings()), $keychain, $keeping, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), WhatThePhoneKeeps::noListingYet(), AStackThatSwitches::sayingAtOnce(WhatBecameOfTheWork::noOutcome()), AJobThatSays::nothing(), AStackThatSaysWhatIsComingDown::nothing(), FrozenClock::at(Instant::atEpochSeconds(1_800_000_000)));
    $screen->setParams(['stack' => $stack->id()->stored()]);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);

    $screen->openTheSecret('vpn.key');
    $screen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $screen->enterTheSecret();
    $screen->whileItRuns();
    $answered = $screen->howEnteringGoes()->stands->went;

    $screen->openTheSecret('vpn.key');
    $screen->secretTyped = THE_KEY_TYPED_FOR_THE_TUNNEL;
    $screen->enterTheSecret();
    $keychain->forget($stack->id());
    $screen->whileItRuns();

    expect($keeping->taken())->toBe(['vpn.key' => THE_KEY_TYPED_FOR_THE_TUNNEL])
        ->and(array_map(static fn(Job $job): string => $job->shown(), $keeping->followed()))->toBe([AStackThatTakesASecret::THE_ENTRY])
        ->and($answered)->toEqual(HowTheReadingWent::itCameBack())
        ->and($screen->howEnteringGoes()->stands->went)->toEqual(HowTheReadingWent::theSessionEnded());
});

it('says what did not come through after a secret was entered, and each guard entering it moved', function (): void {
    $guards = WhatBecameOfTheMovesInPlace::these(WhatBecameOfAMoveInPlace::taken(AMoveInPlace::of(ServiceId::called('decline'), APluginId::called('plugin-decline'))));
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered(theKeyAsEntered()->followedBy(WhatFollowedTheAct::said($guards, AStepLeftUnsettled::steps())))));

    theKeyTypedAndEntered($screen);

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__('plugins.waiting.entered', ['secret' => 'vpn.key']), __('updates.guards.heading'), ...AStepLeftUnsettled::drawnAfterItHeld());
});

it('claims nothing of a secret the stack holds no value for, beside a step that did not come through', function (): void {
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered(theKeyAsEntered(held: false)->followedBy(AStepLeftUnsettled::afterTheAct()))));

    theKeyTypedAndEntered($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(...AStepLeftUnsettled::drawn())
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'));
});

it('claims nothing of a secret after which a service did not restart or come out as it should', function (string $how): void {
    $reaches = WhatTheChangeReaches::said(Services::none(), Services::none(), Services::none(), TheServicesWaiting::none(), $how === 'not restarted' ? 'the engine did not answer' : '');
    $entered = TheSecretAsEntered::said(
        'vpn.key',
        WhoseASettingIs::theNamespaces('gluetun'),
        held: true,
        reaches: $how === 'not restarted' ? $reaches : $reaches->proving(AProofNotHeld::named($how)),
        settings: TheServicesSettings::of(TheSettingsRead::these(theProviderTheGuardReads()), TheSecretsRead::these()),
    )->followedBy(AStepLeftUnsettled::afterTheAct());
    $screen = thePageTheKeyIsEnteredOn(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered($entered)));

    theKeyTypedAndEntered($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(...AStepLeftUnsettled::drawn())
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'));
})->with(['not restarted', ...AProofNotHeld::everyWay()]);
