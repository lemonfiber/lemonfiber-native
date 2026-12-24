<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\ViewingHistoryEnvelope;
use Modules\Kernel\Api\APlayTheyWatched;
use Modules\Kernel\Api\HowFarTheyGot;
use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\ThePlaysTheyWatched;
use Modules\Kernel\Api\WhatTheyWatched;
use Modules\Sdk\Api\Fields\ViewingHistoryField;
use Modules\Sdk\Internal\HowFarAPlayCame;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `viewing-history` envelope, as what one member watched.
 */
final readonly class WhatTheyWatchedRead
{
    /**
     * Their viewing history as the stack answered it; anything unreadable is refused, and a state, medium or completion this app has no word for is read as such.
     *
     * @param Envelope<mixed> $envelope the `viewing-history` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): WhatTheyWatched
    {
        $data = self::payload($envelope);

        if (! is_array($data)) {
            throw ViewingHistoryIsUnreadable::missing(WireField::Data);
        }

        return WhatTheyWatched::answered(
            TheWord::in(HowTheirHistoryIsKept::tryFrom(Required::text($data, WireField::State, ViewingHistoryIsUnreadable::missing(WireField::State))), HowTheirHistoryIsKept::Something),
            Optional::instant($data, ViewingHistoryField::Begins, ViewingHistoryIsUnreadable::missing(ViewingHistoryField::Begins)),
            self::plays($data),
            Required::flag($data, WireField::Rehearsed, ViewingHistoryIsUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /** @param array<mixed> $data */
    private static function plays(array $data): ThePlaysTheyWatched
    {
        $plays = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Plays, ViewingHistoryIsUnreadable::missing(WireField::Plays))) as $position => $row) {
            $entry = ViewingHistoryIsUnreadable::entry(WireField::Plays, WireField::Title, $position);
            $plays[] = self::play(is_array($row) ? $row : throw $entry, $entry);
        }

        return ThePlaysTheyWatched::these(...$plays);
    }

    /** @param array<mixed> $play */
    private static function play(array $play, ViewingHistoryIsUnreadable $refused): APlayTheyWatched
    {
        $title = Required::text($play, WireField::Title, $refused);
        $medium = TheWord::in(Medium::tryFrom(Required::text($play, WireField::Medium, $refused)), Medium::Something);
        $watched = Instant::atEpochSeconds(Required::number($play, ViewingHistoryField::Watched, $refused));
        $got = self::got(Required::rows($play, ViewingHistoryField::Completion, $refused), $refused);
        $series = Optional::text($play, WireField::Series, $refused);

        if ($medium !== Medium::Episode || $series === '') {
            return APlayTheyWatched::of($title, $medium, $watched, $got);
        }

        $episode = self::episode($play, $refused);

        $season = Optional::number($episode, WireNumber::Season, $refused);
        $number = Optional::number($episode, WireField::Number, $refused);

        return match (true) {
            $number === null => APlayTheyWatched::ofAnEpisode($title, $series, $watched, $got),
            $season === null => APlayTheyWatched::ofAnEpisodeNumberedAlone($title, $series, $number, $watched, $got),
            default => APlayTheyWatched::ofANumberedEpisode($title, $series, $season, $number, $watched, $got),
        };
    }

    /**
     * Where an episode falls in its series, or nothing where the server does not say.
     *
     * @param array<mixed> $play
     *
     * @return array<mixed>
     */
    private static function episode(array $play, ViewingHistoryIsUnreadable $refused): array
    {
        if (! array_key_exists(WireField::Episode->value, $play) || $play[WireField::Episode->value] === null) {
            return [];
        }

        return is_array($play[WireField::Episode->value]) ? $play[WireField::Episode->value] : throw $refused;
    }

    /** @param array<mixed> $completion */
    private static function got(array $completion, ViewingHistoryIsUnreadable $refused): HowFarTheyGot
    {
        return match (TheWord::in(HowFarAPlayCame::tryFrom(Required::text($completion, WireField::State, $refused)), HowFarAPlayCame::Something)) {
            HowFarAPlayCame::Finished => HowFarTheyGot::finished(),
            HowFarAPlayCame::Partly => HowFarTheyGot::partly(Required::number($completion, ViewingHistoryField::Percent, $refused)),
            HowFarAPlayCame::Unknown, HowFarAPlayCame::Something => HowFarTheyGot::unknown(),
        };
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return ViewingHistoryEnvelope::in(Wire::checked($envelope))->data;
    }
}
