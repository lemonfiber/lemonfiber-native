<?php

declare(strict_types=1);

namespace Tests\Feature;

use function __;
use function app;
use function array_count_values;
use function array_map;
use function array_search;
use function expect;
use function implode;
use function is_string;
use function it;

use Modules\Kernel\Api\AContainerLeftOver;
use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\AnUpdateOnOffer;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\AServiceStillDown;
use Modules\Kernel\Api\AVersionStep;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowAServiceTookIt;
use Modules\Kernel\Api\HowItEnded;
use Modules\Kernel\Api\HowServicesTookIt;
use Modules\Kernel\Api\HowTheNotesStand;
use Modules\Kernel\Api\HowToUndoIt;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\Release;
use Modules\Kernel\Api\Releases;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCopyInstalled;
use Modules\Kernel\Api\TheInstallsAStartOffers;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\TheServicesStillDown;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Kernel\Api\TheVersionSteps;
use Modules\Kernel\Api\Upkeep;
use Modules\Kernel\Api\WhatAnUpdateStops;
use Modules\Kernel\Api\WhatAReleaseDelivers;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Kernel\Api\WhatAVerbLeftAsItWas;
use Modules\Kernel\Api\WhatBecameOfAMoveInPlace;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatFollowedTheAct;
use Modules\Kernel\Api\WhatIsApprovedApart;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Modules\Kernel\Api\WhyTheStackIsNotBack;
use Modules\Operator\Internal\Presenters\HowAMoveInPlaceReads;
use Tests\Support\APluginAsItArrives;
use Tests\Support\AProofNotHeld;
use Tests\Support\AStepLeftUnsettled;
use Tests\Support\Fakes\AStackThatKeepsCurrent;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\TheThingScreenOfTheShed;
use Tests\Support\TheUpkeepScreenOfTheLoft;
use Tests\Support\WhatTheDeviceWouldDraw;

use function trans_choice;

/** The plugin that runs a service, moved in place. */
function thePluginOf(string $service): AMoveInPlace
{
    return AMoveInPlace::of(ServiceId::called($service), APluginId::called($service));
}

/** Seerr's plugin, installed at 0.19.2 by lemonfiber 0.19.1 and withdrawn since, whose update moves seerr for good. */
function seerrBehind(): AMoveInPlace
{
    return thePluginOf('seerr')->updating(TheCopyInstalled::known('0.19.2', '0.19.1', 'It handed out its key.')
        ->moving(TheVersionSteps::these(AVersionStep::of(ServiceId::called('seerr'), '3.2.0', '3.3.0')->permanently())));
}

/** Radarr's plugin, which the stack will not update because radarr ran a later version. */
function radarrRefused(): AMoveInPlace
{
    return thePluginOf('radarr')->updating(TheCopyInstalled::at('0.18.0')->moving(TheVersionSteps::these(
        AVersionStep::refused(ServiceId::called('radarr'), '6.0.0', '5.0.0', 'Radarr has been through 6.0.0.'),
    )));
}

/** A stack whose own services are all on their pins and that has an update waiting, with these plugins on offer. */
function aStackBehindOnlyOnPlugins(AMoveInPlace ...$moves): Upkeep
{
    return Upkeep::reported(
        AgainstThePins::UpdatesAvailable,
        Releases::none(),
        Services::none(),
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    )->runningOn(Release::called('0.20.0', noticeable: true, withdrawn: false, delivers: WhatAReleaseDelivers::saidNothing()))
        ->moving(TheMovesInPlace::these(...$moves), WhatBecameOfTheMovesInPlace::none());
}

/** The answer to an update that touched no service of the stack's own, as it came to these plugins. */
function anUpdateThatTried(HowServicesTookIt $went, WhatBecameOfAMoveInPlace ...$tried): HowAgreedWorkIsGoing
{
    return HowAgreedWorkIsGoing::done(whatAnUpdateCameTo($went, ...$tried));
}

/** What an update that touched no service of the stack's own came to for these plugins. */
function whatAnUpdateCameTo(HowServicesTookIt $went, WhatBecameOfAMoveInPlace ...$tried): Upkeep
{
    return Upkeep::reported(
        AgainstThePins::Current,
        Releases::none(),
        Services::none(),
        Services::none(),
        $went,
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    )->moving(TheMovesInPlace::none(), WhatBecameOfTheMovesInPlace::these(...$tried));
}

