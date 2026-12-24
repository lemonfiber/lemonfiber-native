<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function in_array;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\CleanupEnvelope;
use Modules\Kernel\Api\ACleanupCandidate;
use Modules\Kernel\Api\ACleanupPlan;
use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\AFileCleaned;
use Modules\Kernel\Api\ATitleToCleanUp;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\TheCandidates;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\TheEpisodesAFileHolds;
use Modules\Kernel\Api\TheFilesCleaned;
use Modules\Kernel\Api\TheLastApply;
use Modules\Kernel\Api\TheLastPlanning;
use Modules\Kernel\Api\TheTitlesToCleanUp;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhereAnEpisodeFalls;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Sdk\Api\Fields\CleanupField;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\ItsProofRead;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `cleanup` envelope, as library cleanup.
 */
final readonly class TheCleanupRead
{
    /**
     * Library cleanup as the stack answered it; anything unreadable is refused, and a state, rule, outcome or kind this app has no word for is read as such.
     *
     * @param Envelope<mixed> $envelope the `cleanup` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): TheCleanup
    {
        $data = self::payload($envelope);

        if (! is_array($data)) {
            throw CleanupIsUnreadable::missing(WireField::Data);
        }

        return TheCleanup::reported(
            TheWord::in(WhereCleanupStands::tryFrom(Required::text($data, WireField::State, CleanupIsUnreadable::missing(WireField::State))), WhereCleanupStands::Something),
            ItsProofRead::on($data, CleanupIsUnreadable::missing(WireField::Proof)),
            Required::count($data, CleanupField::IdleDays, CleanupIsUnreadable::missing(CleanupField::IdleDays)),
            TheLastPlanning::cameTo(
                self::plan($data),
                Required::flag($data, CleanupField::NothingMatches, CleanupIsUnreadable::missing(CleanupField::NothingMatches)),
                Optional::text($data, WireField::Refused, CleanupIsUnreadable::missing(WireField::Refused)),
            ),
            self::applied($data),
            Required::flag($data, WireField::Rehearsed, CleanupIsUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /** @param array<mixed> $data */
    private static function plan(array $data): ACleanupPlan
    {
        if (! array_key_exists(WireField::Plan->value, $data) || $data[WireField::Plan->value] === null) {
            return ACleanupPlan::none();
        }

        $refused = CleanupIsUnreadable::missing(WireField::Plan);
        $plan = Required::rows($data, WireField::Plan, $refused);
        $titles = [];

        foreach (InTheOrderSent::rows(Required::rows($plan, WireList::Titles, $refused)) as $position => $row) {
            $entry = CleanupIsUnreadable::entry(WireList::Titles, WireField::Title, $position);
            $row = is_array($row) ? $row : throw $entry;
            $titles[] = ATitleToCleanUp::of(
                Required::text($row, WireField::Curator, $entry),
                Required::curatorId($row, WireField::Id, $entry),
                self::kind(Required::text($row, WireField::Kind, $entry)) ?? throw $entry,
                Required::text($row, WireField::Title, $entry),
                self::candidates($row),
            );
        }

        return ACleanupPlan::drawn(
            ACleanupPlanId::drawnAs(Required::text($plan, WireField::Id, $refused)),
            Instant::atEpochSeconds(Required::number($plan, CleanupField::Drawn, $refused)),
            Required::count($plan, CleanupField::Reclaims, $refused),
            TheTitlesToCleanUp::these(...$titles),
        );
    }

    /** @param array<mixed> $title */
    private static function candidates(array $title): TheCandidates
    {
        $candidates = [];

        foreach (InTheOrderSent::rows(Required::rows($title, WireList::Candidates, CleanupIsUnreadable::missing(WireList::Candidates))) as $position => $row) {
            $entry = CleanupIsUnreadable::entry(WireList::Candidates, WireField::File, $position);
            $row = is_array($row) ? $row : throw $entry;
            $file = Required::rows($row, WireField::File, $entry);
            $evidence = Required::rows($row, CleanupField::Evidence, $entry);
            $candidates[] = ACleanupCandidate::chosen(
                Required::curatorId($file, WireField::Id, $entry),
                Required::text($file, WireField::Path, $entry),
                Required::count($file, CleanupField::Size, $entry),
                self::episodes(Required::rows($row, WireList::Episodes, $entry), $position),
                TheWord::in(WhyACandidateWasChosen::tryFrom(Required::text($row, CleanupField::Rule, $entry)), WhyACandidateWasChosen::Something),
                Instant::atEpochSeconds(Required::number($evidence, CleanupField::LastPlayed, $entry)),
                Required::count($evidence, CleanupField::Finished, $entry),
            );
        }

        return TheCandidates::these(...$candidates);
    }

    /** @param array<mixed> $episodes */
    private static function episodes(array $episodes, int $position): TheEpisodesAFileHolds
    {
        $entry = CleanupIsUnreadable::entry(WireList::Candidates, WireList::Episodes, $position);
        $held = [];

        foreach (InTheOrderSent::rows($episodes) as $episode) {
            $episode = is_array($episode) ? $episode : throw $entry;
            $held[] = WhereAnEpisodeFalls::at(Required::count($episode, WireNumber::Season, $entry), Required::count($episode, WireField::Number, $entry));
        }

        return TheEpisodesAFileHolds::these(...$held);
    }

    /** @param array<mixed> $data */
    private static function applied(array $data): TheLastApply
    {
        if (! array_key_exists(WireField::Applied->value, $data) || $data[WireField::Applied->value] === null) {
            return TheLastApply::none();
        }

        $refused = CleanupIsUnreadable::missing(WireField::Applied);
        $applied = Required::rows($data, WireField::Applied, $refused);
        $files = [];

        foreach (InTheOrderSent::rows(Required::rows($applied, WireField::Files, $refused)) as $position => $row) {
            $entry = CleanupIsUnreadable::entry(WireField::Files, WireField::Path, $position);
            $row = is_array($row) ? $row : throw $entry;
            $files[] = AFileCleaned::of(
                Required::text($row, WireField::Curator, $entry),
                Required::text($row, WireField::Title, $entry),
                Required::text($row, WireField::Path, $entry),
                TheWord::in(WhatRemovingAFileCameTo::tryFrom(Required::text($row, WireField::CameTo, $entry)), WhatRemovingAFileCameTo::Something),
                Optional::text($row, WireField::Why, $entry),
            );
        }

        return TheLastApply::at(
            Instant::atEpochSeconds(Required::number($applied, WireMoment::At, $refused)),
            ACleanupPlanId::drawnAs(Required::text($applied, WireField::Plan, $refused)),
            TheFilesCleaned::these(...$files),
        );
    }

    private static function kind(string $said): ?KindOfTitle
    {
        $kind = TheWord::in(KindOfTitle::tryFrom($said), KindOfTitle::Something);

        return in_array($kind, [KindOfTitle::Film, KindOfTitle::Series, KindOfTitle::Something], strict: true) ? $kind : null;
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return CleanupEnvelope::in(Wire::checked($envelope))->data;
    }
}
