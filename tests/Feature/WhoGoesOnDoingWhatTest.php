<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACapabilityLeftContested;
use Modules\Kernel\Api\ACapabilityStillFilled;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\APluginInstall;
use Modules\Kernel\Api\Capability;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowExtendingItIsGoing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheCapabilitiesStillFilled;
use Modules\Kernel\Api\TheContestsLeft;
use Modules\Kernel\Api\TheGrantsAsked;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePluginChanges;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingsItOverrides;
use Modules\Kernel\Api\TheShapesTaken;
use Modules\Kernel\Api\TheUpstreamsWritten;
use Modules\Kernel\Api\WhatAnInstallChanges;
use Modules\Kernel\Api\WhatTheChecksMade;
use Modules\Kernel\Api\WhetherAFillerRuns;
use Modules\Operator\Internal\Screens\WhatExtendsThisStack;
use Tests\Support\APluginAsItArrives;
use Tests\Support\Fakes\AStackThatExtendsItself;
use Tests\Support\ThePluginsScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

// Which service does what once a plugin is installed, on the reading of an
// install and of an update and before the yes.

/** An answer about installing Tdarr that leaves these contested and these to the services that fill them. */
function tdarrLeaving(TheContestsLeft $contests, TheCapabilitiesStillFilled $filled, bool $recorded = false): ThePlugins
{
    return ThePlugins::about(
        TheInstalledPlugins::these(APluginAsItArrives::held()),
        ThePluginSources::these(),
        APluginAsItArrives::AGREEMENT,
        APluginInstall::reported(
            APluginAsItArrives::held(),
            recorded: $recorded,
            changing: WhatAnInstallChanges::these(ThePluginChanges::these(), $contests, TheSettingsItOverrides::these(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled($filled),
            proofs: TheProofs::these(),
            checks: WhatTheChecksMade::notAsked(),
        ),
    );
}

/** The plugins screen with that answer in front of the operator. */
function theScreenSayingWhoGoesOn(ThePlugins ...$answers): WhatExtendsThisStack
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('g', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('a', Fingerprint::CHARACTERS)),
    );
    $screen = ThePluginsScreen::on($stack, AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), ...array_map(HowExtendingItIsGoing::done(...), $answers)));
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->answer();

    return $screen;
}

/** Transcoding, which Unmanic goes on doing, running or not. */
function whatUnmanicGoesOnDoing(WhetherAFillerRuns $runs): TheCapabilitiesStillFilled
{
    return TheCapabilitiesStillFilled::these(ACapabilityStillFilled::by(Capability::called('transcode'), 'Unmanic', 'Tdarr', $runs));
}

it('names before the yes the service that goes on doing what the plugin can do, and that the plugin does nothing for it until it is chosen', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving(TheContestsLeft::these(), whatUnmanicGoesOnDoing(WhetherAFillerRuns::Runs))));

    expect($drawn->said())->toContain('transcode', __('plugins.still_filled'), __('plugins.goes_on_doing', ['filler' => 'Unmanic', 'candidate' => 'Tdarr']))
        ->and($drawn->said())->not->toContain(__('plugins.none_still_filled'))
        ->and($drawn->said())->not->toContain(__('plugins.filler_not_running', ['filler' => 'Unmanic', 'candidate' => 'Tdarr']))
        ->and($drawn->said())->not->toContain(__('plugins.filler_not_said', ['filler' => 'Unmanic']))
        ->and($drawn->offers())->toContain(__('plugins.where_to_choose_for', ['capability' => 'transcode']), __('plugins.install'));
});