/** The same reading, stopping the proxy, seerr and jellyfin for a backup, or jellyfin alone. */
function aStackThatWouldStop(Upkeep $upkeep, bool $backsUp): Upkeep
{
    $proxy = ServiceId::called('traefik');
    $stops = $backsUp
        ? WhatAnUpdateStops::these(Services::these($proxy, ServiceId::called('seerr'), ServiceId::called('jellyfin')), Services::these($proxy))->forABackup()
        : WhatAnUpdateStops::these(Services::these(ServiceId::called('jellyfin')), Services::none());

    return $upkeep->offering(AnUpdateOnOffer::under(AnOffer::none(), $stops));
}

/** @param array<string, string> $with */
function aPluginLine(string $key, array $with = []): string
{
    $said = __($key, $with);

    return is_string($said) ? $said : $key;
}

/** @return list<string> */
function whatAStartDrew(WhatElseAVerbSaid $besides, AMoveInPlace ...$moves): array
{
    $ran = TheThingScreenOfTheShed::aVerbThatRan(WhereAServiceEndedUp::as('Sonarr', HowAServiceRuns::Healthy))->saying($besides)->naming(TheMovesInPlace::these(...$moves));

    return TheThingScreenOfTheShed::whatStartingSonarrDrew(TheThingScreenOfTheShed::theScreen(TheThingScreenOfTheShed::aStoppedSonarrThatCameTo(HowAgreedWorkIsGoing::done($ran))));
}

it('offers the update where only plugins are behind, and never says the stack is up to date', function (): void {
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackBehindOnlyOnPlugins(seerrBehind(), thePluginOf('jellyfin'), thePluginOf('sonarr'))));
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(
        __('updates.pins.updates-available'),
        __('updates.running_on', ['version' => '0.20.0']),
        trans_choice('updates.plugins.behind', 1),
        trans_choice('updates.moves.waiting', 2),
    )
        ->and($drawn->said())->not->toContain(__('updates.pins.current'))
        ->and($drawn->said())->not->toContain(trans_choice('updates.would_change', 0))
        ->and($drawn->offers())->toContain(__('updates.take_it'));
});

it('counts the services beside the plugins where both are behind', function (): void {
    $both = TheUpkeepScreenOfTheLoft::anEveningWorthSpending()->moving(TheMovesInPlace::these(seerrBehind()), WhatBecameOfTheMovesInPlace::none());
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with($both)));

    expect($drawn->said())->toContain(trans_choice('updates.behind', 2), trans_choice('updates.would_change', 2), trans_choice('updates.plugins.behind', 1))
        ->and($drawn->offers())->toContain(__('updates.take_it'))
        ->and($drawn->offers())->not->toContain(trans_choice('updates.take_them', 2));
});

it('says which plugin the stack will not update and why, and offers nothing, where it will take none of those it names', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackBehindOnlyOnPlugins(radarrRefused()))));

    expect($drawn->said())->toContain(__(HowAMoveInPlaceReads::WILL_NOT_UPDATE, ['plugin' => 'radarr', 'from' => '0.18.0']))
        ->and(implode(' ', $drawn->said()))->toContain('Radarr has been through 6.0.0.')
        ->and($drawn->offers())->not->toContain(__('updates.take_it'));
});

