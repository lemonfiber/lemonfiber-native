<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\SecondsIn;
use Modules\Sdk\Api\WireMoment;

use function preg_match;
use function sprintf;

/**
 * The last day a member's grant to play holds, as the core writes it, read as the moment the grant lapses.
 *
 * Read as the start of the day after, in UTC, so a grant is never taken to
 * stand past the day the core named.
 */
final readonly class TheLastDayAGrantHolds
{
    /** A calendar day as the core writes one. */
    private const string A_DAY = '/\A\d{4}-\d{2}-\d{2}\z/';

    /** A day as the moment it starts, in the form {@see AMomentAsWritten} reads. */
    private const string AT_ITS_START = '%sT00:00:00Z';

    /** The moment the day after this last day starts, or nothing where it is not a day. */
    public static function lapsesAt(string $lastDay): ?Instant
    {
        if (preg_match(self::A_DAY, $lastDay) !== 1) {
            return null;
        }

        $starts = AMomentAsWritten::of(sprintf(self::AT_ITS_START, $lastDay))->read(
            read: static fn(Instant $starts): Instant => $starts,
            unreadable: static fn(): WireMoment => WireMoment::LastsUntil,
        );

        return $starts instanceof Instant ? Instant::atEpochSeconds($starts->epochSeconds() + SecondsIn::ADay->value) : null;
    }
}
