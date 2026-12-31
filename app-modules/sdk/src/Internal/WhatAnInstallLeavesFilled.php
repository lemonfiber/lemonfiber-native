<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;

use Modules\Kernel\Api\ACapabilityLeftContested;
use Modules\Kernel\Api\ACapabilityStillFilled;
use Modules\Kernel\Api\Capability;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\TheCapabilitiesStillFilled;
use Modules\Kernel\Api\WhetherAFillerRuns;
use Modules\Sdk\Api\Fields\PluginsField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\PluginWireField;
use Modules\Sdk\Api\WireField;

/** Which service fills a capability once a plugin is installed, as the install's account carries it. */
final readonly class WhatAnInstallLeavesFilled
{
    /**
     * Every capability another service goes on filling, in the stack's order.
     *
     * @param array<mixed> $install
     */
    public static function in(array $install): TheCapabilitiesStillFilled
    {
        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($install, PluginsField::StandingBy, PluginsAreUnreadable::missing(PluginsField::StandingBy))) as $position => $row) {
            if (! is_array($row)) {
                throw PluginsAreUnreadable::entry(PluginsField::StandingBy, WireField::Capability, $position);
            }

            $found[] = ACapabilityStillFilled::by(
                Capability::called(Required::text($row, WireField::Capability, PluginsAreUnreadable::entry(PluginsField::StandingBy, WireField::Capability, $position))),
                self::called($row, PluginsField::Filler, $position),
                self::called($row, PluginsField::Candidate, $position),
                self::runs($row, $position),
            );
        }

        return TheCapabilitiesStillFilled::these(...$found);
    }

    /**
     * What one contest is over, with what fills it until somebody chooses and how that service fares.
     *
     * @param array<mixed> $row
     */
    public static function contest(array $row, PluginLines $claimants, int $position): ACapabilityLeftContested
    {
        $refused = static fn(NamesAWireField $field): PluginsAreUnreadable => PluginsAreUnreadable::entry(PluginsField::Contests, $field, $position);
        $capability = Required::text($row, WireField::Capability, $refused(WireField::Capability));
        $by = Required::text($row, WireField::By, $refused(WireField::By));
        $goesOn = Required::flag($row, PluginsField::GoesOn, $refused(PluginsField::GoesOn));

        if (! array_key_exists(WireField::Now->value, $row) || $row[WireField::Now->value] === null) {
            return ACapabilityLeftContested::over($capability, $by, $claimants);
        }

        return ACapabilityLeftContested::filledUntilThen($capability, $by, $claimants, self::name($row[WireField::Now->value], $refused(WireField::Now)), $goesOn);
    }

    /** @param array<mixed> $row */
    private static function called(array $row, PluginsField $side, int $position): string
    {
        $refused = PluginsAreUnreadable::entry(PluginsField::StandingBy, $side, $position);

        return array_key_exists($side->value, $row) ? self::name($row[$side->value], $refused) : throw $refused;
    }

    /** What people call one service, refused where it is not said. */
    private static function name(mixed $service, PluginsAreUnreadable $refused): string
    {
        return is_array($service) ? Required::text($service, PluginWireField::Called, $refused) : throw $refused;
    }

    /** @param array<mixed> $row */
    private static function runs(array $row, int $position): WhetherAFillerRuns
    {
        if (! array_key_exists(WireField::Running->value, $row) || $row[WireField::Running->value] === null) {
            return WhetherAFillerRuns::NotSaid;
        }

        return Required::flag($row, WireField::Running, PluginsAreUnreadable::entry(PluginsField::StandingBy, WireField::Running, $position))
            ? WhetherAFillerRuns::Runs
            : WhetherAFillerRuns::DoesNotRun;
    }
}
