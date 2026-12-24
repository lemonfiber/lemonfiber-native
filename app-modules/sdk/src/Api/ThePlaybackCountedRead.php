<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\PlaybackStatsEnvelope;
use Modules\Kernel\Api\ADayOfPlayback;
use Modules\Kernel\Api\HowFarTheBackfillCame;
use Modules\Kernel\Api\HowTheRecorderIsHeard;
use Modules\Kernel\Api\TheDaysOfPlayback;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Sdk\Api\Fields\PlaybackStatsField;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\ItsProofRead;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `playback-stats` envelope, as counting what is played.
 */
final readonly class ThePlaybackCountedRead
{
    /**
     * Counting what is played as the stack answered it; anything unreadable, an unknown state included, is refused.
     *
     * @param Envelope<mixed> $envelope the `playback-stats` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): ThePlaybackCounted
    {
        $data = self::payload($envelope);

        if (! is_array($data)) {
            throw PlaybackCountingIsUnreadable::missing(WireField::Data);
        }

        return ThePlaybackCounted::reported(
            TheWord::in(WherePlaybackCountingStands::tryFrom(Required::text($data, WireField::State, PlaybackCountingIsUnreadable::missing(WireField::State))), WherePlaybackCountingStands::Something),
            ItsProofRead::on($data, PlaybackCountingIsUnreadable::missing(WireField::Proof)),
            HowTheRecorderIsHeard::of(
                Required::flag($data, WireField::Hosted, PlaybackCountingIsUnreadable::missing(WireField::Hosted)),
                Optional::instant($data, PlaybackStatsField::LastHeard, PlaybackCountingIsUnreadable::missing(PlaybackStatsField::LastHeard)),
                Required::flag($data, PlaybackStatsField::Stale, PlaybackCountingIsUnreadable::missing(PlaybackStatsField::Stale)),
            ),
            self::backfill($data),
            Required::number($data, WireNumber::KeepDays, PlaybackCountingIsUnreadable::missing(WireNumber::KeepDays)),
            self::days($data),
            Required::flag($data, WireField::Rehearsed, PlaybackCountingIsUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /** @param array<mixed> $data */
    private static function backfill(array $data): HowFarTheBackfillCame
    {
        $refused = PlaybackCountingIsUnreadable::missing(PlaybackStatsField::Backfill);
        $backfill = Required::rows($data, PlaybackStatsField::Backfill, $refused);

        return HowFarTheBackfillCame::of(
            Required::flag($backfill, WireField::Asked, $refused),
            Required::flag($backfill, WireField::Done, $refused),
            TheWord::in(WhetherTheServerKeepsPlays::tryFrom(Required::text($backfill, PlaybackStatsField::Reporting, $refused)), WhetherTheServerKeepsPlays::Something),
            Optional::instant($backfill, WireField::Horizon, $refused),
            Optional::instant($backfill, WireField::Reached, $refused),
        );
    }

    /** @param array<mixed> $data */
    private static function days(array $data): TheDaysOfPlayback
    {
        $days = [];

        foreach (InTheOrderSent::rows(Required::rows($data, PlaybackStatsField::Days, PlaybackCountingIsUnreadable::missing(PlaybackStatsField::Days))) as $position => $row) {
            $entry = PlaybackCountingIsUnreadable::entry(PlaybackStatsField::Days, PlaybackStatsField::Day, $position);
            $row = is_array($row) ? $row : throw $entry;
            $days[] = ADayOfPlayback::of(
                Required::text($row, PlaybackStatsField::Day, $entry),
                Required::number($row, WireField::Plays, $entry),
                Required::number($row, WireNumber::Seconds, $entry),
            );
        }

        return TheDaysOfPlayback::these(...$days);
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return PlaybackStatsEnvelope::in(Wire::checked($envelope))->data;
    }
}
