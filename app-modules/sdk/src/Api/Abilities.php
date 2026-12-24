<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\CapabilitiesEnvelope;
use Modules\Kernel\Api\Ability;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\Availability;
use Modules\Kernel\Api\Capabilities;
use Modules\Kernel\Api\Declared;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;
use Modules\Sdk\Api\Fields\CapabilitiesField;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `capabilities` envelope, as what one stack declares it can do.
 *
 * Written the way {@see Repertoires} is: a static fold with no state, reading
 * through the field names and refusing rather than salvaging.
 *
 * **A path this app has never heard of is read like any other.** The stack may
 * be newer than this app and declare requests nothing here asks for; those
 * lines are carried and never asked about, rather than the answer being
 * refused for holding them. What is refused is a state that is none of the
 * three the contract names, because a button drawn from a word nobody can
 * read is a guess about whether it works.
 */
final readonly class Abilities
{
    /**
     * What this stack declares, line by line.
     *
     * @param Envelope<mixed> $envelope the `capabilities` envelope, as the client returned it
     */
    public static function in(Envelope $envelope, StackId $stack): Capabilities
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw CapabilitiesAreUnreadable::missing(CapabilitiesField::Capabilities);
        }
        $declared = [];

        foreach (self::listed($data) as $path => $said) {
            $declared[] = Declared::of(Ability::of((string) $path), self::availability($said, (string) $path));
        }

        return Capabilities::of($stack, ...$declared)->stalling(self::stalled($data));
    }

    /**
     * Each of the member's own acts the stack says is not working right now; none where it names none.
     *
     * @param array<mixed> $data
     */
    private static function stalled(array $data): TheActsNotWorking
    {
        if (! array_key_exists(CapabilitiesField::Stalled->value, $data) || $data[CapabilitiesField::Stalled->value] === null) {
            return TheActsNotWorking::none();
        }

        $listed = $data[CapabilitiesField::Stalled->value];

        if (! is_array($listed)) {
            throw CapabilitiesAreUnreadable::missing(CapabilitiesField::Stalled);
        }

        $acts = [];

        foreach ($listed as $row) {
            $acts[] = self::notWorking($row);
        }

        return TheActsNotWorking::these(...$acts);
    }

    /** One act that is not working, with the sentence and remedy the stack wrote for the household. */
    private static function notWorking(mixed $row): AnActNotWorking
    {
        $unreadable = CapabilitiesAreUnreadable::missing(CapabilitiesField::Stalled);

        if (! is_array($row)) {
            throw $unreadable;
        }

        $act = TheWord::in(AMembersAct::tryFrom(Required::text($row, ActWireField::Act, $unreadable)), AMembersAct::Something);
        if (! array_key_exists(CapabilitiesField::Obstacle->value, $row) || ! is_array($row[CapabilitiesField::Obstacle->value])) {
            throw CapabilitiesAreUnreadable::missing(CapabilitiesField::Obstacle);
        }

        $obstacle = $row[CapabilitiesField::Obstacle->value];

        return AnActNotWorking::said($act, WhatTheHouseholdWasTold::said(
            Required::text($obstacle, WireField::Said, CapabilitiesAreUnreadable::missing(WireField::Said)),
            Required::text($obstacle, WireField::Remedy, CapabilitiesAreUnreadable::missing(WireField::Remedy)),
        ));
    }

    /**
     * The payload, as it actually arrived.
     *
     * `mixed` deliberately, for {@see Rosters::payload()}'s reason: the
     * generated envelope asserts its shape without checking it.
     *
     * @param Envelope<mixed> $envelope
     */
    private static function payload(Envelope $envelope): mixed
    {
        return CapabilitiesEnvelope::in($envelope)->data;
    }

    /**
     * Each path and what was said of it, as it arrived.
     *
     * @param  array<mixed> $data
     * @return array<mixed>
     */
    private static function listed(array $data): array
    {
        if (! array_key_exists(CapabilitiesField::Capabilities->value, $data)) {
            throw CapabilitiesAreUnreadable::missing(CapabilitiesField::Capabilities);
        }

        $listed = $data[CapabilitiesField::Capabilities->value];

        if (! is_array($listed)) {
            throw CapabilitiesAreUnreadable::missing(CapabilitiesField::Capabilities);
        }

        return $listed;
    }

    /** What the stack said of one path, as one of the contract's three words or a word this app has no word for; anything but text is refused. */
    private static function availability(mixed $said, string $path): Availability
    {
        return is_string($said) ? TheWord::in(Availability::tryFrom($said), Availability::Something) : throw CapabilitiesAreUnreadable::state($path);
    }
}
