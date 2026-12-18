<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\GatheringMetrics;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheMetricsSay;

use function sprintf;

/**
 * A stack whose metrics pipeline stands as a test says, recording each thing it is asked.
 */
final class AStackThatGathersMetrics implements GatheringMetrics
{
    /** The handle writing it again or a proof is taken on, unless a test says otherwise. */
    public const string THE_WORK = 'metrics-job';

    /** @var list<string> */
    private array $asked = [];

    /**
     * @param WhatBecameOfTheWork<TheMetricsPipeline> $sent
     * @param WhatBecameOfTheWork<TheMetricsPipeline> $followed
     */
    private function __construct(
        private readonly WhatTheMetricsSay $answer,
        private readonly WhatBecameOfTheWork $sent,
        private readonly WhatBecameOfTheWork $followed,
    ) {}

    /** A stack whose metrics pipeline answers this, taking writing it again or a proof on {@see self::THE_WORK} and saying no more of it. */
    public static function with(TheMetricsPipeline $said): self
    {
        return new self(WhatTheMetricsSay::said($said), WhatBecameOfTheWork::underway(Job::named(self::THE_WORK)), WhatBecameOfTheWork::noOutcome());
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatTheMetricsSay::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why));
    }

    /**
     * The same stack, answering writing it again or a proof with `$sent` and following it with `$followed`.
     *
     * @param WhatBecameOfTheWork<TheMetricsPipeline> $sent
     * @param WhatBecameOfTheWork<TheMetricsPipeline> $followed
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

    public function metrics(Stack $stack, Session $session): WhatTheMetricsSay
    {
        $this->asked[] = 'metrics';

        return $this->answer;
    }

    /** @return WhatBecameOfTheWork<TheMetricsPipeline> */
    public function regenerate(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'regenerate';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheMetricsPipeline> */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'prove';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheMetricsPipeline> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('followed %s', $job->shown());

        return $this->followed;
    }
}
