<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\ASettingAgreed;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\ProposedChange;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\TheHoldersReached;
use Modules\Kernel\Api\ThereIsNothingToAgreeTo;
use Modules\Kernel\Api\WhatAChangeComesTo;
use Modules\Kernel\Api\WhatItHoldsNow;
use Modules\Kernel\Api\WhatToSet;
use Modules\Kernel\Api\WhereTheChangeStands;

/** A review of one setting, standing here at this cost under this name. */
function aReviewStanding(Stance $stance, Cost $cost, AnOffer $offer): WhereTheChangeStands
{
    return WhereTheChangeStands::at(ProposedChange::of('LIBRARY_PATH', '/data/films', WhatItHoldsNow::nothingYet(), $cost), $stance, WhatAChangeComesTo::nothing())->offering($offer);
}

it('holds the value that was reviewed and the name of that review', function (): void {
    $asked = WhatToSet::to('LIBRARY_PATH', '/data/films');
    $offer = AnOffer::named('what-was-read');
    $review = aReviewStanding(Stance::Pending, Cost::Cheap, $offer);
    $agreed = ASettingAgreed::having($asked, $review->handedOnTo(TheHoldersReached::of()));

    expect($review->takesAYes())->toBeTrue()
        ->and($agreed->asked())->toBe($asked)
        ->and($agreed->offer())->toBe($offer);
});

it('refuses a review that takes no yes', function (Stance $stance, Cost $cost, string $offer): void {
    $review = aReviewStanding($stance, $cost, AnOffer::named($offer));

    expect($review->takesAYes())->toBeFalse()
        ->and(static fn(): ASettingAgreed => ASettingAgreed::having(WhatToSet::to('LIBRARY_PATH', '/data/films'), $review))->toThrow(ThereIsNothingToAgreeTo::class);
})->with([
    'already written' => [Stance::Applied, Cost::Cheap, 'what-was-read'],
    'already holding it' => [Stance::Unchanged, Cost::Cheap, 'what-was-read'],
    'standing in a word of tomorrow' => [Stance::Something, Cost::Cheap, 'what-was-read'],
    'with no name' => [Stance::Pending, Cost::Cheap, ' '],
    'at a cost of tomorrow' => [Stance::Pending, Cost::Something, 'what-was-read'],
]);
