<?php

declare(strict_types=1);

use Modules\Kernel\Api\AnInstallAStartOffers;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\TheFormsToSwitchTo;
use Modules\Kernel\Api\TheInstallsAStartOffers;
use Modules\Kernel\Api\TheServicesNamed;
use Modules\Kernel\Api\TheSwitch;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatIsApprovedApart;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Screens\WhatThisStackRuns;
use Tests\Support\APluginAsItArrives;
use Tests\Support\AroundThePhone;
use Tests\Support\AStepLeftUnsettled;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\AStackThatSwitches;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheHealthScreenOfTheLoft;
use Tests\Support\TheThingScreenOfTheShed;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatStartingThemCameTo;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\WhatThePhoneKeeps;

/**
 * @return WhatBecameOfTheWork<TheSwitch>
 */
function aSwitchReported(WhetherItWasRehearsed $did): WhatBecameOfTheWork
{
    return WhatBecameOfTheWork::answered(
        TheSwitch::said(WhatStartingThemCameTo::plainly($did), TheServicesNamed::of('qBittorrent'), TheServicesNamed::of('Jellyseerr'), TheServicesNamed::of('Jellyfin'))
            ->stoppingWith(TheCommandLine::of('docker', 'compose', 'stop', 'qbittorrent')),
    );
}

/**
 * @param WhatBecameOfTheWork<TheSwitch>|null $rehearsal
 * @param WhatBecameOfTheWork<TheSwitch>|null $switch
 */
function aStackThatSwitchesItsForms(?WhatBecameOfTheWork $rehearsal = null, ?WhatBecameOfTheWork $switch = null): AStackThatSwitches
{
    return AStackThatSwitches::answering($rehearsal ?? aSwitchReported(WhetherItWasRehearsed::Rehearsed), $switch ?? aSwitchReported(WhetherItWasRehearsed::CarriedOut));
}

function theScreenThatSwitches(AStackThatSwitches $switching, ?AStackThatSupervises $supervising = null, ?AKeychainInMemory $keychain = null, ?AStackThatSaysWhatIsComingDown $interrupting = null): WhatThisStackRuns
{
    $stack = TheHealthScreenOfTheLoft::theStackBeingLookedAt();
    $keychain ??= AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());

    $screen = new WhatThisStackRuns(
        $supervising ?? AStackThatSupervises::with(WhatAMachineRuns::twoThings())->declaring(WhatAMachineRuns::libraryAndFull()),
        $keychain,
        AStackThatTakesASecret::neverAsked(),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        WhatThePhoneKeeps::noListingYet(),
        $switching,
        AJobThatSays::nothing(),
        $interrupting ?? AStackThatSaysWhatIsComingDown::nothing(),
        FrozenClock::at(Instant::atEpochSeconds(1_800_000_000)),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);

    return $screen;
}

/** @return list<string> */
function theFormsSentToSwitch(TheFormsToSwitchTo $forms): array
{
    return array_map(static fn(Form $form): string => $form->named(), iterator_to_array($forms->forms(), preserve_keys: false));
}

function aRehearsedSwitchToTheLibrary(AStackThatSwitches $switching): WhatThisStackRuns
{
    $screen = theScreenThatSwitches($switching);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();
    $screen->whileItRuns();
    $screen->howTheSwitchIsGoing();

    return $screen;
}

it('offers each form the stack declares to choose for the active set, and asks nothing yet', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $drawn = WhatTheDeviceWouldDraw::onTheSecondFrame(theScreenThatSwitches($switching));

    expect($drawn->said())->toContain(__('stacks.switch.title'), __('stacks.switch.what_it_does'))
        ->and($drawn->offers())->toContain('library', 'full', __('stacks.switch.rehearse'))
        ->and($drawn->offers())->not->toContain(__('stacks.switch.apply'))
        ->and($switching->rehearsed())->toBe([]);
});

it('says a switch to nothing on the screen rather than sending it, and chooses and unchooses a form', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $screen = theScreenThatSwitches($switching);
    $screen->toggleForm('full');
    $screen->toggleForm('full');
    $screen->rehearseTheSwitch();

    expect($screen->howTheSwitchIsGoing()->notAskable)->toBe('stacks.switch.none_chosen')
        ->and($switching->rehearsed())->toBe([]);
});