it('confirms a plugin update as an update from its version, with what it replaces and what it moves, and never as a move in place', function (): void {
    $keeping = AStackThatKeepsCurrent::with(aStackThatWouldStop(aStackBehindOnlyOnPlugins(seerrBehind(), thePluginOf('jellyfin'), radarrRefused()), backsUp: true));
    $comingDown = AStackThatSaysWhatIsComingDown::nothing();
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen($keeping, comingDown: $comingDown);
    $screen->wouldYouLike();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();
    $update = array_search(aPluginLine(HowAMoveInPlaceReads::WOULD_UPDATE, ['plugin' => 'seerr', 'from' => '0.19.2']), $drawn, strict: true);
    $move = array_search(aPluginLine(HowAMoveInPlaceReads::WOULD_TAKE, ['plugin' => 'jellyfin', 'service' => 'jellyfin']), $drawn, strict: true);

    expect($update)->toBeInt()
        ->and($move)->toBeInt()
        ->and($drawn[(int) $move - 1])->toBe(__(HowAMoveInPlaceReads::MOVES))
        ->and($drawn[(int) $update - 1])->toBe(__(HowAMoveInPlaceReads::UPDATES))
        ->and($drawn[(int) $update + 1])->toBe(__('updates.plugins.came_with', ['release' => '0.19.1']))
        ->and($drawn[(int) $update + 2])->toBe(__('updates.plugins.withdrawn'))
        ->and($drawn[(int) $update + 3])->toBe('It handed out its key.')
        ->and($drawn[(int) $update + 4])->toBe(__('updates.plugins.step', ['service' => 'seerr', 'from' => '3.2.0', 'to' => '3.3.0']))
        ->and($drawn)->toContain(
            __('updates.stops.for_the_backup'),
            __(HowAMoveInPlaceReads::WILL_NOT_UPDATE, ['plugin' => 'radarr', 'from' => '0.18.0']),
            'Radarr has been through 6.0.0.',
            trans_choice('updates.cannot_be_put_back', 1),
        )
        ->and($drawn)->not->toContain(__(HowAMoveInPlaceReads::WOULD_TAKE, ['plugin' => 'seerr', 'service' => 'seerr']))
        ->and($drawn)->not->toContain(__('updates.changes_nothing'))
        ->and(array_count_values($drawn)[aPluginLine(HowAMoveInPlaceReads::UPDATES)])->toBe(1)
        ->and($comingDown->asked())->toEqual([WhatAStopReaches::theWholeStack()]);

    $screen->agree();

    expect($keeping->taken())->toHaveCount(1);
});

it('asks no approval for a plugin the stack will not update', function (): void {
    $asking = radarrRefused()->asking(WhatIsApprovedApart::of(APluginAsItArrives::theGuard(), PluginLines::under('approvals', APluginAsItArrives::SHAPE_APPROVAL)));
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackBehindOnlyOnPlugins(seerrBehind(), $asking)));
    $screen->wouldYouLike();

    expect($screen->shapesOnOffer(approvable: true))->toBe([])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__(HowAMoveInPlaceReads::WILL_NOT_UPDATE, ['plugin' => 'radarr', 'from' => '0.18.0']));
});

it('says nothing of a backup where the update only moves parts in place', function (): void {
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackBehindOnlyOnPlugins(thePluginOf('jellyfin'))));
    $screen->wouldYouLike();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__('updates.stops.for_the_backup'))
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__(HowAMoveInPlaceReads::UPDATES));
});

it('reports a plugin updated, one that was not and why, and what it stopped again, and not that nothing changed', function (): void {
    $came = anUpdateThatTried(
        HowServicesTookIt::none()->stoppingAgain(Services::these(ServiceId::called('komga')))->leavingDown(TheServicesStillDown::these(AServiceStillDown::because(ServiceId::called('bazarr'), 'Bazarr waits for a key.'))),
        WhatBecameOfAMoveInPlace::taken(thePluginOf('seerr')->updating(TheCopyInstalled::at('0.19.2'))),
        WhatBecameOfAMoveInPlace::notTaken(thePluginOf('radarr')->updating(TheCopyInstalled::at('0.18.0')), 'its update was put back'),
        WhatBecameOfAMoveInPlace::taken(thePluginOf('jellyfin')),
    );
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();
    $kept = array_search(aPluginLine(HowAMoveInPlaceReads::NOT_UPDATED, ['plugin' => 'radarr', 'from' => '0.18.0']), $drawn, strict: true);

    expect($kept)->toBeInt()
        ->and($drawn[(int) $kept + 1])->toBe('its update was put back')
        ->and($drawn)->toContain(
            __(HowAMoveInPlaceReads::UPDATED, ['plugin' => 'seerr', 'from' => '0.19.2']),
            __(HowAMoveInPlaceReads::TOOK, ['plugin' => 'jellyfin', 'service' => 'jellyfin']),
            __('updates.stopped_again.heading'),
            __('updates.stopped_again.why'),
            'komga',
            __('updates.still_down.heading'),
            'bazarr',
            'Bazarr waits for a key.',
        )
        ->and($drawn)->not->toContain(__(HowAMoveInPlaceReads::TOOK, ['plugin' => 'seerr', 'service' => 'seerr']))
        ->and($drawn)->not->toContain(__('updates.touched_nothing'));
});

