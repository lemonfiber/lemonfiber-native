<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\SeedEnvelope;
use Modules\Kernel\Api\HowDriftWasJudged;
use Modules\Kernel\Api\TheWiring;
use Modules\Sdk\Api\Fields\SeedField;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\ServicesLeftRunningSent;
use Modules\Sdk\Internal\TheConnectionsSent;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * Reads the `seed` envelope into what one wiring run came to.
 *
 * Written the way {@see WhatIsAlreadyHere} is: a static fold with no state,
 * refusing anything the kernel would refuse, with {@see SeedIsUnreadable}.
 * Every connection keeps the stack's order, and is read by
 * {@see TheConnectionsSent}; every service a stop of a part the run could not
 * claim back left running is read beside them.
 */
final readonly class WhatTheWiringCameTo
{
    /**
     * What the run came to.
     *
     * @param Envelope<mixed> $envelope the `seed` envelope, as the finished work answered with it
     */
    public static function in(Envelope $envelope): TheWiring
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw SeedIsUnreadable::missing(WireField::Data);
        }

        $said = Required::text($data, SeedField::Assessment, SeedIsUnreadable::missing(SeedField::Assessment));
        $judged = TheWord::in(HowDriftWasJudged::tryFrom($said), HowDriftWasJudged::Something);
        $rehearsed = Required::flag($data, WireField::Rehearsed, SeedIsUnreadable::missing(WireField::Rehearsed));
        $connections = TheConnectionsSent::in(
            InTheOrderSent::rows(Required::rows($data, SeedField::Wirings, SeedIsUnreadable::missing(SeedField::Wirings))),
            static fn(int $position, NamesAWireField $field): SeedIsUnreadable => SeedIsUnreadable::entry(SeedField::Wirings, $position, $field),
        );
        $unstopped = ServicesLeftRunningSent::in(
            Optional::rows($data, FirstStartWireField::Unstopped, SeedIsUnreadable::missing(FirstStartWireField::Unstopped)),
            static fn(int $position, NamesAWireField $field): SeedIsUnreadable => SeedIsUnreadable::entry(FirstStartWireField::Unstopped, $position, $field),
        );

        return ($rehearsed
            ? TheWiring::rehearsed($judged, ...$connections)
            : TheWiring::written($judged, ...$connections))->leaving($unstopped);
    }

    /**
     * The payload, as it actually arrived.
     *
     * `mixed` deliberately, for {@see Records::payload()}'s reason.
     *
     * @param Envelope<mixed> $envelope
     */
    private static function payload(Envelope $envelope): mixed
    {
        return SeedEnvelope::in($envelope)->data;
    }
}