it('sends only forms the stack declares, whatever else is chosen', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $screen = theScreenThatSwitches($switching);
    $screen->toggleForm('a-form-nobody-declared');
    $screen->toggleForm('full');
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();

    expect(array_map(theFormsSentToSwitch(...), $switching->rehearsed()))->toBe([['library', 'full']]);
});

it('rehearses, follows the work, and draws what would stop, start and keep labelled as a rehearsal', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $screen = theScreenThatSwitches($switching);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();

    expect($screen->awaitsAnOutcome())->toBeTrue();

    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::onTheSecondFrame($screen);

    expect($screen->awaitsAnOutcome())->toBeFalse()
        ->and(array_map(static fn(Job $job): string => $job->shown(), $switching->followed()))->toBe([AStackThatSwitches::THE_REHEARSAL])
        ->and($drawn->said())->toContain(__('stacks.switch.did.rehearsed'), __('stacks.switch.stops'), 'qBittorrent', __('stacks.switch.starts'), 'Jellyseerr', __('stacks.switch.keeps'), 'Jellyfin', __('stacks.switch.not_restarted'), 'docker compose stop qbittorrent')
        ->and($drawn->offers())->toContain(__('stacks.switch.apply'))
        ->and($switching->carriedOut())->toBe([]);
});

/**
 * Every line drawn once a switch to the library came to this.
 *
 * @return list<string>
 */
function whatASwitchDrew(WhatTheVerbCameTo $came): array
{
    $made = WhatBecameOfTheWork::answered(TheSwitch::said($came, TheServicesNamed::of('qBittorrent'), TheServicesNamed::of('Jellyseerr'), TheServicesNamed::of('Jellyfin')));
    $screen = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(switch: $made));
    $screen->makeTheSwitch();
    $screen->whileItRuns();

    return WhatTheDeviceWouldDraw::by($screen)->said();
}

it('draws of a switch every line a start with the same report draws, beside what it stopped, started and kept', function (): void {
    $started = static fn(WhatTheVerbCameTo $came): array => TheThingScreenOfTheShed::whatStartingSonarrDrew(TheThingScreenOfTheShed::theScreen(TheThingScreenOfTheShed::aStoppedSonarrThatCameTo(HowAgreedWorkIsGoing::done($came))));
    $everything = WhatStartingThemCameTo::withEverythingToSay();
    $ofTheReport = array_values(array_diff($started($everything), $started(WhatStartingThemCameTo::plainly(WhetherItWasRehearsed::CarriedOut))));
    $made = WhatBecameOfTheWork::answered(TheSwitch::said($everything, TheServicesNamed::of('qBittorrent'), TheServicesNamed::of('Jellyseerr'), TheServicesNamed::of('Jellyfin')));
    $screen = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(switch: $made));
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($ofTheReport)->toContain('Live TV in a browser stopped', 'prowlarr', 'docker rm -f lazylibrarian', 'the render group was not asked', __('health.came_to.not_everything_back'), __('health.still_going.heading'), 'recyclarr', 'docker stop recyclarr-run', ...AStepLeftUnsettled::drawn())
        ->and(array_values(array_diff($ofTheReport, $drawn)))->toBe([])
        ->and($drawn)->toContain(__('stacks.switch.did.carried_out'), 'qBittorrent', 'Jellyseerr', 'Jellyfin');
});

it('adds none of the headings of a start to a switch whose report gives nothing for them', function (): void {
    $screen = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms());
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(__('stacks.switch.did.carried_out'))
        ->and($drawn)->not->toContain(__('health.left.outside_fence'))
        ->and($drawn)->not->toContain(__('health.left.over'))
        ->and($drawn)->not->toContain(__('health.render.heading'))
        ->and($drawn)->not->toContain(__('updates.guards.heading'))
        ->and($drawn)->not->toContain(__('health.unsettled.heading'))
        ->and($drawn)->not->toContain(__('health.unsettled.held.heading'))
        ->and($drawn)->not->toContain(__('health.still_going.heading'));
});