it('says an update changed nothing where it brought no plugin either, and stopped nothing again', function (): void {
    $came = anUpdateThatTried(HowServicesTookIt::none(), WhatBecameOfAMoveInPlace::notTaken(thePluginOf('seerr')->updating(TheCopyInstalled::at('0.19.2')), 'it was not approved'));
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();

    expect($drawn)->toContain(__('updates.touched_nothing'))
        ->and($drawn)->not->toContain(__('updates.stopped_again.heading'))
        ->and($drawn)->not->toContain(__('updates.still_down.heading'));
});

it('says a start leaves a plugin that is behind as it is, and which version it is at', function (): void {
    $drawn = whatAStartDrew(WhatElseAVerbSaid::nothing(), seerrBehind());

    expect($drawn)->toContain(
        __(HowAMoveInPlaceReads::UPDATES),
        __(HowAMoveInPlaceReads::CAN_UPDATE, ['plugin' => 'seerr', 'from' => '0.19.2']),
        'It handed out its key.',
        __('updates.moves.an_update_takes_it'),
    )
        ->and($drawn)->not->toContain(__(HowAMoveInPlaceReads::ON_OFFER, ['plugin' => 'seerr', 'service' => 'seerr']))
        ->and($drawn)->not->toContain(__(HowAMoveInPlaceReads::MOVES));
});

it('says a guard was updated, would be, or was not and why, and never that it took a service\'s place', function (): void {
    $behind = thePluginOf('decline')->updating(TheCopyInstalled::at('0.19.2'));
    $rows = new HowAMoveInPlaceReads()->guards(WhatBecameOfTheMovesInPlace::these(
        WhatBecameOfAMoveInPlace::taken($behind),
        WhatBecameOfAMoveInPlace::notTaken($behind, ''),
        WhatBecameOfAMoveInPlace::notTaken($behind, 'It asks an approval'),
    ));

    expect(array_map(static fn(object $row): array => [$row->said, $row->from, $row->owesAReason, $row->because], $rows))->toBe([
        [HowAMoveInPlaceReads::UPDATED, '0.19.2', false, ''],
        [HowAMoveInPlaceReads::GUARD_WOULD_UPDATE, '0.19.2', false, ''],
        [HowAMoveInPlaceReads::NOT_UPDATED, '0.19.2', true, 'It asks an approval'],
    ]);

    $drawn = whatAStartDrew(WhatElseAVerbSaid::these(WhatFollowedTheAct::said(WhatBecameOfTheMovesInPlace::these(WhatBecameOfAMoveInPlace::taken($behind)), TheStepsUnsettled::these()), TheInstallsAStartOffers::these(), PluginLines::none(), ''));

    expect($drawn)->toContain(__('updates.guards.no_yes'), __(HowAMoveInPlaceReads::UPDATED, ['plugin' => 'decline', 'from' => '0.19.2']));
});

it('names what a start left outside its fence, left over and cut off, and what the household misses', function (): void {
    $drawn = whatAStartDrew(WhatElseAVerbSaid::nothing()->leaving(
        WhatAVerbLeftAsItWas::missing('Live TV does not play in a web browser for now.', AContainerLeftOver::of('readarr', 'docker rm --force 0123456789ab')->withoutItsNetwork(), AContainerLeftOver::of('whisparr', 'docker rm --force c09876543210'))
            ->outsideTheirFence(Services::these(ServiceId::called('caddy'))),
    ));

    expect($drawn)->toContain(
        'Live TV does not play in a web browser for now.',
        __('health.left.outside_fence'),
        __('health.left.outside_fence_means'),
        'caddy',
        __('health.left.over'),
        __('health.left.over_means'),
        'readarr',
        __('health.left.cut_off', ['service' => 'readarr']),
        'docker rm --force 0123456789ab',
        'docker rm --force c09876543210',
    )
        ->and($drawn)->not->toContain(__('health.left.cut_off', ['service' => 'whisparr']))
        ->and(array_count_values($drawn)[aPluginLine('health.left.over')])->toBe(1);
});

it('says nothing was left where a start left nothing', function (): void {
    expect(whatAStartDrew(WhatElseAVerbSaid::nothing()))->not->toContain(__('health.left.outside_fence'))
        ->and(whatAStartDrew(WhatElseAVerbSaid::nothing()))->not->toContain(__('health.left.over'));
});

