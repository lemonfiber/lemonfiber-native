<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFootprint;
use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\AVolume;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowFreshAReadingIs;
use Modules\Kernel\Api\HowMuchRoomAVolumeHas;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheLinks;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheVolumes;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatAVolumeHolds;
use Modules\Kernel\Api\WhatBecameOfTheFill;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatIsAlreadyRunning;
use Modules\Kernel\Api\WhatNothingFills;
use Modules\Kernel\Api\WhatStartingItWouldComeTo;
use Modules\Kernel\Api\WhereTheRoomStands;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\HowTheServicesAreWired;
use Modules\Operator\Internal\Screens\WhatThisStackRuns;
use Modules\Operator\Internal\Screens\WhatToDoWithThis;
use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\WhatOneServiceSays;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatChoosesFillers;
use Tests\Support\Fakes\AStackThatHoldsCredentials;
use Tests\Support\Fakes\AStackThatRehearses;
use Tests\Support\Fakes\AStackThatSaysWhatAnswersWhat;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\Fakes\AStackThatSaysWhatItWaitsOn;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\AStackThatSwitches;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\AStackThatWires;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\WhatThePhoneKeeps;

function theMachineWhoseServicesAreMarked(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('6', Nonce::SHORTEST))),
        StackName::of('The attic'),
        Address::of('https://192.168.1.46:8443'),
        Fingerprint::of(str_repeat('d', Fingerprint::CHARACTERS)),
    );
}

/** Sonarr left running, because the engine did not answer, after its proof could not conclude; Jellyfin stopped again after its proof did not hold. */
function theMarksTheAtticKeeps(): TheMarksOnServices
{
    return TheMarksOnServices::these(
        AServiceMark::stoppedAgain(ServiceId::called('jellyfin'))->naming(TheProofs::these(AProof::marked('answers', 'It answers on its port', WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered 502')))->askedOf(ServiceId::called('jellyfin')))),
        AServiceMark::leftRunning(ServiceId::called('sonarr'), 'the engine did not answer')->naming(TheProofs::these(AProof::marked('indexes', 'It reaches its indexer', WhatAProofCameTo::unproven('it did not settle'))->askedOf(ServiceId::called('sonarr')))),
    );
}

/** The same two marks, with the proofs and the reason held back from this sign-in. */
function theMarksHeldBack(): TheMarksOnServices
{
    return TheMarksOnServices::these(
        AServiceMark::stoppedAgain(ServiceId::called('jellyfin')),
        AServiceMark::leftRunning(ServiceId::called('sonarr'), ''),
    );
}

/** The services screen, signed in, against this stack. Named for this file, since the root suites share one namespace (`G10`). */
function theMarkedServicesScreen(AStackThatSupervises $supervising): WhatThisStackRuns
{
    $stack = theMachineWhoseServicesAreMarked();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new WhatThisStackRuns($supervising, $keychain, AStackThatTakesASecret::neverAsked(), AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), WhatThePhoneKeeps::noListingYet(), AStackThatSwitches::sayingAtOnce(WhatBecameOfTheWork::noOutcome()), AJobThatSays::nothing(), AStackThatSaysWhatIsComingDown::nothing(), FrozenClock::at(Instant::atEpochSeconds(1_800_000_000)));
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

/** The screen about one service, signed in, against this stack. */
function theScreenAboutAMarkedService(AStackThatSupervises $supervising, string $named): WhatToDoWithThis
{
    $stack = theMachineWhoseServicesAreMarked();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $rehearsing = AStackThatRehearses::with(WhatStartingItWouldComeTo::rehearsed(Services::none(), TheServicesLeftOut::of(), AFootprint::estimated(0, Services::none()), WhatIsAlreadyRunning::these(Services::none())));
    $screen = new WhatToDoWithThis($supervising, $rehearsing, $keychain, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AStackThatSaysWhatItWaitsOn::saying(), AroundThePhone::listening(), WhatThePhoneKeeps::noListingYet(), AStackThatSaysWhatIsComingDown::nothing());
    $screen->setParams(['stack' => $stack->id()->stored(), 'about' => $named]);

    return $screen;
}

/** The wiring screen, signed in, against this stack. */
function theWiringOfTheMarkedServices(AStackThatSupervises $supervising): HowTheServicesAreWired
{
    $stack = theMachineWhoseServicesAreMarked();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new HowTheServicesAreWired(AStackThatWires::answering(), AStackThatSaysWhatAnswersWhat::with(TheLinks::of(WhatNothingFills::none())), AStackThatChoosesFillers::answering(WhatBecameOfTheFill::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))), $supervising, AStackThatHoldsCredentials::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), $keychain, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

/**
 * Where each of these lines first stands among what is drawn, by the line.
 *
 * @param list<string> $said
 * @return array<string, int|false>
 */
function whereEachMarkLineStands(array $said, string ...$lines): array
{
    $at = [];

    foreach ($lines as $line) {
        $at[$line] = array_search($line, $said, strict: true);
    }

    return $at;
}

it('names each service left running first among the services, with the stack\'s reason and the proofs its mark names, then each service stopped again', function (): void {
    $screen = theMarkedServicesScreen(AStackThatSupervises::holdingBack(WhatAMachineRuns::twoThings(), TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('gluetun'), WhatAServiceWaitsFor::aSecret('vpn.key'))))->marking(theMarksTheAtticKeeps()));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();
    $at = whereEachMarkLineStands(
        $said,
        Catalogue::line('health.marked.heading'),
        Catalogue::line('health.marked.left_running', ['service' => 'sonarr']),
        Catalogue::line('health.marked.not_stopped', ['why' => 'the engine did not answer']),
        'It reaches its indexer',
        Catalogue::line('health.marked.stopped', ['service' => 'jellyfin']),
        'It answers on its port',
        'It answered 502',
        Catalogue::line('plugins.waiting.heading'),
        Catalogue::line('health.nothing_is_running'),
    );

    $places = array_values($at);
    $sorted = $places;
    sort($sorted);

    expect($at)->each->toBeInt()
        ->and($places)->toBe($sorted)
        ->and(array_unique($places))->toHaveCount(count($places))
        ->and($said)->not->toContain(__('health.marked.held_back'));
});

