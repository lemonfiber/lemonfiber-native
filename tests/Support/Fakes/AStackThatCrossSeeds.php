<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\CrossSeeding;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCrossSeedingSays;

use function sprintf;

/**
 * A stack where a test says what its cross-seeding answers and what a search or a proof comes to, and which remembers being asked.
 */
final class AStackThatCrossSeeds implements CrossSeeding
{
    /** The handle a proof is taken on, unless a test says otherwise. */
    public const string THE_WORK = 'cross-seed-job';

    /** @var list<string> */
    private array $asked = [];

    /**
     * @param WhatBecameOfTheWork<TheCrossSeeding> $sent
     * @param WhatBecameOfTheWork<TheCrossSeeding> $followed
     */
    private function __construct(
        private readonly WhatCrossSeedingSays $answer,
        private readonly WhatBecameOfTheWork $sent,
        private readonly WhatBecameOfTheWork $followed,
    ) {}

    /** A stack whose cross-seeding answers this, taking a search or a proof on {@see self::THE_WORK} and saying no more of it. */
    public static function with(TheCrossSeeding $said): self
    {
        return new self(WhatCrossSeedingSays::said($said), WhatBecameOfTheWork::underway(Job::named(self::THE_WORK)), WhatBecameOfTheWork::noOutcome());
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatCrossSeedingSays::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why));
    }

    /**
     * The same stack, answering a search or a proof with `$sent` and following it with `$followed`.
     *
     * @param WhatBecameOfTheWork<TheCrossSeeding> $sent
     * @param WhatBecameOfTheWork<TheCrossSeeding> $followed
     */
    public function working(WhatBecameOfTheWork $sent, WhatBecameOfTheWork $followed): self
    {
        return new self($this->answer, $sent, $followed);
    }

    /** @return list<string> each thing asked, in order */
    public function asked(): array
    {
        return $this->asked;
    }

    public function crossSeeding(Stack $stack, Session $session): WhatCrossSeedingSays
    {
        $this->asked[] = 'cross-seeding';

        return $this->answer;
    }

    /** @return WhatBecameOfTheWork<TheCrossSeeding> */
    public function look(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'look';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCrossSeeding> */
    public function searchAndAdd(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'search and add';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCrossSeeding> */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'prove';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCrossSeeding> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('followed %s', $job->shown());

        return $this->followed;
    }
}
