<?php

declare(strict_types=1);

use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\AnUpdateOnOffer;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\AStackEdit;
use Modules\Kernel\Api\AVersionStep;
use Modules\Kernel\Api\HowServicesTookIt;
use Modules\Kernel\Api\HowTheNotesStand;
use Modules\Kernel\Api\NothingToTake;
use Modules\Kernel\Api\Release;
use Modules\Kernel\Api\Releases;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TakingAnUpdate;
use Modules\Kernel\Api\TheCopyInstalled;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\TheVersionSteps;
use Modules\Kernel\Api\Upkeep;
use Modules\Kernel\Api\WhatAnUpdateStops;
use Modules\Kernel\Api\WhatAReleaseDelivers;
use Modules\Kernel\Api\WhatBecameOfAMoveInPlace;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Tests\Support\TheWordCarriedOut;

/** A release in the record, standing or withdrawn. */
function aReleaseInTheRecord(string $version, bool $withdrawn = false): Release
{
    return Release::called($version, noticeable: true, withdrawn: $withdrawn, delivers: WhatAReleaseDelivers::saidNothing());
}

/** A reading running `4.1.0`, saying what the pins say and moving what it is given. */
function aReadingWhosePinsSay(AgainstThePins $pins, Services $changing, bool $runningWithdrawn = false): Upkeep
{
    return Upkeep::reported(
        $pins,
        Releases::these(aReleaseInTheRecord('4.1.0', $runningWithdrawn), aReleaseInTheRecord('4.0.16')),
        $changing,
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    )->runningOn(aReleaseInTheRecord('4.1.0', $runningWithdrawn));
}

/** The plugin that runs seerr. */
function aPluginOfSeerr(): AMoveInPlace
{
    return AMoveInPlace::of(ServiceId::called('seerr'), APluginId::called('plugin-seerr'));
}

it('says there is an update to take only where the pins say one is available', function (): void {
    $taking = [];

    foreach (AgainstThePins::cases() as $pins) {
        if ($pins->hasAnUpdateToTake()) {
            $taking[] = $pins;
        }
    }

    expect($taking)->toBe([AgainstThePins::UpdatesAvailable]);
});

it('offers nothing where the stack said every service is on its pin', function (): void {
    // Releases are listed whatever the pins say, because they are history. A
    // reading that offered an update for having a history would offer one to
    // every stack there is.
    $current = aReadingWhosePinsSay(AgainstThePins::Current, Services::these(ServiceId::called('jellyfin')));

    expect($current->hasSomethingToOffer())->toBeFalse()
        ->and($current->history()->count())->toBe(2)
        ->and(fn(): TakingAnUpdate => TakingAnUpdate::offeredBy($current))->toThrow(NothingToTake::class, 'current');
});

it('offers a move in place or a plugin update where only plugins are behind', function (): void {
    foreach ([aPluginOfSeerr(), aPluginOfSeerr()->updating(TheCopyInstalled::at('0.19.2'))] as $move) {
        $behind = aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::none())->moving(TheMovesInPlace::these($move), WhatBecameOfTheMovesInPlace::none());

        expect($behind->hasSomethingToOffer())->toBeTrue()
            ->and([...TakingAnUpdate::offeredBy($behind)->movesInPlace()])->toBe([$move]);
    }
});

it('offers no plugin update the stack will not take, none onto a withdrawn release, and none off a run\'s own report', function (): void {
    $update = TheMovesInPlace::these(aPluginOfSeerr()->updating(TheCopyInstalled::at('0.19.2')));
    $refused = TheMovesInPlace::these(aPluginOfSeerr()->updating(TheCopyInstalled::at('0.19.2')->moving(TheVersionSteps::these(
        AVersionStep::refused(ServiceId::called('seerr'), '3.3.0', '3.2.0', 'It has been through 3.3.0'),
    ))));
    $offers = static fn(Upkeep $upkeep, TheMovesInPlace $moves): bool => $upkeep->moving($moves, WhatBecameOfTheMovesInPlace::none())->hasSomethingToOffer();

    expect($offers(aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::none()), $refused))->toBeFalse()
        ->and($offers(aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::none(), runningWithdrawn: true), $update))->toBeFalse()
        ->and($offers(aReadingWhosePinsSay(AgainstThePins::Something, Services::none()), $update))->toBeFalse();

    foreach ([AgainstThePins::Current, AgainstThePins::Updated, AgainstThePins::Partial, AgainstThePins::Failed] as $said) {
        expect($offers(aReadingWhosePinsSay($said, Services::none()), $update))->toBeFalse();
    }
});

it('offers nothing where the pins stand in a word this app has no word for, and says so in the shared word', function (): void {
    $unknown = aReadingWhosePinsSay(AgainstThePins::Something, Services::these(ServiceId::called('jellyfin')));

    expect($unknown->hasSomethingToOffer())->toBeFalse()
        ->and(fn(): TakingAnUpdate => TakingAnUpdate::offeredBy($unknown))
        ->toThrow(NothingToTake::class, 'The stack said its services are `something` and offered nothing to take, so no update can be agreed to.');
});

