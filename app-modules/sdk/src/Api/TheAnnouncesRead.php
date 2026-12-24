<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\AnnounceEnvelope;
use Modules\Kernel\Api\AFilterPassedOver;
use Modules\Kernel\Api\AGrabCap;
use Modules\Kernel\Api\AGrabTally;
use Modules\Kernel\Api\AHeldMatch;
use Modules\Kernel\Api\AnAnnounceChannel;
use Modules\Kernel\Api\AnAnnounceFilter;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\TheAnnounceChannels;
use Modules\Kernel\Api\TheAnnounceFilters;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\TheHeldMatches;
use Modules\Kernel\Api\TheNamedCredentials;
use Modules\Kernel\Api\WhatTheReloadCameTo;
use Modules\Kernel\Api\WhatTheReplayCameTo;
use Modules\Kernel\Api\WhatWasNotGrabbed;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Sdk\Api\Fields\AnnounceField;
use Modules\Sdk\Internal\ACredentialRead;
use Modules\Sdk\Internal\HowAReloadWent;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\ItsProofRead;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\WhyAMatchIsHeld;
use Modules\Sdk\Internal\Wire;

/**
 * The `announce` envelope, as announce-driven grabbing and what a reload or a replay came to.
 */
final readonly class TheAnnouncesRead
{
    /**
     * Announce-driven grabbing as the stack answered it; a word this app has no word for is read as something, and anything else unreadable is refused.
     *
     * @param Envelope<mixed> $envelope the `announce` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): TheAnnounces
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw AnnouncesAreUnreadable::missing(WireField::Data);
        }

        return TheAnnounces::reported(
            TheWord::in(WhereTheAnnouncesStand::tryFrom(Required::text($data, WireField::State, AnnouncesAreUnreadable::missing(WireField::State))), WhereTheAnnouncesStand::Something),
            Required::text($data, WireField::Watcher, AnnouncesAreUnreadable::missing(WireField::Watcher)),
            ItsProofRead::on($data, AnnouncesAreUnreadable::missing(WireField::Proof)),
            TheAnnounceChannels::these(...self::channels($data)),
            TheAnnounceFilters::these(...self::filters($data)),
            WhatWasNotGrabbed::of(
                TheHeldMatches::these(...self::held($data)),
                Required::count($data, AnnounceField::Unparsed, AnnouncesAreUnreadable::missing(AnnounceField::Unparsed)),
            ),
            TheNamedCredentials::these(...ACredentialRead::each(
                $data,
                AnnounceField::Destinations,
                AnnouncesAreUnreadable::missing(AnnounceField::Destinations),
                static fn(int $position): AnnouncesAreUnreadable => AnnouncesAreUnreadable::entry(AnnounceField::Destinations, WireField::Credential, $position),
            )),
        )->answering(
            self::reloaded($data),
            self::replayed($data),
            Required::flag($data, WireField::Rehearsed, AnnouncesAreUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<AnAnnounceChannel>
     */
    private static function channels(array $data): array
    {
        $channels = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Channels, AnnouncesAreUnreadable::missing(WireField::Channels))) as $position => $row) {
            $refused = AnnouncesAreUnreadable::entry(WireField::Channels, WireField::State, $position);
            $row = is_array($row) ? $row : throw $refused;
            $channels[] = AnAnnounceChannel::of(
                Required::text($row, WireField::Network, $refused),
                Required::text($row, WireField::Name, $refused),
                Required::text($row, WireField::Tracker, $refused),
                TheWord::in(HowAChannelStands::tryFrom(Required::text($row, WireField::State, $refused)), HowAChannelStands::Something),
                Optional::instant($row, AnnounceField::LastLine, $refused),
            );
        }

        return $channels;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<AnAnnounceFilter>
     */
    private static function filters(array $data): array
    {
        $filters = [];

        foreach (InTheOrderSent::rows(Required::rows($data, AnnounceField::Filters, AnnouncesAreUnreadable::missing(AnnounceField::Filters))) as $position => $row) {
            $refused = AnnouncesAreUnreadable::entry(AnnounceField::Filters, WireField::Name, $position);
            $row = is_array($row) ? $row : throw $refused;
            $filters[] = AnAnnounceFilter::of(
                Required::text($row, WireField::Name, $refused),
                Required::flag($row, AnnounceField::Enabled, $refused),
                Required::text($row, WireField::Destination, $refused),
                AGrabTally::of(
                    Required::count($row, AnnounceField::Grabs, $refused),
                    self::cap($row, $refused),
                    Required::flag($row, AnnounceField::Capped, $refused),
                ),
                Required::flag($row, AnnounceField::Silent, $refused),
                Optional::instant($row, AnnounceField::LastMatched, $refused),
            );
        }

        return $filters;
    }

    /** @param array<mixed> $filter */
    private static function cap(array $filter, AnnouncesAreUnreadable $refused): AGrabCap
    {
        if (! array_key_exists(WireField::Cap->value, $filter) || $filter[WireField::Cap->value] === null) {
            return AGrabCap::none();
        }

        $cap = Required::rows($filter, WireField::Cap, $refused);

        return AGrabCap::of(Required::count($cap, AnnounceField::Grabs, $refused), Required::count($cap, WireField::Window, $refused));
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<AHeldMatch>
     */
    private static function held(array $data): array
    {
        $held = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Held, AnnouncesAreUnreadable::missing(WireField::Held))) as $position => $row) {
            $refused = AnnouncesAreUnreadable::entry(WireField::Held, WireField::Because, $position);
            $row = is_array($row) ? $row : throw $refused;
            $filter = Required::text($row, AnnounceField::Filter, $refused);
            $release = Required::text($row, WireField::Release, $refused);
            $because = Required::rows($row, WireField::Because, $refused);
            $held[] = match (TheWord::in(WhyAMatchIsHeld::tryFrom(Required::text($because, WireField::State, $refused)), WhyAMatchIsHeld::Something)) {
                WhyAMatchIsHeld::Capped => AHeldMatch::capped($filter, $release),
                WhyAMatchIsHeld::Unanswered => AHeldMatch::unanswered(
                    $filter,
                    $release,
                    Required::text($because, WireField::Destination, $refused),
                    Required::text($because, WireField::Why, $refused),
                ),
                WhyAMatchIsHeld::Something => AHeldMatch::forSomethingElse($filter, $release),
            };
        }

        return $held;
    }

    /** @param array<mixed> $data */
    private static function reloaded(array $data): WhatTheReloadCameTo
    {
        if (! array_key_exists(AnnounceField::Reloaded->value, $data) || $data[AnnounceField::Reloaded->value] === null) {
            return WhatTheReloadCameTo::notAsked();
        }

        $refused = AnnouncesAreUnreadable::missing(AnnounceField::Reloaded);
        $reloaded = Required::rows($data, AnnounceField::Reloaded, $refused);

        return match (TheWord::in(HowAReloadWent::tryFrom(Required::text($reloaded, WireField::State, $refused)), HowAReloadWent::Something)) {
            HowAReloadWent::Loaded => WhatTheReloadCameTo::loaded(Required::count($reloaded, AnnounceField::Filters, $refused)),
            HowAReloadWent::Unanswered => WhatTheReloadCameTo::unanswered(Required::text($reloaded, WireField::Why, $refused)),
            HowAReloadWent::Something => WhatTheReloadCameTo::something(),
        };
    }

    /** @param array<mixed> $data */
    private static function replayed(array $data): WhatTheReplayCameTo
    {
        if (! array_key_exists(AnnounceField::Replayed->value, $data) || $data[AnnounceField::Replayed->value] === null) {
            return WhatTheReplayCameTo::notAsked();
        }

        $refused = AnnouncesAreUnreadable::missing(AnnounceField::Replayed);
        $replayed = Required::rows($data, AnnounceField::Replayed, $refused);

        return match (TheWord::in(HowAReplayWent::tryFrom(Required::text($replayed, WireField::State, $refused)), HowAReplayWent::Something)) {
            HowAReplayWent::Caught => WhatTheReplayCameTo::caught(Required::text($replayed, AnnounceField::Filter, $refused)),
            HowAReplayWent::Uncaught => WhatTheReplayCameTo::uncaught(...self::passedOver(Required::rows($replayed, AnnounceField::Filters, $refused), $refused)),
            HowAReplayWent::Unparsed => WhatTheReplayCameTo::unparsed(),
            HowAReplayWent::Unsupported => WhatTheReplayCameTo::unsupported(Required::text($replayed, WireField::Why, $refused)),
            HowAReplayWent::Unanswered => WhatTheReplayCameTo::unanswered(Required::text($replayed, WireField::Why, $refused)),
            HowAReplayWent::Something => WhatTheReplayCameTo::something(),
        };
    }

    /**
     * @param array<mixed> $filters
     *
     * @return list<AFilterPassedOver>
     */
    private static function passedOver(array $filters, AnnouncesAreUnreadable $refused): array
    {
        $passedOver = [];

        foreach (InTheOrderSent::rows($filters) as $row) {
            $row = is_array($row) ? $row : throw $refused;
            $passedOver[] = AFilterPassedOver::of(Required::text($row, AnnounceField::Filter, $refused), Required::text($row, WireField::Why, $refused));
        }

        return $passedOver;
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return AnnounceEnvelope::in($envelope)->data;
    }
}
