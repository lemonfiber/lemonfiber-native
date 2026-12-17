<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\CleaningUpTheLibrary;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCleanupSays;

use function sprintf;

/**
 * A stack cleaning up its library as a test says, recording each thing it is asked.
 */
final class AStackThatCleansUp implements CleaningUpTheLibrary
{
    /** The handle a plan, an apply or a proof is taken on, unless a test says otherwise. */
    public const string THE_WORK = 'cleanup-job';

    /** @var list<string> */
    private array $asked = [];

    /**
     * @param WhatBecameOfTheWork<TheCleanup> $sent
     * @param WhatBecameOfTheWork<TheCleanup> $followed
     */
    private function __construct(
        private WhatCleanupSays $answer,
        private readonly WhatBecameOfTheWork $sent,
        private readonly WhatBecameOfTheWork $followed,
    ) {}

    /** A stack whose cleanup answers this, taking a plan, an apply or a proof on {@see self::THE_WORK} and saying no more of it. */
    public static function with(TheCleanup $said): self
    {
        return new self(WhatCleanupSays::said($said), WhatBecameOfTheWork::underway(Job::named(self::THE_WORK)), WhatBecameOfTheWork::noOutcome());
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatCleanupSays::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why));
    }

    /**
     * The same stack, answering a plan, an apply or a proof with `$sent` and following it with `$followed`.
     *
     * @param WhatBecameOfTheWork<TheCleanup> $sent
     * @param WhatBecameOfTheWork<TheCleanup> $followed
     */
    public function working(WhatBecameOfTheWork $sent, WhatBecameOfTheWork $followed): self
    {
        return new self($this->answer, $sent, $followed);
    }

    /** From now on, answer cleanup with this, as a stack does once the library changed. */
    public function nowAnswers(TheCleanup $said): void
    {
        $this->answer = WhatCleanupSays::said($said);
    }

    /** @return list<string> each thing asked, in order */
    public function asked(): array
    {
        return $this->asked;
    }

    public function cleanup(Stack $stack, Session $session): WhatCleanupSays
    {
        $this->asked[] = 'cleanup';

        return $this->answer;
    }

    /** @return WhatBecameOfTheWork<TheCleanup> */
    public function plan(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'plan';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCleanup> */
    public function apply(Stack $stack, Session $session, ACleanupPlanId $plan): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('apply %s', $plan->shown());

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCleanup> */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'prove';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheCleanup> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('followed %s', $job->shown());

        return $this->followed;
    }
}
