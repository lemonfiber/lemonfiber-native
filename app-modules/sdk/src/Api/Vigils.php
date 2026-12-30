<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_is_list;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\WatchEnvelope;
use Modules\Kernel\Api\AServiceNotGuarded;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\TheServicesNotGuarded;
use Modules\Kernel\Api\WhatTheGuardSaw;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\ServicesLeftRunningSent;
use Modules\Sdk\Internal\Wire;

/**
 * The `watch` envelope, as what a guard did once it saw the data location go.
 *
 * The forms it was guarding, whether stopping them worked, and why it ended
 * are required, and every form must be named; anything else is refused with
 * {@see WatchIsUnreadable}, never defaulted. Whether stopping worked above all:
 * a guard read as having stopped the services when the stack did not say so
 * is a library shown as protected that was not.
 */
final readonly class Vigils
{
    /**
     * What the guard saw and did, as the stack reported it.
     *
     * @param Envelope<mixed> $envelope the `watch` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): WhatTheGuardSaw
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw WatchIsUnreadable::missing(WireField::Data);
        }

        return WhatTheGuardSaw::of(
            Forms::these(...self::forms(Required::rows($data, WireField::Forms, WatchIsUnreadable::missing(WireField::Forms)))),
            Required::flag($data, WireField::Stopped, WatchIsUnreadable::missing(WireField::Stopped)),
            Required::text($data, WireField::Reason, WatchIsUnreadable::missing(WireField::Reason)),
        )->naming(
            Services::these(...self::services(InTheOrderSent::rows(Required::rows($data, WireField::Services, WatchIsUnreadable::missing(WireField::Services))))),
            ServicesLeftRunningSent::in(
                InTheOrderSent::rows(Required::rows($data, FirstStartWireField::Unstopped, WatchIsUnreadable::missing(FirstStartWireField::Unstopped))),
                static fn(int $position, NamesAWireField $field): WatchIsUnreadable => WatchIsUnreadable::missing($field),
            ),
            TheServicesNotGuarded::these(...self::outside(InTheOrderSent::rows(Required::rows($data, WireAftermath::Outside, WatchIsUnreadable::missing(WireAftermath::Outside))))),
        );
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
        return WatchEnvelope::in($envelope)->data;
    }

    /**
     * Every form the guard was guarding, each required to be named.
     *
     * @param array<mixed> $listed
     * @return list<Form>
     */
    private static function forms(array $listed): array
    {
        if (! array_is_list($listed)) {
            throw WatchIsUnreadable::missing(WireField::Forms);
        }

        $forms = [];

        foreach ($listed as $position => $named) {
            if (! Required::isText($named)) {
                throw WatchIsUnreadable::form($position);
            }

            $forms[] = Form::called($named);
        }

        return $forms;
    }

    /**
     * Each service named by itself, in the stack's order.
     *
     * @param list<mixed> $listed
     *
     * @return list<ServiceId>
     */
    private static function services(array $listed): array
    {
        $services = [];

        foreach ($listed as $named) {
            $services[] = Required::isText($named) ? ServiceId::called($named) : throw WatchIsUnreadable::missing(WireField::Services);
        }

        return $services;
    }

    /**
     * Each service outside the guard's forms, with the command that stops it.
     *
     * @param list<mixed> $listed
     *
     * @return list<AServiceNotGuarded>
     */
    private static function outside(array $listed): array
    {
        $outside = [];

        foreach ($listed as $row) {
            if (! is_array($row)) {
                throw WatchIsUnreadable::missing(WireAftermath::Outside);
            }

            $outside[] = AServiceNotGuarded::stoppedBy(
                ServiceId::called(Required::text($row, WireField::Service, WatchIsUnreadable::missing(WireField::Service))),
                self::command($row),
            );
        }

        return $outside;
    }

    /** @param array<mixed> $row */
    private static function command(array $row): TheCommandLine
    {
        $words = [];

        foreach (Required::rows($row, WireField::Command, WatchIsUnreadable::missing(WireField::Command)) as $word) {
            $words[] = Required::isText($word) ? $word : throw WatchIsUnreadable::missing(WireField::Command);
        }

        return $words === [] ? throw WatchIsUnreadable::missing(WireField::Command) : TheCommandLine::of(...$words);
    }
}
