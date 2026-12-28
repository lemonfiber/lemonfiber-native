<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\AVersionStep;
use Modules\Kernel\Api\HowServicesTookIt;
use Modules\Kernel\Api\HowTheNotesStand;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\Releases;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TakingAnUpdate;
use Modules\Kernel\Api\TheCopyInstalled;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\TheShapesTaken;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\TheVersionSteps;
use Modules\Kernel\Api\Upkeep;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatIsApprovedApart;
use Tests\Support\TheWordCarriedOut;

/** An update to `jellyfin`, offered under the name it is given. */
function anUpdateOffered(AnOffer $offer): Upkeep
{
    return Upkeep::reported(
        AgainstThePins::UpdatesAvailable,
        Releases::none(),
        Services::these(ServiceId::called('jellyfin')),
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    )->offering($offer);
}

/** The offer an update carries back, as a word. */
function theOfferCarried(TakingAnUpdate $taking): string
{
    return $taking->offer()->either(
        named: static fn(string $named): TheWordCarriedOut => new TheWordCarriedOut($named),
        none: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
    )->said;
}

it('carries back the offer the operator read', function (): void {
    expect(theOfferCarried(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::named('3f2a91c0')))))->toBe('3f2a91c0')
        ->and(theOfferCarried(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::none()))))->toBe('none');
});

it('is asked for by the name lemonfiber gives the action, before and after there is one', function (): void {
    $taking = TakingAnUpdate::offeredBy(Upkeep::reported(
        AgainstThePins::UpdatesAvailable,
        Releases::none(),
        Services::these(ServiceId::called('jellyfin')),
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    ));

    expect($taking->asked())->toBe('update')
        ->and(TakingAnUpdate::named())->toBe('update');
});

it('carries the moves in place the operator read', function (): void {
    $moves = TheMovesInPlace::these(AMoveInPlace::of(ServiceId::called('jellyfin'), APluginId::called('plugin-jellyfin')));

    expect(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::none())->moving($moves, WhatBecameOfTheMovesInPlace::none()))->movesInPlace())->toBe($moves)
        ->and(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::none()))->movesInPlace())->toHaveCount(0);
});

/** The plugin that runs seerr, installed at 0.19.2, whose update asks these approvals and moves seerr as `$step` says. */
function anUpdateOfSeerr(?AVersionStep $step = null, string ...$approvals): AMoveInPlace
{
    return AMoveInPlace::of(ServiceId::called('seerr'), APluginId::called('plugin-seerr'))
        ->asking(WhatIsApprovedApart::of(TheShapesTaken::these(), PluginLines::under('approvals', ...$approvals)))
        ->updating(TheCopyInstalled::at('0.19.2')->moving(TheVersionSteps::these(...($step instanceof AVersionStep ? [$step] : []))));
}

/** The update a stack with none of its own services behind offers, bringing these plugins. */
function anUpdateBringing(AMoveInPlace ...$moves): TakingAnUpdate
{
    return TakingAnUpdate::offeredBy(Upkeep::reported(
        AgainstThePins::UpdatesAvailable,
        Releases::none(),
        Services::none(),
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    )->moving(TheMovesInPlace::these(...$moves), WhatBecameOfTheMovesInPlace::none()));
}

/** @return list<string> */
function theServicesNamed(Services $services): array
{
    $named = [];

    foreach ($services as $service) {
        $named[] = $service->named();
    }

    return $named;
}

it('stops the whole stack for a service of its own or a plugin update, and only the services it moves in place otherwise', function (): void {
    $inPlace = AMoveInPlace::of(ServiceId::called('jellyfin'), APluginId::called('plugin-jellyfin'));

    expect(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::none()))->reach())->toEqual(WhatAStopReaches::theWholeStack())
        ->and(anUpdateBringing($inPlace, anUpdateOfSeerr())->reach())->toEqual(WhatAStopReaches::theWholeStack())
        ->and(anUpdateBringing($inPlace)->reach())->toEqual(WhatAStopReaches::theServices(ServiceId::called('jellyfin')));
});

it('stops for a backup first where a service of its own moves, or a plugin is updated with every approval it asks given', function (): void {
    $inPlace = AMoveInPlace::of(ServiceId::called('jellyfin'), APluginId::called('plugin-jellyfin'));
    $asking = anUpdateBringing(anUpdateOfSeerr(null, 'render@seerr'));

    expect(TakingAnUpdate::offeredBy(anUpdateOffered(AnOffer::none()))->backsUpFirst())->toBeTrue()
        ->and(anUpdateBringing($inPlace)->backsUpFirst())->toBeFalse()
        ->and(anUpdateBringing(anUpdateOfSeerr())->backsUpFirst())->toBeTrue()
        ->and($asking->backsUpFirst())->toBeFalse()
        ->and($asking->approving(PluginLines::under('approved', 'render@seerr'))->backsUpFirst())->toBeTrue();
});

it('names a service a plugin update moves for good among those that cannot be put back, once, and none it will not move', function (): void {
    $forGood = AVersionStep::of(ServiceId::called('seerr'), '3.2.0', '3.3.0')->permanently();
    $refused = AVersionStep::refused(ServiceId::called('radarr'), '6.0.0', '5.0.0', 'It has been through 6.0.0')->permanently();

    expect(theServicesNamed(anUpdateBringing(anUpdateOfSeerr($forGood), anUpdateOfSeerr($forGood), anUpdateOfSeerr($refused))->cannotBePutBack()))->toBe(['seerr'])
        ->and(anUpdateBringing(anUpdateOfSeerr($forGood))->cannotBeWhollyUndone())->toBeTrue()
        ->and(anUpdateBringing(anUpdateOfSeerr(AVersionStep::of(ServiceId::called('seerr'), '3.2.0', '3.3.0')))->cannotBeWhollyUndone())->toBeFalse();
});
