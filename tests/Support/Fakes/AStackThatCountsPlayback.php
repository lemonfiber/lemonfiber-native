<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\CountingPlayback;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatPlaybackCountingSays;

use function sprintf;

/**
 * A stack counting what is played as a test says, recording each thing it is asked.
 */
final class AStackThatCountsPlayback implements CountingPlayback
{
    /** The handle a proof is taken on, unless a test says otherwise. */
    public const string THE_WORK = 'playback-stats-job';

    /** @var list<string> */
    private array $asked = [];

    /**
     * @param WhatBecameOfTheWork<ThePlaybackCounted> $sent
     * @param WhatBecameOfTheWork<ThePlaybackCounted> $followed
     */
    private function __construct(
        private readonly WhatPlaybackCountingSays $answer,
        private readonly WhatBecameOfTheWork $sent,
        private readonly WhatBecameOfTheWork $followed,
    ) {}

    /** A stack whose counting answers this, taking a backfill or a proof on {@see self::THE_WORK} and saying no more of it. */
    public static function with(ThePlaybackCounted $said): self
    {
        return new self(WhatPlaybackCountingSays::said($said), WhatBecameOfTheWork::underway(Job::named(self::THE_WORK)), WhatBecameOfTheWork::noOutcome());
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatPlaybackCountingSays::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why));
    }

    /**
     * The same stack, answering a backfill or a proof with `$sent` and following it with `$followed`.
     *
     * @param WhatBecameOfTheWork<ThePlaybackCounted> $sent
     * @param WhatBecameOfTheWork<ThePlaybackCounted> $followed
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

    public function counted(Stack $stack, Session $session): WhatPlaybackCountingSays
    {
        $this->asked[] = 'counted';

        return $this->answer;
    }

    /** @return WhatBecameOfTheWork<ThePlaybackCounted> */
    public function backfill(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'backfill';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<ThePlaybackCounted> */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'prove';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<ThePlaybackCounted> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('followed %s', $job->shown());

        return $this->followed;
    }
}
