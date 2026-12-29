<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_is_list;
use function array_key_exists;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\AVersionStep;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCopyInstalled;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\TheVersionSteps;
use Modules\Kernel\Api\WhatAnUpdateStops;
use Modules\Kernel\Api\WhatBecameOfAMoveInPlace;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Sdk\Api\Fields\UpdateField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginWireField;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireList;
use Modules\Sdk\Api\WireMoment;

/**
 * Moves in place and plugin updates, read into the kernel's shape.
 *
 * On offer on a start and on an update, and as an act tried them, each
 * refused with the refusal the caller hands it.
 */
final readonly class MovesInPlaceSent
{
    /**
     * The moves and the plugin updates on offer, in the stack's order.
     *
     * @param array<array-key, mixed> $data
     */
    public static function offered(array $data, InvalidArgumentException $refused): TheMovesInPlace
    {
        if (! self::carries($data, WireField::Moves)) {
            return TheMovesInPlace::none();
        }

        $listed = $data[WireField::Moves->value];

        if (! is_array($listed) || ! array_is_list($listed)) {
            throw $refused;
        }

        $moves = [];

        foreach ($listed as $row) {
            if (! is_array($row)) {
                throw $refused;
            }

            $moves[] = self::onOffer($row, $refused);
        }

        return TheMovesInPlace::these(...$moves);
    }

    /**
     * What became of each move and each plugin update an update tried, in the stack's order.
     *
     * @param array<array-key, mixed> $data
     */
    public static function tried(array $data, InvalidArgumentException $refused): WhatBecameOfTheMovesInPlace
    {
        return self::under($data, WireField::Moved, $refused);
    }

    /**
     * What became of each of lemonfiber's own guards an act moved or updated, or on a rehearsal would, in the stack's order.
     *
     * @param array<array-key, mixed> $data
     */
    public static function guards(array $data, InvalidArgumentException $refused): WhatBecameOfTheMovesInPlace
    {
        return self::under($data, PluginWireField::Guards, $refused);
    }

    /**
     * What an update stops, whether it backs the stack up, and which service answers at the household's names.
     *
     * @param array<array-key, mixed> $data
     */
    public static function stopped(array $data, InvalidArgumentException $refused): WhatAnUpdateStops
    {
        $answering = Optional::text($data, UpdateField::Proxy, $refused);
        $stops = WhatAnUpdateStops::these(
            self::stops($data, WireList::Interrupts, $refused),
            $answering === '' ? Services::none() : Services::these(ServiceId::called($answering)),
        );

        return Required::flag($data, UpdateField::BacksUp, $refused) ? $stops->forABackup() : $stops;
    }

    /**
     * Each move listed under `$field`, as a list of what became of it.
     *
     * @param array<array-key, mixed> $data
     */
    private static function under(array $data, NamesAWireField $field, InvalidArgumentException $refused): WhatBecameOfTheMovesInPlace
    {
        if (! self::carries($data, $field)) {
            return WhatBecameOfTheMovesInPlace::none();
        }

        $listed = $data[$field->value];

        if (! is_array($listed) || ! array_is_list($listed)) {
            throw $refused;
        }

        $tried = [];

        foreach ($listed as $row) {
            if (! is_array($row)) {
                throw $refused;
            }

            $tried[] = Required::flag($row, WireMoment::Taken, $refused)
                ? WhatBecameOfAMoveInPlace::taken(self::move($row, $refused))
                : WhatBecameOfAMoveInPlace::notTaken(self::move($row, $refused), Optional::text($row, WireField::Why, $refused));
        }

        return WhatBecameOfTheMovesInPlace::these(...$tried);
    }

    /**
     * Whether the list under `$field` was sent, which it is not where it is empty.
     *
     * @param array<array-key, mixed> $data
     */
    private static function carries(array $data, NamesAWireField $field): bool
    {
        return array_key_exists($field->value, $data) && $data[$field->value] !== null;
    }

    /**
     * One on offer: the move or the update, what its install asks apart from the offer, and what an update knows of the copy it replaces.
     *
     * @param array<array-key, mixed> $row
     */
    private static function onOffer(array $row, InvalidArgumentException $refused): AMoveInPlace
    {
        $move = self::move($row, $refused);

        return $move->asking(ShapesTakenSent::apart($row, $refused))->updating(TheCopyInstalled::known(
            $move->installed()->version(),
            Optional::text($row, PluginWireField::ShippedIn, $refused),
            Optional::text($row, WireField::Withdrawn, $refused),
        )->moving(self::steps($row, $refused)))->stopping(self::stops($row, WireList::Interrupts, $refused));
    }

    /**
     * The services listed under `$field`, or none where it was not sent.
     *
     * @param array<array-key, mixed> $data
     */
    private static function stops(array $data, NamesAWireField $field, InvalidArgumentException $refused): Services
    {
        $services = [];

        foreach (Optional::rows($data, $field, $refused) as $service) {
            $services[] = Required::isText($service) ? ServiceId::called($service) : throw $refused;
        }

        return Services::these(...$services);
    }

    /**
     * Each service of the plugin the update moves to another version.
     *
     * @param array<array-key, mixed> $row
     */
    private static function steps(array $row, InvalidArgumentException $refused): TheVersionSteps
    {
        $steps = [];

        foreach (Optional::rows($row, WireField::Changes, $refused) as $change) {
            if (! is_array($change)) {
                throw $refused;
            }

            $steps[] = self::step($change, $refused);
        }

        return TheVersionSteps::these(...$steps);
    }

    /**
     * One service the update moves to another version, or that the stack will not move and why.
     *
     * @param array<array-key, mixed> $change
     */
    private static function step(array $change, InvalidArgumentException $refused): AVersionStep
    {
        $service = ServiceId::called(Required::text($change, WireField::Service, $refused));
        $from = Required::text($change, PluginWireField::Current, $refused);
        $to = Required::text($change, WireField::Target, $refused);
        $step = Required::flag($change, WireField::Refused, $refused)
            ? AVersionStep::refused($service, $from, $to, Required::text($change, WireField::Because, $refused))
            : AVersionStep::of($service, $from, $to);

        return Required::flag($change, PluginWireField::Irreversible, $refused) ? $step->permanently() : $step;
    }

    /**
     * One move or one update: the service, the plugin, and the version the update replaces, or none where the plugin moves in place.
     *
     * @param array<array-key, mixed> $row
     */
    private static function move(array $row, InvalidArgumentException $refused): AMoveInPlace
    {
        return AMoveInPlace::of(
            ServiceId::called(Required::text($row, WireField::Service, $refused)),
            APluginId::called(Required::text($row, WireField::Plugin, $refused)),
        )->updating(TheCopyInstalled::at(Optional::text($row, WireField::From, $refused)));
    }
}
