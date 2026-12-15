<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\SearchingForCrossSeeds;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowCrossSeedingReads;
use Modules\Operator\Internal\ViewModels\CrossSeedingAsShown;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Starting a cross-seed pass, as a dry run or adding what it matches, and running the wiring proof, from the cross-seeding screen, with cross-seeding as the stack then answers it.
 *
 * A pass that adds is asked only while the torrent client takes the tool's
 * credential. The screen that uses it takes
 * {@see \Modules\Kernel\Api\CrossSeeding} as a private `$seeding`,
 * {@see \Modules\Kernel\Api\SecureStorage} as a private `$storage` and
 * {@see \Modules\Kernel\Api\Clock} as a private `$clock`, and holds its
 * reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait SearchesForCrossSeeds
{
    /** @use AsksWorkOfWhatItShows<TheCrossSeeding> */
    use AsksWorkOfWhatItShows;

    /** Start a dry run, which adds nothing and lists what it would add. */
    public function look(): void
    {
        $this->sending(SearchingForCrossSeeds::Search, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->seeding->look($stack, $session));
    }

    /** Start a pass that adds what it matches; nothing is asked while additions are halted. */
    public function searchAndSeed(): void
    {
        if ($this->maySeed()) {
            $this->sending(SearchingForCrossSeeds::Search, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->seeding->searchAndAdd($stack, $session));
        }
    }

    /** Run the wiring proof. */
    public function prove(): void
    {
        $this->sending(SearchingForCrossSeeds::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->seeding->prove($stack, $session));
    }

    /** Whether the torrent client takes the tool's credential, so a pass may add. */
    public function maySeed(): bool
    {
        return $this->answer()->went->cameBack() && $this->answer()->client->taken;
    }

    /** Cross-seeding, as the screen reads it. */
    abstract public function answer(): CrossSeedingAsShown;

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->seeding->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param TheCrossSeeding $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = new HowCrossSeedingReads()->these($reading, $this->clock->now());
    }
}