it('draws no marked service among the rows of what runs, as running, or as waiting', function (): void {
    $waiting = TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('jellyfin'), WhatAServiceWaitsFor::aSecret('jellyfin.key')));
    $screen = theMarkedServicesScreen(AStackThatSupervises::holdingBack(WhatAMachineRuns::twoThings(), $waiting)->marking(theMarksTheAtticKeeps()));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect(array_map(static fn(WhatOneServiceSays $row): string => $row->id->named(), $screen->answer()->installed()))->toBe([])
        ->and($screen->answer()->waiting)->toBe([])
        ->and($said)->not->toContain(__('plugins.waiting.heading'))
        ->and($said)->toContain(__('health.nothing_is_running'));
});

it('says the proofs and the reason were held back where the stack held them back, never that no proof failed', function (): void {
    $screen = theMarkedServicesScreen(AStackThatSupervises::with(WhatAMachineRuns::twoThings())->marking(theMarksHeldBack()));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(
        __('health.marked.left_running', ['service' => 'sonarr']),
        __('health.marked.stopped', ['service' => 'jellyfin']),
        __('health.marked.held_back'),
    )
        ->and(array_count_values($said)[Catalogue::line('health.marked.held_back')] ?? 0)->toBe(2)
        ->and(array_filter($said, static fn(string $line): bool => str_starts_with($line, 'It could not be stopped again')))->toBe([])
        ->and($said)->not->toContain(__(WhatAProofCameTo::passed()->says()->saidOnTheScreen()));
});

it('draws nothing of a mark where the stack marks nothing', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMarkedServicesScreen(AStackThatSupervises::with(WhatAMachineRuns::twoThings())))->said();

    expect($said)->not->toContain(__('health.marked.heading'))
        ->and($said)->not->toContain(__('health.marked.held_back'));
});

it('says a service is marked first on the screen about it, and nothing of a mark on a service that carries none', function (): void {
    $marked = AStackThatSupervises::with(WhatAMachineRuns::twoThings())->marking(theMarksTheAtticKeeps());
    $sonarr = WhatTheDeviceWouldDraw::by(theScreenAboutAMarkedService($marked, 'sonarr'))->said();
    $jellyfin = WhatTheDeviceWouldDraw::by(theScreenAboutAMarkedService($marked, 'jellyfin'))->said();
    $unmarked = WhatTheDeviceWouldDraw::by(theScreenAboutAMarkedService(AStackThatSupervises::with(WhatAMachineRuns::twoThings()), 'sonarr'))->said();

    expect($sonarr)->toContain(__('health.marked.left_running', ['service' => 'sonarr']), __('health.marked.not_stopped', ['why' => 'the engine did not answer']), 'It reaches its indexer')
        ->and($jellyfin)->toContain(__('health.marked.stopped', ['service' => 'jellyfin']), 'It answered 502')
        ->and($jellyfin)->not->toContain(__('health.marked.left_running', ['service' => 'jellyfin']))
        ->and($unmarked)->not->toContain(__('health.marked.left_running', ['service' => 'sonarr']));
});

