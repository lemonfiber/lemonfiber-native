<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\GrantEnvelope;
use Modules\Kernel\Api\AGrant;
use Modules\Kernel\Api\GrantIsUnfit;
use Modules\Sdk\Api\Fields\GrantField;
use Modules\Sdk\Internal\Revealed;
use Modules\Sdk\Internal\TheLastDayAGrantHolds;
use Modules\Sdk\Internal\Wire;
use SensitiveParameter;

/**
 * The `grant` envelope, read into the grant a device plays with.
 *
 * **The token is the whole of what is read, and it is required.** This app
 * asks for no rehearsal, so an answer with no token is not one a device can
 * play with, and it is refused rather than kept as a grant of nothing.
 *
 * **The grant lapses as the day it lasts until ends.** The core names the last
 * day it holds; read as the start of the day after, in UTC, a grant is never
 * taken to stand past the day the core named.
 */
final readonly class Grants
{
    /**
     * @param Envelope<mixed> $envelope the `grant` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): AGrant
    {
        $data = self::payload($envelope);

        if (! is_array($data)) {
            throw GrantIsUnreadable::missing(WireField::Data);
        }

        $token = self::text(Revealed::field($data, GrantField::Token), GrantField::Token);
        $lapsesAt = TheLastDayAGrantHolds::lapsesAt(self::text($data, WireMoment::LastsUntil))
            ?? throw GrantIsUnreadable::missing(WireMoment::LastsUntil);

        try {
            return AGrant::of($token, $lapsesAt);
        } catch (GrantIsUnfit $why) {
            throw GrantIsUnreadable::unfit($why);
        }
    }

    /**
     * The payload as it arrived, before anything about its shape is believed.
     *
     * @param Envelope<mixed> $envelope
     */
    private static function payload(Envelope $envelope): mixed
    {
        return GrantEnvelope::in(Wire::checked($envelope))->data;
    }

    /** @param array<array-key, mixed> $data */
    private static function text(#[SensitiveParameter] array $data, GrantField|WireMoment $field): string
    {
        if (! array_key_exists($field->value, $data) || ! is_string($data[$field->value])) {
            throw GrantIsUnreadable::missing($field);
        }

        return $data[$field->value];
    }
}