it('makes the switch the rehearsal was asked with, not what is chosen when the yes is tapped', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->toggleForm('full');
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect(array_map(theFormsSentToSwitch(...), $switching->carriedOut()))->toBe([['library']])
        ->and($drawn->said())->toContain(__('stacks.switch.did.carried_out'))
        ->and($drawn->offers())->not->toContain(__('stacks.switch.apply'));
});

it('sends no yes where nothing was rehearsed, or where the last answer was not a rehearsal', function (): void {
    $switching = aStackThatSwitchesItsForms();
    theScreenThatSwitches($switching)->makeTheSwitch();

    $made = aStackThatSwitchesItsForms(rehearsal: aSwitchReported(WhetherItWasRehearsed::CarriedOut));
    $screen = aRehearsedSwitchToTheLibrary($made);
    $screen->makeTheSwitch();

    expect($switching->carriedOut())->toBe([])
        ->and($made->carriedOut())->toBe([])
        ->and($screen->howTheSwitchIsGoing()->change?->mayBeApplied)->toBeFalse();
});

it('says the session ended where it went while the switch was rehearsed', function (): void {
    $keychain = AKeychainInMemory::working();
    $screen = theScreenThatSwitches(aStackThatSwitchesItsForms(), keychain: $keychain);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();
    $keychain->forget(TheHealthScreenOfTheLoft::theStackBeingLookedAt()->id());
    $screen->whileItRuns();

    expect($screen->howTheSwitchIsGoing()->stands->went->isSignedIn)->toBeFalse()
        ->and($screen->awaitsAnOutcome())->toBeFalse();
});

it('draws a refusal in the stack\'s own words, an outcome the stack no longer has, and what stood in the way', function (): void {
    $why = ARefusalInItsWords::said('this stack declares no form called archive', '', WhatTheRefusalNamed::nothing(), Remedy::of('Choose one of: library, full'));
    $refused = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::refused($why)));
    $ended = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::noOutcome()));
    $met = aRehearsedSwitchToTheLibrary(AStackThatSwitches::sayingAtOnce(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))));

    expect(WhatTheDeviceWouldDraw::by($refused)->said())->toContain(__('stacks.switch.refused'), 'this stack declares no form called archive')
        ->and(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(__('stacks.switch.no_outcome'))
        ->and(WhatTheDeviceWouldDraw::by($met)->said())->toContain(__('stacks.switch.unread'), __(KindOfObstacle::StackDidNotAnswer->said()));
});

it('says why the work ended, where the stack said', function (WhyTheWorkEnded $why, string $said): void {
    $ended = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::ended($why)));
    $unsaid = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::noOutcome()));

    expect(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(__('stacks.switch.no_outcome'), __($said))
        ->and(WhatTheDeviceWouldDraw::by($unsaid)->said())->not->toContain(__($said));
})->with([
    'released' => [WhyTheWorkEnded::Released, 'stacks.why_it_ended.released'],
    'let go' => [WhyTheWorkEnded::LetGo, 'stacks.why_it_ended.let_go'],
    'quiet' => [WhyTheWorkEnded::Quiet, 'stacks.why_it_ended.quiet'],
    'a reason this app has no word for' => [WhyTheWorkEnded::Something, 'words.something_else'],
]);

it('reads what the stack runs again once a switch is made, and not after a rehearsal', function (): void {
    $supervising = AStackThatSupervises::with(WhatAMachineRuns::twoThings())->declaring(WhatAMachineRuns::libraryAndFull());
    $screen = theScreenThatSwitches(aStackThatSwitchesItsForms(), $supervising);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();
    $screen->whileItRuns();
    $screen->howTheSwitchIsGoing();
    WhatTheDeviceWouldDraw::by($screen);
    $readAfterTheRehearsal = $supervising->askings();
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $screen->howTheSwitchIsGoing();
    WhatTheDeviceWouldDraw::by($screen);

    expect($supervising->askings())->toBeGreaterThan($readAfterTheRehearsal);
});

