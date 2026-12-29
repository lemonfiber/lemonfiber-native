<?php

declare(strict_types=1);

use Modules\Kernel\Api\AnInstallAStartOffers;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheInstallsAStartOffers;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Operator\Internal\Screens\WhatToDoWithThis;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\TheThingScreenOfTheShed;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatTheDeviceWouldDraw;

// Before a start that installs parts gets its yes, the operator
// reads which running services stop for it and what is still coming down in them.

/** A start of the library form waiting on a yes to install the guard, which stops and starts these services again. */
function aStartInstallingTheGuard(string ...$restarts): AStackThatSupervises
{
    $installs = TheInstallsAStartOffers::these(AnInstallAStartOffers::of('plugin-gluetun', ''))
        ->restarting(Services::these(...array_map(ServiceId::called(...), array_values($restarts))));

    return AStackThatSupervises::with(WhatAMachineRuns::twoThings())
        ->declaring(WhatAMachineRuns::libraryAndFull())
        ->whichCameTo(HowAgreedWorkIsGoing::done(
            WhatTheVerbCameTo::unstarted(WhetherItWasRehearsed::CarriedOut, WhereTheServicesEndedUp::of(), TheServicesLeftOut::of(), ThePortsHeld::of(), TheStackEdits::these())
                ->offering(AnOffer::named('the-installs-offer'))
                ->saying(WhatElseAVerbSaid::these(WhatBecameOfTheMovesInPlace::none(), $installs, PluginLines::none(), '')),
        ));
}

/** The library form's screen, once a start of it answered what it would install. */
function theLibraryAskedToStart(AStackThatSupervises $stack, AStackThatSaysWhatIsComingDown $interrupting): WhatToDoWithThis
{
    $screen = TheThingScreenOfTheShed::theScreen($stack, 'library', comingDown: $interrupting);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->wouldYouLike(WhatToDoWithIt::Start->value);
    TheThingScreenOfTheShed::aWakeOf($screen);

    return $screen;
}

/** @return list<string> the services each question named, one line a question */
function theServicesAStartAskedAbout(AStackThatSaysWhatIsComingDown $interrupting): array
{
    return array_map(static function (WhatAStopReaches $reach): string {
        $named = [];

        foreach ($reach->services() as $service) {
            $named[] = $service->named();
        }

        return implode(', ', $named);
    }, $interrupting->asked());
}

it('names each service a start starts again and what is still coming down in them, before its yes is offered', function (): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $screen = theLibraryAskedToStart(aStartInstallingTheGuard('qbittorrent', 'prowlarr'), $interrupting);
    $first = WhatTheDeviceWouldDraw::by($screen);
    $later = WhatTheDeviceWouldDraw::onTheThirdFrame($screen);

    expect($first->offers())->not->toContain(__('health.installs.install_and_start'))
        ->and($later->offers())->toContain(__('health.installs.install_and_start'))
        ->and($later->offers())->not->toContain(__('health.coming.let_them_finish'))
        ->and($later->said())->toContain(__('plugins.starts_again'), 'qbittorrent', 'prowlarr', __('health.coming.interrupts'))
        ->and(theServicesAStartAskedAbout($interrupting))->toBe(['qbittorrent, prowlarr']);
});

it('names the services and adds nothing more where nothing is coming down', function (): void {
    $drawn = WhatTheDeviceWouldDraw::onTheFourthFrame(theLibraryAskedToStart(aStartInstallingTheGuard('qbittorrent'), AStackThatSaysWhatIsComingDown::nothing()));

    expect($drawn->said())->toContain(__('plugins.starts_again'), 'qbittorrent')
        ->and($drawn->said())->not->toContain(__('health.coming.heading'))
        ->and($drawn->said())->not->toContain(__('health.coming.interrupts'))
        ->and($drawn->offers())->toContain(__('health.installs.install_and_start'));
});

it('says it could not find out where the stack cannot be asked, and still offers the start', function (): void {
    $drawn = WhatTheDeviceWouldDraw::onTheFourthFrame(theLibraryAskedToStart(aStartInstallingTheGuard('qbittorrent'), AStackThatSaysWhatIsComingDown::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))));

    expect($drawn->said())->toContain(__('health.coming.unknown'))
        ->and($drawn->offers())->toContain(__('health.installs.install_and_start'));
});

it('asks nothing and adds nothing on a first start, where nothing runs yet', function (): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $drawn = WhatTheDeviceWouldDraw::onTheSecondFrame(theLibraryAskedToStart(aStartInstallingTheGuard(), $interrupting));

    expect($interrupting->asked())->toBe([])
        ->and($drawn->offers())->toContain(__('health.installs.install_and_start'))
        ->and($drawn->said())->not->toContain(__('plugins.starts_again'))
        ->and($drawn->said())->not->toContain(__('health.coming.heading'));
});

it('keeps what the start interrupts out of a question about another verb, and lets go of it once the start is sent', function (): void {
    $screen = theLibraryAskedToStart(aStartInstallingTheGuard('qbittorrent'), AStackThatSaysWhatIsComingDown::twoDownloads());
    WhatTheDeviceWouldDraw::onTheFourthFrame($screen);
    $screen->wouldYouLike(WhatToDoWithIt::Restart->value);
    $asked = WhatTheDeviceWouldDraw::by($screen);
    $screen->neverMind();
    $again = WhatTheDeviceWouldDraw::onTheFourthFrame($screen);
    $screen->installAndStart();

    expect($asked->said())->not->toContain(__('health.coming.interrupts'))
        ->and($again->said())->toContain(__('health.coming.interrupts'))
        ->and($screen->whatItInterrupts())->toBeNull()
        ->and($screen->stillAsksWhatItInterrupts())->toBeFalse();
});