it('offers the update where the stack said one is available', function (): void {
    $available = aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::these(ServiceId::called('jellyfin')));

    $named = [];

    foreach (TakingAnUpdate::offeredBy($available)->changing() as $service) {
        $named[] = $service->named();
    }

    expect($available->hasSomethingToOffer())->toBeTrue()
        ->and($named)->toBe(['jellyfin']);
});

it('offers nothing where every change was one the stack refused', function (): void {
    // `changing` holds only what the stack would move. Available with none of
    // it left is a confirmation naming nothing.
    $refusedAll = aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::none());

    expect($refusedAll->hasSomethingToOffer())->toBeFalse()
        ->and(fn(): TakingAnUpdate => TakingAnUpdate::offeredBy($refusedAll))->toThrow(NothingToTake::class);
});

it('offers nothing onto the pins a withdrawn release carries', function (): void {
    $withdrawn = aReadingWhosePinsSay(
        AgainstThePins::UpdatesAvailable,
        Services::these(ServiceId::called('jellyfin')),
        runningWithdrawn: true,
    );

    expect($withdrawn->runningAWithdrawnRelease())->toBeTrue()
        ->and($withdrawn->hasSomethingToOffer())->toBeFalse();
});

it('keeps a withdrawn release in the history rather than dropping it', function (): void {
    $upkeep = Upkeep::reported(
        AgainstThePins::Current,
        Releases::these(aReleaseInTheRecord('4.0.17', withdrawn: true), aReleaseInTheRecord('4.0.16')),
        Services::none(),
        Services::none(),
        HowServicesTookIt::none(),
        HowTheNotesStand::Current,
        TheStackEdits::none(),
    );

    $said = [];

    foreach ($upkeep->history() as $release) {
        $said[] = sprintf('%s:%s', $release->version(), $release->wasWithdrawn() ? 'withdrawn' : 'standing');
    }

    expect($said)->toBe(['4.0.17:withdrawn', '4.0.16:standing'])
        ->and($upkeep->runningAWithdrawnRelease())->toBeFalse();
});

it('keeps everything it read when it is told which release is running', function (): void {
    $edits = TheStackEdits::these(AStackEdit::at('compose.yaml', "- image: mine\n+ image: ours\n"));
    $went = HowServicesTookIt::none();
    $read = Upkeep::reported(
        AgainstThePins::Partial,
        Releases::these(aReleaseInTheRecord('4.0.16')),
        Services::these(ServiceId::called('sonarr')),
        Services::these(ServiceId::called('jellyfin')),
        $went,
        HowTheNotesStand::Stale,
        $edits,
    );
    $running = $read->runningOn(aReleaseInTheRecord('4.1.0'));

    expect($running->againstThePins())->toBe(AgainstThePins::Partial)
        ->and($running->history())->toEqual($read->history())
        ->and($running->changing())->toEqual($read->changing())
        ->and($running->cannotBePutBack())->toEqual($read->cannotBePutBack())
        ->and($running->howItWent())->toBe($went)
        ->and($running->notes())->toBe(HowTheNotesStand::Stale)
        ->and($running->editsKept())->toBe($edits)
        ->and($running->inUse(
            named: static fn(Release $release): TheWordCarriedOut => new TheWordCarriedOut($release->version()),
            unstated: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unstated'),
        )->said)->toBe('4.1.0')
        ->and($read->inUse(
            named: static fn(Release $release): TheWordCarriedOut => new TheWordCarriedOut($release->version()),
            unstated: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unstated'),
        )->said)->toBe('unstated');
});

it('keeps the moves in place and what became of them, whatever else it is told', function (): void {
    $move = AMoveInPlace::of(ServiceId::called('jellyfin'), APluginId::called('plugin-jellyfin'));
    $moves = TheMovesInPlace::these($move);
    $moved = WhatBecameOfTheMovesInPlace::these(WhatBecameOfAMoveInPlace::notTaken($move, 'The plugin would not install.'));
    $reading = aReadingWhosePinsSay(AgainstThePins::UpdatesAvailable, Services::these(ServiceId::called('sonarr')));
    $told = $reading->moving($moves, $moved)->runningOn(aReleaseInTheRecord('4.1.1'))->offering(AnUpdateOnOffer::under(AnOffer::named('3f2a91c0'), WhatAnUpdateStops::nothing()));

    expect($told->movesInPlace())->toBe($moves)
        ->and($told->whatBecameOfTheMoves())->toBe($moved)
        ->and($reading->movesInPlace())->toHaveCount(0)
        ->and($reading->whatBecameOfTheMoves())->toHaveCount(0)
        ->and($reading->offering(AnUpdateOnOffer::under(AnOffer::named('3f2a91c0'), WhatAnUpdateStops::nothing()))->moving($moves, $moved)->offer()->name())->toEqual(AnOffer::named('3f2a91c0'))
        ->and($reading->moving($moves, $moved)->changing())->toEqual($reading->changing())
        ->and($reading->moving($moves, $moved)->hasSomethingToOffer())->toBeTrue();
});