it('makes a rehearsed switch once however often the yes is tapped, and never one something else replaced', function (): void {
    $switching = aStackThatSwitchesItsForms();
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->makeTheSwitch();
    $screen->makeTheSwitch();

    $replaced = aStackThatSwitchesItsForms();
    $other = aRehearsedSwitchToTheLibrary($replaced);
    $other->toggleForm('library');
    $other->rehearseTheSwitch();
    $other->makeTheSwitch();

    expect($switching->carriedOut())->toHaveCount(1)
        ->and($replaced->carriedOut())->toBe([])
        ->and($other->howTheSwitchIsGoing()->notAskable)->toBe('stacks.switch.none_chosen');
});

it('offers the same rehearsal again where other work held the stack, and sends it only when tapped', function (): void {
    $switching = aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackIsBusy)));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->toggleForm('full');

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->toContain(__('connection.try_again'))
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__(KindOfObstacle::StackIsBusy->said()))
        ->and($switching->rehearsed())->toHaveCount(1);

    $screen->tryTheSwitchAgain();

    expect(array_map(theFormsSentToSwitch(...), $switching->rehearsed()))->toBe([['library'], ['library']])
        ->and($switching->carriedOut())->toBe([]);
});

it('makes the same switch again where other work held the stack, never rehearsing it in its place', function (): void {
    $switching = aStackThatSwitchesItsForms(switch: WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackIsBusy)));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $screen->toggleForm('full');

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->toContain(__('connection.try_again'));

    $screen->tryTheSwitchAgain();

    expect(array_map(theFormsSentToSwitch(...), $switching->carriedOut()))->toBe([['library'], ['library']])
        ->and($switching->rehearsed())->toHaveCount(1);
});

it('does not offer a switch again where anything but other work stood in its way', function (): void {
    $switching = aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->tryTheSwitchAgain();

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(__('connection.try_again'))
        ->and($switching->rehearsed())->toHaveCount(1)
        ->and($switching->carriedOut())->toBe([]);
});

/**
 * A rehearsed switch offering to install the guard's plugin under `$offer`, whose install asks `$approvals` apart from it.
 *
 * @return WhatBecameOfTheWork<TheSwitch>
 */
function aSwitchOfferingTheGuard(AnOffer $offer, string ...$approvals): WhatBecameOfTheWork
{
    return WhatBecameOfTheWork::answered(
        TheSwitch::said(
            WhatStartingThemCameTo::offeringToInstall(TheInstallsAStartOffers::these(AnInstallAStartOffers::of('plugin-gluetun', '')->asking(WhatIsApprovedApart::of(APluginAsItArrives::theGuard(), PluginLines::under('approvals', ...$approvals)))))->offering($offer),
            TheServicesNamed::of(),
            TheServicesNamed::of('gluetun'),
            TheServicesNamed::of(),
        ),
    );
}

it('names each install a switch offers and each service taking a shape, and the yes carries the offer and exactly the shapes approved', function (): void {
    $switching = aStackThatSwitchesItsForms(rehearsal: aSwitchOfferingTheGuard(AnOffer::named('the-installs-offer'), APluginAsItArrives::SHAPE_APPROVAL));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('health.installs.would_install', ['plugin' => 'plugin-gluetun']), __('stacks.switch.installs_offline'), 'gluetun', __('plugins.shape.egress-guard'))
        ->and($drawn->offers())->toContain(__('plugins.approve_shape', ['service' => 'gluetun']), __('stacks.switch.apply'));

    $screen->approveTheShape(0);
    $screen->makeTheSwitch();
    $sent = $switching->carriedOut();

    expect($sent)->toHaveCount(1)
        ->and([...$sent[0]->approved()])->toBe([APluginAsItArrives::SHAPE_APPROVAL])
        ->and($sent[0]->offer()->wasNamed())->toBeTrue()
        ->and(theFormsSentToSwitch($sent[0]))->toBe(['library']);
});

it('approves no shape with the yes to the switch alone', function (): void {
    $switching = aStackThatSwitchesItsForms(rehearsal: aSwitchOfferingTheGuard(AnOffer::named('the-installs-offer'), APluginAsItArrives::SHAPE_APPROVAL));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->makeTheSwitch();

    expect([...$switching->carriedOut()[0]->approved()])->toBe([]);
});