it('says every line about a plugin update in every language', function (string $locale): void {
    app()->setLocale($locale);

    foreach ([HowAMoveInPlaceReads::WOULD_UPDATE, HowAMoveInPlaceReads::CAN_UPDATE, HowAMoveInPlaceReads::WILL_NOT_UPDATE, HowAMoveInPlaceReads::UPDATED, HowAMoveInPlaceReads::NOT_UPDATED, HowAMoveInPlaceReads::GUARD_WOULD_UPDATE] as $said) {
        expect(aPluginLine($said, ['plugin' => 'plugin-seerr', 'from' => '0.19.2']))->toContain('plugin-seerr', '0.19.2')
            ->and(aPluginLine($said, ['plugin' => 'plugin-seerr', 'from' => '0.19.2']))->not->toContain(':plugin')
            ->and(aPluginLine($said, ['plugin' => 'plugin-seerr', 'from' => '0.19.2']))->not->toContain(':from')
            ->and(aPluginLine($said, ['plugin' => 'plugin-seerr', 'from' => '0.19.2']))->not->toContain('updates.');
    }
})->with(['en', 'nl']);

it('names every service that stops for the backup, what a plugin stops once more, and that the household\'s names go quiet, before the yes', function (): void {
    $seerr = seerrBehind()->stopping(Services::these(ServiceId::called('seerr'), ServiceId::called('seerr-db')));
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackThatWouldStop(aStackBehindOnlyOnPlugins($seerr), backsUp: true)));
    $before = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->wouldYouLike();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(
        __('updates.stops.heading'),
        __('updates.stops.for_the_backup'),
        'traefik',
        'seerr',
        'jellyfin',
        __('updates.stops.the_names', ['service' => 'traefik']),
        __('updates.stops.this_phone'),
        __('updates.stops.once_more', ['services' => 'seerr, seerr-db']),
    )
        ->and($drawn->offers())->toContain(__('health.go_ahead'))
        ->and($before)->not->toContain(__('updates.stops.heading'));
});

it('names only what a move in place stops where no backup is made, and nothing of the household\'s names', function (): void {
    $jellyfin = thePluginOf('jellyfin')->stopping(Services::these(ServiceId::called('jellyfin')));
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackThatWouldStop(aStackBehindOnlyOnPlugins($jellyfin), backsUp: false)));
    $screen->wouldYouLike();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(__('updates.stops.heading'), __('updates.stops.for_a_move'), 'jellyfin')
        ->and($said)->not->toContain(__('updates.stops.for_the_backup'))
        ->and($said)->not->toContain(__('updates.stops.this_phone'))
        ->and($said)->not->toContain(__('updates.stops.once_more', ['services' => 'jellyfin']));
});

it('adds nothing where the stack names nothing an update stops', function (): void {
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen(AStackThatKeepsCurrent::with(aStackBehindOnlyOnPlugins(seerrBehind())));
    $screen->wouldYouLike();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__('updates.stops.heading'));
});

it('goes ahead over a download only where the operator read of one or was told it could not be found out', function (AStackThatSaysWhatIsComingDown $comingDown, string $letting, bool $interrupts): void {
    $keeping = AStackThatKeepsCurrent::with(aStackThatWouldStop(aStackBehindOnlyOnPlugins(seerrBehind()), backsUp: true));
    $screen = TheUpkeepScreenOfTheLoft::theUpkeepScreen($keeping, comingDown: $comingDown);
    $screen->wouldYouLike();
    $screen->agree($letting);

    expect($keeping->taken())->toHaveCount(1)
        ->and($keeping->taken()[0]->interrupts())->toBe($interrupts);
})->with([
    'told of two, going ahead' => [AStackThatSaysWhatIsComingDown::twoDownloads(), 'go_ahead_now', true],
    'told of two, letting them finish' => [AStackThatSaysWhatIsComingDown::twoDownloads(), 'for_the_downloads', false],
    'could not be found out' => [AStackThatSaysWhatIsComingDown::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), 'go_ahead_now', true],
    'nothing coming down' => [AStackThatSaysWhatIsComingDown::nothing(), 'go_ahead_now', false],
]);

