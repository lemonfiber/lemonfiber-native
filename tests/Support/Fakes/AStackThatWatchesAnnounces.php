<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use ArrayObject;

use function implode;

use Modules\Kernel\Api\ALineToReplay;
use Modules\Kernel\Api\GrabbingFromAnnounces;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheAnnouncesSay;

use function sprintf;

/**
 * A stack where a test says what its announce-driven grabbing answers and what a reload, a replay or a proof comes to, and which remembers being asked.
 */
final class AStackThatWatchesAnnounces implements GrabbingFromAnnounces
{
    /** The handle a proof is taken on, unless a test says otherwise. */
    public const string THE_WORK = 'announce-job';

    /** @var list<string> */
    private array $asked = [];

    /**
     * @param WhatBecameOfTheWork<TheAnnounces> $sent
     * @param WhatBecameOfTheWork<TheAnnounces> $followed
     */
    private function __construct(
        private readonly WhatTheAnnouncesSay $answer,
        private readonly WhatBecameOfTheWork $sent,
        private readonly WhatBecameOfTheWork $followed,
    ) {}

    /** A stack whose announce-driven grabbing answers this, taking anything asked on {@see self::THE_WORK} and saying no more of it. */
    public static function with(TheAnnounces $said): self
    {
        return new self(WhatTheAnnouncesSay::said($said), WhatBecameOfTheWork::underway(Job::named(self::THE_WORK)), WhatBecameOfTheWork::noOutcome());
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatTheAnnouncesSay::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why));
    }

    /**
     * The same stack, answering a reload, a replay or a proof with `$sent` and following it with `$followed`.
     *
     * @param WhatBecameOfTheWork<TheAnnounces> $sent
     * @param WhatBecameOfTheWork<TheAnnounces> $followed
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

    public function announces(Stack $stack, Session $session): WhatTheAnnouncesSay
    {
        $this->asked[] = 'announces';

        return $this->answer;
    }

    /** @return WhatBecameOfTheWork<TheAnnounces> */
    public function reload(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'reload';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheAnnounces> */
    public function replay(Stack $stack, Session $session, ALineToReplay $line): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('replay %s on %s through %s', $line->line(), $line->tracker(), implode('', $line->either(
            throughEvery: static fn(): ArrayObject => new ArrayObject(['every filter']),
            through: static fn(string $filter): ArrayObject => new ArrayObject([$filter]),
        )->getArrayCopy()));

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheAnnounces> */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        $this->asked[] = 'prove';

        return $this->sent;
    }

    /** @return WhatBecameOfTheWork<TheAnnounces> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('followed %s', $job->shown());

        return $this->followed;
    }
}