it('names each marked service on the wiring screen before what is wired, left running before stopped again, and says withheld detail is held back', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theWiringOfTheMarkedServices(AStackThatSupervises::with(WhatAMachineRuns::twoThings())->marking(theMarksTheAtticKeeps())))->said();
    $at = whereEachMarkLineStands(
        $said,
        Catalogue::line('stacks.wiring.road_in'),
        Catalogue::line('health.marked.heading'),
        Catalogue::line('health.marked.left_running', ['service' => 'sonarr']),
        Catalogue::line('health.marked.not_stopped', ['why' => 'the engine did not answer']),
        'It reaches its indexer',
        Catalogue::line('health.marked.stopped', ['service' => 'jellyfin']),
        'It answered 502',
        Catalogue::line('stacks.wiring.fills.label'),
    );
    $places = array_values($at);
    $sorted = $places;
    sort($sorted);
    $withheld = WhatTheDeviceWouldDraw::by(theWiringOfTheMarkedServices(AStackThatSupervises::with(WhatAMachineRuns::twoThings())->marking(theMarksHeldBack())))->said();
    $unmarked = WhatTheDeviceWouldDraw::by(theWiringOfTheMarkedServices(AStackThatSupervises::with(WhatAMachineRuns::twoThings())))->said();

    expect($at)->each->toBeInt()
        ->and($places)->toBe($sorted)
        ->and(array_count_values($withheld)[Catalogue::line('health.marked.held_back')] ?? 0)->toBe(2)
        ->and($withheld)->not->toContain(Catalogue::line(WhatAProofCameTo::passed()->says()->saidOnTheScreen()))
        ->and($unmarked)->not->toContain(Catalogue::line('health.marked.heading'));
});

it('names each disk that is low above the services, with what it holds, where it is, how much is free and how old that figure is', function (): void {
    $unread = AnAmountOfRoom::unread();
    $low = TheVolumes::of(
        AVolume::measured(WhatAVolumeHolds::Data, '/srv/media', HowMuchRoomAVolumeHas::counted(AnAmountOfRoom::of(2_000_000_000, 'free'), $unread, 0, $unread), WhereTheRoomStands::Critical, HowFreshAReadingIs::asOf(Instant::atEpochSeconds(1_800_000_000 - 7200))),
        AVolume::measured(WhatAVolumeHolds::Services, '', HowMuchRoomAVolumeHas::counted($unread, $unread, 0, $unread), WhereTheRoomStands::Exhausted, HowFreshAReadingIs::live()),
    );
    $screen = theMarkedServicesScreen(AStackThatSupervises::with(WhatAMachineRuns::twoThings())->runningLowOn($low));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();
    $free = $screen->answer()->low[0]->free;
    $size = $free instanceof ASizeAsShown ? __($free->said, $free->filling) : '';
    $services = array_keys($said, Catalogue::line('health.services_heading'), strict: true);

    expect($said)->toContain(
        Catalogue::line(WhatAVolumeHolds::Data->saidOnTheScreen()),
        '/srv/media',
        Catalogue::line(WhereTheRoomStands::Critical->saidOnTheScreen()),
        Catalogue::line('stacks.room.free', ['size' => is_string($size) ? $size : '']),
        Catalogue::line(WhatAVolumeHolds::Services->saidOnTheScreen()),
        Catalogue::line('stacks.room.free_unread'),
    )
        ->and($screen->answer()->low[0]->agoSaid)->not->toBe('')
        ->and($screen->answer()->low[1]->agoSaid)->toBe('')
        ->and((int) array_search('/srv/media', $said, strict: true))->toBeLessThan((int) end($services));
});

it('draws no disk where the stack named none as low', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMarkedServicesScreen(AStackThatSupervises::with(WhatAMachineRuns::twoThings())))->said();

    expect($said)->not->toContain(Catalogue::line('stacks.room.free_unread'))
        ->and($said)->not->toContain(Catalogue::line(WhatAVolumeHolds::Data->saidOnTheScreen()));
});