it('names each service a refused switch left unapproved, and why it needs the shape', function (): void {
    $why = ARefusalInItsWords::said('an approval is missing', '', WhatTheRefusalNamed::nothing());
    $switching = aStackThatSwitchesItsForms(rehearsal: aSwitchOfferingTheGuard(AnOffer::named('the-installs-offer'), APluginAsItArrives::SHAPE_APPROVAL), switch: WhatBecameOfTheWork::refused($why));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $screen->makeTheSwitch();
    $screen->whileItRuns();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__('stacks.switch.refused'), __('plugins.shape_unapproved', ['service' => 'gluetun']), __('plugins.shape.egress-guard'));
});

it('offers no yes to a switch whose install could not be read, or asks an approval beyond its shapes, and says why', function (AnOffer $offer, string $said): void {
    $switching = aStackThatSwitchesItsForms(rehearsal: aSwitchOfferingTheGuard($offer, APluginAsItArrives::SHAPE_APPROVAL, 'api_key@prowlarr'));
    $screen = aRehearsedSwitchToTheLibrary($switching);
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->makeTheSwitch();

    expect($drawn->said())->toContain(__($said))
        ->and($drawn->offers())->not->toContain(__('stacks.switch.apply'))
        ->and($drawn->offers())->not->toContain(__('plugins.approve_shape', ['service' => 'gluetun']))
        ->and($switching->carriedOut())->toBe([]);
})->with([
    'unread' => [AnOffer::none(), 'health.installs.unreadable'],
    'beyond its shapes' => [AnOffer::named('the-installs-offer'), 'stacks.switch.installs_beyond_the_shapes'],
]);

/** @return list<list<string>> the services each question named */
function theServicesASwitchAskedAbout(AStackThatSaysWhatIsComingDown $interrupting): array
{
    return array_map(static fn(WhatAStopReaches $reach): array => array_map(static fn(ServiceId $service): string => $service->named(), iterator_to_array($reach->services(), preserve_keys: false)), $interrupting->asked());
}

/** The screen once a switch to the library was rehearsed, stopping sabnzbd, and starting qbittorrent again where it installs these parts. */
function aSwitchThatInterrupts(AStackThatSaysWhatIsComingDown $interrupting, AnInstallAStartOffers ...$installs): WhatThisStackRuns
{
    $start = $installs === []
        ? WhatStartingThemCameTo::plainly(WhetherItWasRehearsed::Rehearsed)
        : WhatStartingThemCameTo::offeringToInstall(TheInstallsAStartOffers::these(...$installs)->restarting(Services::these(ServiceId::called('qbittorrent'))))->offering(AnOffer::named('the-installs-offer'));
    $switch = TheSwitch::said($start, TheServicesNamed::of('sabnzbd'), TheServicesNamed::of('gluetun'), TheServicesNamed::of('jellyfin', 'qbittorrent'));
    $screen = theScreenThatSwitches(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::answered($switch)), interrupting: $interrupting);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();
    $screen->whileItRuns();

    return $screen;
}

it('names what a switch that installs parts starts again and what is coming down in all it stops, before its yes', function (): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $screen = aSwitchThatInterrupts($interrupting, AnInstallAStartOffers::of('plugin-gluetun', ''));
    $first = WhatTheDeviceWouldDraw::by($screen);
    $later = WhatTheDeviceWouldDraw::onTheThirdFrame($screen);

    expect($first->offers())->not->toContain(__('stacks.switch.apply'))
        ->and($later->offers())->toContain(__('stacks.switch.apply'))
        ->and($later->said())->toContain(__('plugins.starts_again'), 'qbittorrent', __('health.coming.interrupts'))
        ->and(theServicesASwitchAskedAbout($interrupting))->toBe([['sabnzbd', 'qbittorrent']])
        ->and($screen->howTheSwitchIsGoing()->change?->kept)->toBe(['jellyfin']);

    $screen->makeTheSwitch();

    expect($screen->stillAsksWhatItInterrupts())->toBeFalse()
        ->and($screen->whatItInterrupts())->toBeNull();
});