it('says what did not come through after an update, ahead of what it came to', function (): void {
    $came = HowAgreedWorkIsGoing::done(whatAnUpdateCameTo(HowServicesTookIt::none(), WhatBecameOfAMoveInPlace::taken(thePluginOf('seerr')->updating(TheCopyInstalled::at('0.19.2'))))->followedBy(AStepLeftUnsettled::afterTheAct()));
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();

    $updated = __(HowAMoveInPlaceReads::UPDATED, ['plugin' => 'seerr', 'from' => '0.19.2']);

    expect($drawn)->toContain($updated, ...AStepLeftUnsettled::drawnAfterItHeld())
        ->and(array_search(__('health.unsettled.held.heading'), $drawn, strict: true))->toBeLessThan((int) array_search($updated, $drawn, strict: true));
});

it('claims nothing of an update that did not bring everything, beside a step that did not come through', function (HowServicesTookIt $went, WhatBecameOfAMoveInPlace $move): void {
    $came = HowAgreedWorkIsGoing::done(whatAnUpdateCameTo($went, $move)->followedBy(AStepLeftUnsettled::afterTheAct()));
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();

    expect($drawn)->toContain(...AStepLeftUnsettled::drawn())
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'));
})->with([
    'a plugin that was not updated' => [HowServicesTookIt::none(), fn(): WhatBecameOfAMoveInPlace => WhatBecameOfAMoveInPlace::notTaken(seerrBehind(), 'its update was put back')],
    'a service still down' => [fn(): HowServicesTookIt => HowServicesTookIt::none()->leavingDown(TheServicesStillDown::these(AServiceStillDown::because(ServiceId::called('bazarr'), 'Bazarr waits for a key.'))), fn(): WhatBecameOfAMoveInPlace => WhatBecameOfAMoveInPlace::taken(seerrBehind())],
]);

it('says first that the stack is not back where an update moved everything and the stack would not start again, with what to do', function (): void {
    $why = 'The stack would not start again afterwards: the port is taken. lemonfiber up brings the rest of the stack back.';
    $moved = HowAServiceTookIt::of(ServiceId::called('sonarr'), HowItEnded::Updated, HowToUndoIt::Rollback);
    $drew = static fn(HowServicesTookIt $went): array => WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), HowAgreedWorkIsGoing::done(whatAnUpdateCameTo($went)->followedBy(AStepLeftUnsettled::afterTheAct())))))->said();
    $drawn = $drew(HowServicesTookIt::these($moved)->halting(WhyTheStackIsNotBack::said($why)));
    $at = static fn(string $line): int => (int) array_search($line, $drawn, strict: true);

    expect($drawn)->toContain(__('updates.halted'), $why, 'sonarr', ...AStepLeftUnsettled::drawn())
        ->and((int) array_search(__('updates.halted'), $drawn, strict: true))->toBeLessThan($at('sonarr'))
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'))
        ->and($drew(HowServicesTookIt::these($moved)))->not->toContain(__('updates.halted'));
});

it('claims nothing of an update after which a service it started did not come out as it should', function (string $how): void {
    $came = HowAgreedWorkIsGoing::done(whatAnUpdateCameTo(HowServicesTookIt::none()->proving(AProofNotHeld::named($how)), WhatBecameOfAMoveInPlace::taken(seerrBehind()))->followedBy(AStepLeftUnsettled::afterTheAct()));
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();

    expect($drawn)->toContain(...AStepLeftUnsettled::drawn())
        ->and($drawn)->not->toContain(__('health.unsettled.held.means'));
})->with(AProofNotHeld::everyWay());

it('never says an update finished without changing anything where the stack is not back as it was', function (): void {
    $came = anUpdateThatTried(HowServicesTookIt::none()->halting(WhyTheStackIsNotBack::said('The stack would not start again afterwards: the port is taken.')), WhatBecameOfAMoveInPlace::notTaken(seerrBehind(), 'the stack was not whole'));
    $drawn = WhatTheDeviceWouldDraw::by(TheUpkeepScreenOfTheLoft::aScreenThatTookTheUpdate(AStackThatKeepsCurrent::whichTook(aStackBehindOnlyOnPlugins(seerrBehind()), $came)))->said();

    expect($drawn)->toContain(__('updates.halted'))
        ->and($drawn)->not->toContain(__('updates.touched_nothing'));
});
