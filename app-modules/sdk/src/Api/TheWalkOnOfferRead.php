<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_map;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\WalkthroughOfferEnvelope;
use Modules\Kernel\Api\TheWalkOnOffer;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Modules\Sdk\Api\Fields\WalkthroughOfferField;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Wire;

/**
 * The `walkthrough-offer` envelope, as the walk a stack would give or the reason a walk would stop at first.
 */
final readonly class TheWalkOnOfferRead
{
    /**
     * Exactly one of the two, each a word this app has a case for; anything else is refused.
     *
     * @param Envelope<mixed> $envelope the `walkthrough-offer` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): TheWalkOnOffer
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw WalkOnOfferIsUnreadable::missing(WireField::Data);
        }

        $offered = Optional::text($data, WireField::Offer, WalkOnOfferIsUnreadable::missing(WireField::Offer));
        $not = Optional::text($data, WalkthroughOfferField::Not, WalkOnOfferIsUnreadable::missing(WalkthroughOfferField::Not));

        if (($offered === '') === ($not === '')) {
            throw WalkOnOfferIsUnreadable::notOneOfThem(WireField::Offer, WalkthroughOfferField::Not);
        }

        return $offered === '' ? TheWalkOnOffer::stoppingAt(self::reason($not)) : TheWalkOnOffer::walking(self::walk($offered));
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return WalkthroughOfferEnvelope::in($envelope)->data;
    }

    private static function walk(string $said): WhichWalk
    {
        return WhichWalk::tryFrom($said)
            ?? throw WalkOnOfferIsUnreadable::word(WireField::Offer, $said, ...array_map(static fn(WhichWalk $case): string => $case->value, WhichWalk::cases()));
    }

    private static function reason(string $said): WhyTheWalkthroughStopped
    {
        return WhyTheWalkthroughStopped::tryFrom($said)
            ?? throw WalkOnOfferIsUnreadable::word(WalkthroughOfferField::Not, $said, ...array_map(static fn(WhyTheWalkthroughStopped $case): string => $case->value, WhyTheWalkthroughStopped::cases()));
    }
}
