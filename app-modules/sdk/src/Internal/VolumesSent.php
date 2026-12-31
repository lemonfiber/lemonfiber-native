<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;
use function is_string;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\AVolume;
use Modules\Kernel\Api\HowAVolumeWasRead;
use Modules\Kernel\Api\HowFreshAReadingIs;
use Modules\Kernel\Api\HowMuchRoomAVolumeHas;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\TheVolumes;
use Modules\Kernel\Api\WhatAVolumeHolds;
use Modules\Kernel\Api\WhereTheRoomStands;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\RoomWireField;
use Modules\Sdk\Api\SpaceIsUnreadable;
use Modules\Sdk\Api\WhereTheRoomIs;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

use function sprintf;

/** Each disk the stack measured, read the same way from every envelope that lists them. */
final readonly class VolumesSent
{
    /**
     * Each, in the stack's order; a refusal names the list and the entry it is about.
     *
     * @param array<mixed> $rows
     */
    public static function among(array $rows, NamesAWireField $list): TheVolumes
    {
        $found = [];

        foreach (InTheOrderSent::rows($rows) as $position => $row) {
            if (! is_array($row)) {
                throw SpaceIsUnreadable::row($list->value, $position);
            }

            $found[] = self::volume($row, sprintf(WhereTheRoomIs::AN_ENTRY, $list->value, $position));
        }

        return TheVolumes::of(...$found);
    }

    /** @param array<mixed> $row */
    private static function volume(array $row, string $where): AVolume
    {
        return AVolume::measured(
            TheWord::in(WhatAVolumeHolds::tryFrom(self::text($row, $where, RoomWireField::Role)), WhatAVolumeHolds::Something),
            self::point($row, $where),
            HowMuchRoomAVolumeHas::counted(
                self::amount($row, $where, RoomWireField::Free),
                self::amount($row, $where, WireField::Limit),
                self::count($row, $where, RoomWireField::Committed),
                self::amount($row, $where, RoomWireField::Projected),
            ),
            TheWord::in(WhereTheRoomStands::tryFrom(self::text($row, $where, WireField::Level)), WhereTheRoomStands::Something),
            self::reading($row, $where),
        );
    }

    /**
     * Where a disk is mounted, which is blank where the stack could not attribute it to one.
     *
     * @param array<mixed> $row
     */
    private static function point(array $row, string $where): string
    {
        if (! array_key_exists(RoomWireField::Point->value, $row) || ! is_string($row[RoomWireField::Point->value])) {
            throw self::missing($where, RoomWireField::Point);
        }

        return $row[RoomWireField::Point->value];
    }

    /**
     * A figure a reading may leave out.
     *
     * @param array<mixed> $row
     */
    private static function amount(array $row, string $where, NamesAWireField $field): AnAmountOfRoom
    {
        if (! array_key_exists($field->value, $row) || $row[$field->value] === null) {
            return AnAmountOfRoom::unread();
        }

        return AnAmountOfRoom::of(self::count($row, $where, $field), $field->value);
    }

    /**
     * How far a disk's figures can be relied on.
     *
     * @param array<mixed> $row
     */
    private static function reading(array $row, string $where): HowFreshAReadingIs
    {
        $reading = Required::rows($row, RoomWireField::Reading, self::missing($where, RoomWireField::Reading));
        $path = sprintf('%s.%s', $where, RoomWireField::Reading->value);

        return match (TheWord::in(HowAVolumeWasRead::tryFrom(self::text($reading, $path, RoomWireField::As)), HowAVolumeWasRead::Something)) {
            HowAVolumeWasRead::Live => HowFreshAReadingIs::live(),
            HowAVolumeWasRead::AsOf => HowFreshAReadingIs::asOf(Instant::atEpochSeconds(self::count($reading, $path, WireMoment::At))),
            HowAVolumeWasRead::Something => HowFreshAReadingIs::unsaid(),
        };
    }

    /** @param array<mixed> $row */
    private static function text(array $row, string $where, NamesAWireField $field): string
    {
        return Required::text($row, $field, self::missing($where, $field));
    }

    /** @param array<mixed> $row */
    private static function count(array $row, string $where, NamesAWireField $field): int
    {
        return Required::count($row, $field, self::missing($where, $field));
    }

    private static function missing(string $where, NamesAWireField $field): SpaceIsUnreadable
    {
        return SpaceIsUnreadable::missing(sprintf('%s.%s', $where, $field->value));
    }
}