it('names what is coming down in the services a switch that installs no part stops, says it is interrupted and offers no waiting', function (): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $screen = aSwitchThatInterrupts($interrupting);
    $first = WhatTheDeviceWouldDraw::by($screen);
    $later = WhatTheDeviceWouldDraw::onTheThirdFrame($screen);

    expect($first->offers())->not->toContain(__('stacks.switch.apply'))
        ->and($later->offers())->toContain(__('stacks.switch.apply'))
        ->and($later->offers())->not->toContain(__('health.coming.let_them_finish'))
        ->and($later->said())->toContain(__('health.coming.interrupts'))
        ->and($later->said())->not->toContain(__('plugins.starts_again'))
        ->and(theServicesASwitchAskedAbout($interrupting))->toBe([['sabnzbd']]);
});

it('says it could not find out where the stack cannot be asked, and still offers the switch', function (): void {
    $drawn = WhatTheDeviceWouldDraw::onTheFourthFrame(aSwitchThatInterrupts(AStackThatSaysWhatIsComingDown::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))));

    expect($drawn->said())->toContain(__('health.coming.unknown'))
        ->and($drawn->offers())->toContain(__('stacks.switch.apply'));
});

it('asks nothing about downloads where a switch stops nothing, or was made already', function (WhetherItWasRehearsed $did, TheServicesNamed $stopped): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $switch = TheSwitch::said(WhatStartingThemCameTo::plainly($did), $stopped, TheServicesNamed::of('jellyfin'), TheServicesNamed::of());
    $screen = theScreenThatSwitches(aStackThatSwitchesItsForms(rehearsal: WhatBecameOfTheWork::answered($switch)), interrupting: $interrupting);
    $screen->toggleForm('library');
    $screen->rehearseTheSwitch();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::onTheFourthFrame($screen);

    expect($interrupting->asked())->toBe([])
        ->and($drawn->said())->toContain('jellyfin')
        ->and($drawn->said())->not->toContain(__('health.coming.heading'));
})->with([
    'a rehearsal that stops nothing' => [WhetherItWasRehearsed::Rehearsed, TheServicesNamed::of()],
    'a switch that was made' => [WhetherItWasRehearsed::CarriedOut, TheServicesNamed::of('sabnzbd')],
]);

it('says what did not come through after a switch ahead of saying the switch was made', function (): void {
    $came = WhatStartingThemCameTo::plainly(WhetherItWasRehearsed::CarriedOut)->saying(WhatElseAVerbSaid::these(AStepLeftUnsettled::afterTheAct(), TheInstallsAStartOffers::these(), PluginLines::none(), ''));
    $drawn = whatASwitchDrew($came);
    $steps = array_keys($drawn, __('health.unsettled.held.heading'), strict: true);

    expect($steps)->toHaveCount(1)
        ->and($steps[0])->toBeLessThan((int) array_search(__('stacks.switch.did.carried_out'), $drawn, strict: true));
});

it('says a switch whose start failed as failed, first, and never as made', function (): void {
    $drawn = whatASwitchDrew(WhatStartingThemCameTo::failing());
    $steps = array_keys($drawn, __('health.unsettled.failed.heading'), strict: true);

    expect($drawn)->toContain(__('stacks.command.was_to_run'), __('stacks.switch.did.failed'), WhatStartingThemCameTo::WHAT_IT_WROTE, ...AStepLeftUnsettled::drawnAfterItFailed())
        ->and($drawn)->not->toContain(__('stacks.switch.did.carried_out'))
        ->and($drawn)->not->toContain(__('stacks.command.ran'))
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'))
        ->and($steps)->toHaveCount(1)
        ->and($steps[0])->toBeGreaterThan((int) array_search(__('stacks.switch.did.failed'), $drawn, strict: true));
});

it('says nothing moved where the stack answered a yes with the installs it still offers, and lists nothing as moved', function (): void {
    $made = WhatBecameOfTheWork::answered(TheSwitch::unmoved(WhatStartingThemCameTo::plainly(WhetherItWasRehearsed::CarriedOut)));
    $screen = aRehearsedSwitchToTheLibrary(aStackThatSwitchesItsForms(switch: $made));
    $screen->makeTheSwitch();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(__('stacks.switch.did.unmoved'))
        ->and($drawn)->not->toContain(__('stacks.switch.did.carried_out'))
        ->and($drawn)->not->toContain(__('stacks.switch.nothing_stops'))
        ->and($drawn)->not->toContain(__('stacks.switch.nothing_starts'));
});
