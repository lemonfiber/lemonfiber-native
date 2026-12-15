<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\RenewedEnvelope;
use Modules\Kernel\Api\Instant;
use Modules\Sdk\Internal\TheLastDayAGrantHolds;
use Modules\Sdk\Internal\Wire;

/**
 * Reads when the renewed grant lapses out of the `renewed` envelope.
 */
final readonly class WhatSayingItIsInUseCameTo
{
    /**
     * The moment the renewed grant lapses: the start of the day after the last one it holds.
     *
     * @param Envelope<mixed> $envelope the `renewed` envelope the action answered with
     */
    public static function in(Envelope $envelope): Instant
    {
        $data = self::payload(Wire::checked($envelope));
        $field = WireMoment::LastsUntil->value;

        if (! is_array($data) || ! array_key_exists($field, $data) || ! is_string($data[$field])) {
            throw RenewalIsUnreadable::missing(WireMoment::LastsUntil);
        }

        return TheLastDayAGrantHolds::lapsesAt($data[$field]) ?? throw RenewalIsUnreadable::missing(WireMoment::LastsUntil);
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return RenewedEnvelope::in($envelope)->data;
    }
}
