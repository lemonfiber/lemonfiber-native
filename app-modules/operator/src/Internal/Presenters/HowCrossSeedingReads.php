<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function count;
use function implode;

use Modules\Design\View\Tone;
use Modules\Kernel\Api\ACrossSeedMatch;
use Modules\Kernel\Api\ACrossSeedPass;
use Modules\Kernel\Api\HowACredentialStands;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Operator\Internal\ViewModels\ACredentialTakenAsShown;
use Modules\Operator\Internal\ViewModels\AMatchAsShown;
use Modules\Operator\Internal\ViewModels\AMatchGroupAsShown;
use Modules\Operator\Internal\ViewModels\AnIndexerAskedAsShown;
use Modules\Operator\Internal\ViewModels\APassAsShown;
use Modules\Operator\Internal\ViewModels\ASearchAskedAsShown;
use Modules\Operator\Internal\ViewModels\CrossSeedingAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;

/**
 * Turns cross-seeding as the stack answered it into what the cross-seeding screen draws, each match under its decision.
 */
final readonly class HowCrossSeedingReads
{
    /** Where an indexer that answered the pass is said. */
    private const string ANSWERED = 'cross_seeding.pass.indexer_answered';

    /** This device no longer holds a session for that stack. */
    public function signedOut(): CrossSeedingAsShown
    {
        return $this->without(HowTheReadingWent::theSessionEnded());
    }

    /** It did not answer, and this is what the operator met. */
    public function met(Obstacle $why): CrossSeedingAsShown
    {
        return $this->without(HowTheReadingWent::somethingStopped($why));
    }

    /** The stack answered where its cross-seeding stands. */
    public function these(TheCrossSeeding $seeding, Instant $now): CrossSeedingAsShown
    {
        $indexers = [];

        foreach ($seeding->indexers() as $indexer) {
            $indexers[] = self::credential($indexer->name(), $indexer->stands());
        }

        return new CrossSeedingAsShown(
            HowTheReadingWent::itCameBack(),
            $seeding->stands()->saidOnTheScreen(),
            $this->toneOf($seeding->stands())->value,
            $seeding->tool(),
            HowTheAutomationsRead::proof($seeding->proof(), $now),
            self::credential('', $seeding->client()),
            $indexers,
            $seeding->pass()->either(
                ran: fn(ACrossSeedPass $pass): APassAsShown => $this->pass($pass, $now),
                none: $this->noPass(...),
            ),
            $this->groups($seeding),
            $seeding->searched()->either(
                asked: static fn(HowASearchWasTaken $taken, string $why): ASearchAskedAsShown => new ASearchAskedAsShown($taken->saidOnTheScreen(), $why),
                notAsked: static fn(): ASearchAskedAsShown => new ASearchAskedAsShown('', ''),
            ),
        );
    }

    /** One credential as drawn, under the name the tool gives its holder. */
    public static function credential(string $name, HowACredentialStands $stands): ACredentialTakenAsShown
    {
        return $stands->isSaidInSomethingElse()
            ? new ACredentialTakenAsShown($name, taken: false, why: '', something: TheWordsForSomethingElse::SAID, notOffered: TheWordsForSomethingElse::NOT_OFFERED)
            : new ACredentialTakenAsShown($name, $stands->isTaken(), $stands->why());
    }

    private function without(HowTheReadingWent $went): CrossSeedingAsShown
    {
        return new CrossSeedingAsShown($went, '', Tone::Unknown->value, '', null, new ACredentialTakenAsShown('', taken: false, why: ''), [], $this->noPass(), [], new ASearchAskedAsShown('', ''));
    }

    private function noPass(): APassAsShown
    {
        return new APassAsShown(ran: false, started: AgoAsShown::saysNothing(), ended: AgoAsShown::saysNothing(), running: false, dryRun: false, indexers: []);
    }

    private function toneOf(WhereCrossSeedingStands $stands): Tone
    {
        return match ($stands) {
            WhereCrossSeedingStands::Ready, WhereCrossSeedingStands::Seeding => Tone::Fine,
            WhereCrossSeedingStands::Searching => Tone::Working,
            WhereCrossSeedingStands::Unproven => Tone::Attention,
            WhereCrossSeedingStands::Degraded => Tone::Trouble,
            WhereCrossSeedingStands::NoMatch => Tone::Quiet,
            WhereCrossSeedingStands::Something => Tone::Unknown,
        };
    }

    private function pass(ACrossSeedPass $pass, Instant $now): APassAsShown
    {
        $indexers = [];

        foreach ($pass->indexers() as $indexer) {
            $indexers[] = new AnIndexerAskedAsShown($indexer->name(), $indexer->failedThePass(), $indexer->why(), $indexer->isSaidInSomethingElse() ? TheWordsForSomethingElse::SAID : self::ANSWERED);
        }

        return new APassAsShown(
            ran: true,
            started: AgoAsShown::since($pass->started(), $now),
            ended: $pass->ended()->either(
                at: static fn(Instant $then): AgoAsShown => AgoAsShown::since($then, $now),
                unsaid: static fn(): AgoAsShown => AgoAsShown::saysNothing(),
            ),
            running: ! $pass->ended()->isSaid(),
            dryRun: $pass->wasADryRun(),
            indexers: $indexers,
        );
    }

    /**
     * Each decision's matches, in the decisions' own order; a decision nothing came to is left out.
     *
     * @return list<AMatchGroupAsShown>
     */
    private function groups(TheCrossSeeding $seeding): array
    {
        $groups = [];

        foreach ($this->byDecision($seeding) as $decision => $matches) {
            if ($matches !== []) {
                $groups[] = new AMatchGroupAsShown(WhatAMatchCameTo::from($decision)->saidOnTheScreen(), count($matches), $matches);
            }
        }

        return $groups;
    }

    /**
     * Every match as drawn, under the decision it came to, every decision in its own order.
     *
     * @return array<string, list<AMatchAsShown>>
     */
    private function byDecision(TheCrossSeeding $seeding): array
    {
        $byDecision = [];

        foreach (WhatAMatchCameTo::cases() as $decision) {
            $byDecision[$decision->value] = [];
        }

        foreach ($seeding->items() as $item) {
            foreach ($item->matches() as $match) {
                $byDecision[$match->cameTo()->value][] = $this->match($item->item(), $match);
            }
        }

        return $byDecision;
    }

    private function match(string $item, ACrossSeedMatch $match): AMatchAsShown
    {
        $tracker = $match->tracker();

        return $match->either(
            added: static fn(string $link, HowALinkFormed $formed): AMatchAsShown => new AMatchAsShown($item, $tracker, $formed->saidOnTheScreen(), ['link' => $link]),
            wouldAdd: static fn(): AMatchAsShown => new AMatchAsShown($item, $tracker, 'cross_seeding.match.would-add', []),
            nearMiss: static fn(string $difference): AMatchAsShown => new AMatchAsShown($item, $tracker, 'cross_seeding.match.near-miss', ['difference' => $difference]),
            partial: static fn(string ...$missing): AMatchAsShown => new AMatchAsShown($item, $tracker, 'cross_seeding.match.partial', ['missing' => implode(', ', $missing)]),
            skipped: static fn(string $why): AMatchAsShown => new AMatchAsShown($item, $tracker, 'cross_seeding.match.skipped', ['why' => $why]),
            refused: static fn(string $source, string $link): AMatchAsShown => new AMatchAsShown($item, $tracker, 'cross_seeding.match.refused', ['source' => $source, 'link' => $link]),
            something: static fn(): AMatchAsShown => new AMatchAsShown($item, $tracker, TheWordsForSomethingElse::SAID, []),
        );
    }
}