it('says nothing answers where the one that goes on doing it does not run, and that the stack did not say where it did not', function (): void {
    $stopped = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving(TheContestsLeft::these(), whatUnmanicGoesOnDoing(WhetherAFillerRuns::DoesNotRun))))->said();
    $unsaid = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving(TheContestsLeft::these(), whatUnmanicGoesOnDoing(WhetherAFillerRuns::NotSaid))))->said();

    expect($stopped)->toContain(__('plugins.filler_not_running', ['filler' => 'Unmanic', 'candidate' => 'Tdarr']))
        ->and($unsaid)->toContain(__('plugins.filler_not_said', ['filler' => 'Unmanic']))
        ->and($unsaid)->not->toContain(__('plugins.filler_not_running', ['filler' => 'Unmanic', 'candidate' => 'Tdarr']));
});

it('says of a contested capability what does it now, that it stops being asked, and what then reaches nothing', function (): void {
    $contests = TheContestsLeft::these(ACapabilityLeftContested::filledUntilThen('transcode', 'sonarr', PluginLines::under('claimants', 'tdarr', 'unmanic'), 'Unmanic', goesOn: false));
    $read = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving($contests, TheCapabilitiesStillFilled::these())));
    $done = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving($contests, TheCapabilitiesStillFilled::these(), recorded: true)))->said();

    expect($read->said())->toContain(__('plugins.asked_by', ['by' => 'sonarr']), __('plugins.stops_being_asked', ['now' => 'Unmanic']), __('plugins.reaches_nothing', ['by' => 'sonarr']), __('plugins.none_still_filled'))
        ->and($read->offers())->toContain(__('plugins.where_to_choose_for', ['capability' => 'transcode']))
        ->and($done)->toContain(__('plugins.is_no_longer_asked', ['now' => 'Unmanic']))
        ->and($done)->not->toContain(__('plugins.stops_being_asked', ['now' => 'Unmanic']));
});

it('says what goes on as it was last told takes no change until somebody chooses, and does not say it stops', function (): void {
    $claimants = PluginLines::under('claimants', 'tdarr');
    $filled = ACapabilityLeftContested::filledUntilThen('streams.guard', 'jellyfin', $claimants, 'The guard', goesOn: true);
    $goesOn = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving(TheContestsLeft::these($filled), TheCapabilitiesStillFilled::these())))->said();
    $unfilled = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(tdarrLeaving(TheContestsLeft::these(ACapabilityLeftContested::over('streams.guard', 'jellyfin', $claimants)), TheCapabilitiesStillFilled::these())))->said();

    expect($goesOn)->toContain(__('plugins.goes_on_as_told', ['now' => 'The guard']))
        ->and($goesOn)->not->toContain(__('plugins.stops_being_asked', ['now' => 'The guard']))
        ->and($goesOn)->not->toContain(__('plugins.reaches_nothing', ['by' => 'jellyfin']))
        ->and($unfilled)->toContain(__('plugins.reaches_nothing', ['by' => 'jellyfin']))
        ->and($unfilled)->not->toContain(__('plugins.stops_being_asked', ['now' => '']));
});

it('says nothing of who does what where the install was put back', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenSayingWhoGoesOn(APluginAsItArrives::thePutBack()))->said();

    expect($said)->toContain(__('plugins.put_back'))
        ->and($said)->not->toContain(__('plugins.contests'))
        ->and($said)->not->toContain(__('plugins.still_filled'));
});

it('says in an update\'s reading too which service goes on doing what', function (): void {
    $screen = ThePluginsScreen::on(
        Stack::of(StackId::of(Nonce::of(str_repeat('h', Nonce::SHORTEST))), StackName::of('The loft'), Address::of('https://192.168.1.42:8443'), Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS))),
        AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), HowExtendingItIsGoing::done(APluginAsItArrives::theUpdateReading())),
    );
    WhatTheDeviceWouldDraw::by($screen);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->actOnTheRow('update', 0);
    $screen->whileItRuns();
    WhatTheDeviceWouldDraw::by($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('plugins.goes_on_doing', ['filler' => 'MediaInfo', 'candidate' => 'Tdarr']), __('plugins.filler_not_running', ['filler' => 'MediaInfo', 'candidate' => 'Tdarr']))
        ->and($drawn->offers())->toContain(__('plugins.where_to_choose_for', ['capability' => 'media-info']));
});
