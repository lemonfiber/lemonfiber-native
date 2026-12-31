<?php

declare(strict_types=1);

use Modules\Kernel\Api\ADownloadItWouldInterrupt;
use Modules\Kernel\Api\AHolderReached;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowADownloadComes;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\HowFarAHolderWasReached;
use Modules\Kernel\Api\ProposedChange;
use Modules\Kernel\Api\Setting;
use Modules\Kernel\Api\Settings;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\TheHoldersReached;
use Modules\Kernel\Api\WhatAChangeComesTo;
use Modules\Kernel\Api\WhatASettingHolds;
use Modules\Kernel\Api\WhatItHoldsNow;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WhetherToWait;
use Modules\Kernel\Api\WhoPutItThere;
use Modules\Operator\Internal\Screens\WhatThisStackIsSetTo;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AStackThatIsSet;
use Tests\Support\Fakes\AStackToldToChangeSomething;
use Tests\Support\TheSettingsOfTheLoft;
use Tests\Support\WhatTheDeviceWouldDraw;

/** The Usenet login's user, changed from one account to another. */
function theUsenetUserChanged(Stance $stance, WhatAChangeComesTo $comesTo): WhereTheChangeStands
{
    return WhereTheChangeStands::at(ProposedChange::of('USENET_USER', 'household-2', WhatItHoldsNow::shown('household'), Cost::Consequential), $stance, $comesTo)->offering(AnOffer::named('what-was-read'));
}

/** Each client the stack reports the changed login handed on to: one given it, one still to be, and one not. */
function theClientsItWasHandedOnTo(): TheHoldersReached
{
    return TheHoldersReached::of(
        AHolderReached::said('sabnzbd', HowFarAHolderWasReached::Updated, ''),
        AHolderReached::said('nzbget', HowFarAHolderWasReached::Pending, 'It takes the login on its next restart'),
        AHolderReached::said('prowlarr', HowFarAHolderWasReached::Failed, 'It did not answer'),
    );
}

/** One client as drawn, with how far the stack says the login reached it. */
function aClientAsDrawn(string $client, HowFarAHolderWasReached $reach): string
{
    return Catalogue::line('config.handed_on.consumer', ['consumer' => $client, 'reach' => Catalogue::line(sprintf('config.handed_on.reach.%s', $reach->value))]);
}

/** The settings screen with the Usenet user open and a new one typed, asked what the change would come to. */
function theUsenetUserAskedAbout(AStackToldToChangeSomething $adjusting): WhatThisStackIsSetTo
{
    $screen = TheSettingsOfTheLoft::screen(AStackThatIsSet::to(Settings::of(Setting::called('USENET_USER', WhatASettingHolds::shown('household'), WhoPutItThere::bundled()))), $adjusting);
    $screen->change('USENET_USER');
    $screen->__syncProperty('typed', 'household-2');
    $screen->wouldBe('USENET_USER');

    return $screen;
}

it('names each client the stack says a landed change handed the login on to, as given it, still to be given it, or not given it with its reason', function (): void {
    $adjusting = AStackToldToChangeSomething::saying(theUsenetUserChanged(Stance::Pending, WhatAChangeComesTo::nothing()->interrupting(ADownloadItWouldInterrupt::of('A film', HowADownloadComes::Usenet, 40))));
    $screen = theUsenetUserAskedAbout($adjusting);
    $screen->agree('USENET_USER', WhetherToWait::ForTheDownloads->value);
    $screen->change('USENET_USER');

    $adjusting->thenBecomes(HowAgreedWorkIsGoing::done(theUsenetUserChanged(Stance::Applied, WhatAChangeComesTo::nothing())->handedOnTo(theClientsItWasHandedOnTo())));
    $screen->whileItRuns();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(
        Catalogue::line('config.handed_on.heading'),
        aClientAsDrawn('sabnzbd', HowFarAHolderWasReached::Updated),
        aClientAsDrawn('nzbget', HowFarAHolderWasReached::Pending),
        'It takes the login on its next restart',
        aClientAsDrawn('prowlarr', HowFarAHolderWasReached::Failed),
        'It did not answer',
    );
});

it('says no client has the login that the stack does not name', function (): void {
    $screen = theUsenetUserAskedAbout(AStackToldToChangeSomething::saying(theUsenetUserChanged(Stance::Applied, WhatAChangeComesTo::nothing())->handedOnTo(TheHoldersReached::of(
        AHolderReached::said('sabnzbd', HowFarAHolderWasReached::Updated, ''),
    ))));

    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(aClientAsDrawn('sabnzbd', HowFarAHolderWasReached::Updated))
        ->and(implode("\n", $drawn->said()))->not->toContain('nzbget')
        ->and(implode("\n", $drawn->said()))->not->toContain('prowlarr');
});

it('draws nothing of handing on where the stack names no client', function (): void {
    $screen = theUsenetUserAskedAbout(AStackToldToChangeSomething::saying(theUsenetUserChanged(Stance::Applied, WhatAChangeComesTo::nothing())));

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(Catalogue::line('config.handed_on.heading'));
});
