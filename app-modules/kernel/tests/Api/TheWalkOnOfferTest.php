<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheWalkOnOffer;
use Modules\Kernel\Api\WhatTheStackWouldWalk;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;

use function sprintf;

use Tests\Support\TheWordCarriedOut;

/** Which arm an offer takes, as a word. Named for this file. */
function whichArmTheOfferTook(TheWalkOnOffer $offer): string
{
    return $offer->either(
        walking: static fn(WhichWalk $walk): TheWordCarriedOut => new TheWordCarriedOut(sprintf('walking %s', $walk->value)),
        stopping: static fn(WhyTheWalkthroughStopped $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('stopping %s', $why->value)),
    )->said;
}

it('hands on the walk a stack would give, or the reason a walk would stop at first', function (): void {
    expect(whichArmTheOfferTook(TheWalkOnOffer::walking(WhichWalk::LibraryOnly)))->toBe('walking library-only')
        ->and(whichArmTheOfferTook(TheWalkOnOffer::stoppingAt(WhyTheWalkthroughStopped::TunnelDown)))->toBe('stopping tunnel-down');
});

it('hands on the offer the stack told, or what stood in the way of asking', function (): void {
    $told = WhatTheStackWouldWalk::told(TheWalkOnOffer::walking(WhichWalk::Pipeline))->either(
        told: static fn(TheWalkOnOffer $offer): TheWordCarriedOut => new TheWordCarriedOut(whichArmTheOfferTook($offer)),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
    $refused = WhatTheStackWouldWalk::refused(Obstacle::of(KindOfObstacle::StackDidNotAnswer))->either(
        told: static fn(TheWalkOnOffer $offer): TheWordCarriedOut => new TheWordCarriedOut(whichArmTheOfferTook($offer)),
        refused: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;

    expect($told)->toBe('walking pipeline')
        ->and($refused)->toBe(KindOfObstacle::StackDidNotAnswer->value);
});
