<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\CrossSeedEnvelope;
use Modules\Kernel\Api\ACrossSeedMatch;
use Modules\Kernel\Api\ACrossSeedPass;
use Modules\Kernel\Api\AMatchedItem;
use Modules\Kernel\Api\AnIndexerAsked;
use Modules\Kernel\Api\ASearchAsked;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\TheLastPass;
use Modules\Kernel\Api\TheMatchedItems;
use Modules\Kernel\Api\TheNamedCredentials;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Sdk\Api\Fields\CrossSeedField;
use Modules\Sdk\Internal\ACredentialRead;
use Modules\Sdk\Internal\HowACredentialWasTaken;
use Modules\Sdk\Internal\HowAnIndexerAnswered;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\ItsProofRead;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `cross-seed` envelope, as cross-seeding and what asking a pass came to.
 */
final readonly class TheCrossSeedingRead
{
    /**
     * Cross-seeding as the stack answered it; a word this app has no word for is read as something, and anything else unreadable is refused.
     *
     * @param Envelope<mixed> $envelope the `cross-seed` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): TheCrossSeeding
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw CrossSeedingIsUnreadable::missing(WireField::Data);
        }

        return TheCrossSeeding::reported(
            TheWord::in(WhereCrossSeedingStands::tryFrom(Required::text($data, WireField::State, CrossSeedingIsUnreadable::missing(WireField::State))), WhereCrossSeedingStands::Something),
            Required::text($data, CrossSeedField::Tool, CrossSeedingIsUnreadable::missing(CrossSeedField::Tool)),
            ItsProofRead::on($data, CrossSeedingIsUnreadable::missing(WireField::Proof)),
            ACredentialRead::on($data, WireField::Client, HowACredentialWasTaken::Halted, CrossSeedingIsUnreadable::missing(WireField::Client)),
            TheNamedCredentials::these(...ACredentialRead::each(
                $data,
                CrossSeedField::Indexers,
                CrossSeedingIsUnreadable::missing(CrossSeedField::Indexers),
                static fn(int $position): CrossSeedingIsUnreadable => CrossSeedingIsUnreadable::entry(CrossSeedField::Indexers, WireField::Credential, $position),
            )),
            self::pass($data),
            TheMatchedItems::these(...self::items($data)),
        )->asked(
            self::searched($data),
            Required::flag($data, WireField::Rehearsed, CrossSeedingIsUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /** @param array<mixed> $data */
    private static function pass(array $data): TheLastPass
    {
        if (! array_key_exists(CrossSeedField::Pass->value, $data) || $data[CrossSeedField::Pass->value] === null) {
            return TheLastPass::none();
        }

        $refused = CrossSeedingIsUnreadable::missing(CrossSeedField::Pass);
        $pass = is_array($data[CrossSeedField::Pass->value]) ? $data[CrossSeedField::Pass->value] : throw $refused;
        $indexers = [];

        foreach (InTheOrderSent::rows(Required::rows($pass, CrossSeedField::Indexers, $refused)) as $position => $row) {
            $entry = CrossSeedingIsUnreadable::entry(CrossSeedField::Indexers, WireField::Answered, $position);
            $row = is_array($row) ? $row : throw $entry;
            $name = Required::text($row, WireField::Name, $entry);
            $answered = Required::rows($row, WireField::Answered, $entry);
            $indexers[] = match (TheWord::in(HowAnIndexerAnswered::tryFrom(Required::text($answered, WireField::State, $entry)), HowAnIndexerAnswered::Something)) {
                HowAnIndexerAnswered::Answered => AnIndexerAsked::answered($name),
                HowAnIndexerAnswered::Failed => AnIndexerAsked::failed($name, Required::text($answered, WireField::Why, $entry)),
                HowAnIndexerAnswered::Something => AnIndexerAsked::inSomethingElse($name),
            };
        }

        $started = Instant::atEpochSeconds(Required::number($pass, WireField::Started, $refused));
        $ended = Optional::instant($pass, WireField::Ended, $refused);

        return TheLastPass::ran(Required::flag($pass, CrossSeedField::DryRun, $refused)
            ? ACrossSeedPass::dryRun($started, $ended, ...$indexers)
            : ACrossSeedPass::adding($started, $ended, ...$indexers));
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<AMatchedItem>
     */
    private static function items(array $data): array
    {
        $items = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Items, CrossSeedingIsUnreadable::missing(WireField::Items))) as $position => $row) {
            $entry = CrossSeedingIsUnreadable::entry(WireField::Items, CrossSeedField::Matches, $position);
            $row = is_array($row) ? $row : throw $entry;
            $matches = [];

            foreach (InTheOrderSent::rows(Required::rows($row, CrossSeedField::Matches, $entry)) as $match) {
                $matches[] = self::match(is_array($match) ? $match : throw $entry, $entry);
            }

            $items[] = AMatchedItem::of(Required::text($row, WireField::Item, $entry), ...$matches);
        }

        return $items;
    }

    /** @param array<mixed> $match */
    private static function match(array $match, CrossSeedingIsUnreadable $refused): ACrossSeedMatch
    {
        $tracker = Required::text($match, WireField::Tracker, $refused);
        $decision = Required::rows($match, CrossSeedField::Decision, $refused);

        return match (TheWord::in(WhatAMatchCameTo::tryFrom(Required::text($decision, WireField::State, $refused)), WhatAMatchCameTo::Something)) {
            WhatAMatchCameTo::Added => ACrossSeedMatch::added(
                $tracker,
                Required::text($decision, WireField::Link, $refused),
                TheWord::in(HowALinkFormed::tryFrom(Required::text($decision, WireField::Kind, $refused)), HowALinkFormed::Something),
            ),
            WhatAMatchCameTo::WouldAdd => ACrossSeedMatch::wouldAdd($tracker),
            WhatAMatchCameTo::NearMiss => ACrossSeedMatch::nearMiss($tracker, Required::text($decision, CrossSeedField::Difference, $refused)),
            WhatAMatchCameTo::Partial => ACrossSeedMatch::partial($tracker, ...self::pieces(Required::rows($decision, WireField::Missing, $refused), $refused)),
            WhatAMatchCameTo::Skipped => ACrossSeedMatch::skipped($tracker, Required::text($decision, WireField::Why, $refused)),
            WhatAMatchCameTo::Refused => ACrossSeedMatch::refused(
                $tracker,
                Required::text($decision, WireField::Source, $refused),
                Required::text($decision, WireField::Link, $refused),
            ),
            WhatAMatchCameTo::Something => ACrossSeedMatch::something($tracker),
        };
    }

    /**
     * @param array<mixed> $pieces
     *
     * @return list<string>
     */
    private static function pieces(array $pieces, CrossSeedingIsUnreadable $refused): array
    {
        $named = [];

        foreach (InTheOrderSent::rows($pieces) as $piece) {
            $named[] = is_string($piece) ? $piece : throw $refused;
        }

        return $named;
    }

    /** @param array<mixed> $data */
    private static function searched(array $data): ASearchAsked
    {
        if (! array_key_exists(CrossSeedField::Searched->value, $data) || $data[CrossSeedField::Searched->value] === null) {
            return ASearchAsked::notAsked();
        }

        $refused = CrossSeedingIsUnreadable::missing(CrossSeedField::Searched);
        $searched = is_array($data[CrossSeedField::Searched->value]) ? $data[CrossSeedField::Searched->value] : throw $refused;

        return match (TheWord::in(HowASearchWasTaken::tryFrom(Required::text($searched, WireField::State, $refused)), HowASearchWasTaken::Something)) {
            HowASearchWasTaken::Started => ASearchAsked::started(),
            HowASearchWasTaken::Busy => ASearchAsked::busy(),
            HowASearchWasTaken::Unanswered => ASearchAsked::unanswered(Required::text($searched, WireField::Why, $refused)),
            HowASearchWasTaken::Something => ASearchAsked::something(),
        };
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return CrossSeedEnvelope::in($envelope)->data;
    }
}
