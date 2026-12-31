<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\ARun;
use Modules\Kernel\Api\ARunAgreedTo;
use Modules\Kernel\Api\ARunPutBack;
use Modules\Kernel\Api\ARunToPutBack;
use Modules\Kernel\Api\ATitleDeleted;
use Modules\Kernel\Api\Change;
use Modules\Kernel\Api\ChangesAndWhy;
use Modules\Kernel\Api\HowFarItGoesBack;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\TheFilesHeld;
use Modules\Kernel\Api\ThereIsNothingToAgreeTo;
use Modules\Kernel\Api\TheTitlesDeleted;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\WhatWentBack;
use Modules\Kernel\Api\WhenItWasMade;
use Modules\Kernel\Api\WhetherItWasRehearsed;

/** An ask, as the record shows it, deleting files where a case says. */
function theAskOnTheRecord(HowFarItGoesBack $reversal = HowFarItGoesBack::Whole): Change
{
    return Change::made('Asked for Blue Train', 'ask', 'lidarr', WhenItWasMade::at(Instant::atEpochSeconds(1_790_142_800)), $reversal, 1);
}

/** What the stack said putting it back would delete, under this name. */
function whatTheAskWouldDelete(AnOffer $offer, WhetherItWasRehearsed $was = WhetherItWasRehearsed::Rehearsed): ARunPutBack
{
    return ARunPutBack::reported($was, WhatWentBack::these(), ChangesAndWhy::these(), ChangesAndWhy::these())
        ->deleting(TheTitlesDeleted::of(ATitleDeleted::held('Blue Train', UnitOfTitle::Album, 'lidarr', TheFilesHeld::counted(5, AnAmountOfRoom::unread()))), $offer);
}

it('agrees to a run that deletes files only against what the stack said would go, under its name', function (): void {
    $run = ARun::stamped('1790142800');
    $deletes = ARunToPutBack::of($run, theAskOnTheRecord()->deletingFiles());
    $offer = AnOffer::named('the-offer');

    expect($deletes->deletesFiles())->toBeTrue()
        ->and(static fn(): ARunAgreedTo => ARunAgreedTo::by($deletes))->toThrow(ThereIsNothingToAgreeTo::class)
        ->and(ARunAgreedTo::having($deletes, whatTheAskWouldDelete($offer))->offer())->toBe($offer)
        ->and(static fn(): ARunAgreedTo => ARunAgreedTo::having($deletes, whatTheAskWouldDelete(AnOffer::none())))->toThrow(ThereIsNothingToAgreeTo::class)
        ->and(static fn(): ARunAgreedTo => ARunAgreedTo::having($deletes, whatTheAskWouldDelete($offer, WhetherItWasRehearsed::CarriedOut)))->toThrow(ThereIsNothingToAgreeTo::class)
        ->and(static fn(): ARunAgreedTo => ARunAgreedTo::having(ARunToPutBack::of($run, theAskOnTheRecord(HowFarItGoesBack::None)->deletingFiles()), whatTheAskWouldDelete($offer)))->toThrow(ThereIsNothingToAgreeTo::class);
});

it('takes a yes without a name where the stack said nothing would be deleted after all', function (): void {
    $deletes = ARunToPutBack::of(ARun::stamped('1790142800'), theAskOnTheRecord()->deletingFiles());
    $nothing = ARunPutBack::reported(WhetherItWasRehearsed::Rehearsed, WhatWentBack::these(), ChangesAndWhy::these(), ChangesAndWhy::these());

    expect(ARunAgreedTo::having($deletes, $nothing)->offer()->wasNamed())->toBeFalse();
});

it('agrees to a run that deletes nothing by the record alone, naming no offer', function (): void {
    $run = ARunToPutBack::of(ARun::stamped('1790142800'), theAskOnTheRecord());

    expect($run->deletesFiles())->toBeFalse()
        ->and(ARunAgreedTo::by($run)->offer()->wasNamed())->toBeFalse();
});
