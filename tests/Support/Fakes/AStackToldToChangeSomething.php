<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\Adjusting;
use Modules\Kernel\Api\ASettingAgreed;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheStackMadeOfIt;
use Modules\Kernel\Api\WhatToSet;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WhetherToWait;
use Override;

/**
 * {@see Adjusting}, answered from what a test put in it.
 *
 * Remembers **which** of the two methods was called, not merely that one was.
 * The port exists to keep a rehearsal and a write apart, so a fake counting
 * them together would let a screen pass that wrote to somebody's stack when it
 * meant to ask what would happen.
 *
 * Named for the asking rather than for the stack, because {@see
 * AStackThatWasAsked} is the doctor's and this is not a second one of those.
 */
final class AStackToldToChangeSomething implements Adjusting
{
    private function __construct(
        private readonly WhereTheChangeStands|Obstacle $answer,
        private ?WhatToSet $askedFor = null,
        private int $rehearsals = 0,
        private int $writes = 0,
        private int $landings = 0,
        private ?HowAgreedWorkIsGoing $becomes = null,
        private ?Job $takenOnAs = null,
        private WhereTheChangeStands|Obstacle|null $afterAYes = null,
        private ?ASettingAgreed $agreed = null,
        private int $yeses = 0,
    ) {}

    public static function saying(WhereTheChangeStands $stands): self
    {
        return new self($stands);
    }

    public static function met(Obstacle $why): self
    {
        return new self($why);
    }

    public function askedFor(): ?WhatToSet
    {
        return $this->askedFor;
    }

    public function rehearsals(): int
    {
        return $this->rehearsals;
    }

    public function writes(): int
    {
        return $this->writes;
    }

    #[Override]
    public function wouldBe(Stack $stack, Session $session, WhatToSet $asked): WhatTheStackMadeOfIt
    {
        $this->askedFor = $asked;
        $this->rehearsals++;

        return $this->answered();
    }

    #[Override]
    public function agreedTo(Stack $stack, Session $session, ASettingAgreed $agreed, WhetherToWait $letting): WhatTheStackMadeOfIt
    {
        $this->askedFor = $agreed->asked();
        $this->agreed = $agreed;
        $this->yeses++;

        if ($this->afterAYes instanceof Obstacle) {
            return WhatTheStackMadeOfIt::refused($this->afterAYes);
        }

        if ($letting->waits()) {
            $this->landings++;

            return WhatTheStackMadeOfIt::underway(Job::named('landing-1'));
        }

        $this->writes++;

        return match (true) {
            $this->takenOnAs instanceof Job => WhatTheStackMadeOfIt::underway($this->takenOnAs),
            $this->afterAYes instanceof WhereTheChangeStands => WhatTheStackMadeOfIt::said($this->afterAYes),
            default => $this->answered(),
        };
    }

    /** The same stack, which answers a yes with this rather than with its first review. */
    public function answeringAYesWith(WhereTheChangeStands|Obstacle $came): self
    {
        $this->afterAYes = $came;

        return $this;
    }

    /** How many yeses were given, whatever came of them. */
    public function yeses(): int
    {
        return $this->yeses;
    }

    /** The yes last given, or nothing where none was. */
    public function agreed(): ?ASettingAgreed
    {
        return $this->agreed;
    }

    /** The same stack, which takes a change agreed to on as this job rather than answering it at once. */
    public function takingItOnAs(Job $job): self
    {
        $this->takenOnAs = $job;

        return $this;
    }

    /**
     * The same stack, whose change taken on as a job comes to this when it is asked after.
     *
     * @param HowAgreedWorkIsGoing<WhereTheChangeStands> $becomes
     */
    public function thenBecomes(HowAgreedWorkIsGoing $becomes): self
    {
        $this->becomes = $becomes;

        return $this;
    }

    /** How many changes were agreed to once the downloads land. */
    public function landings(): int
    {
        return $this->landings;
    }

    /** @return HowAgreedWorkIsGoing<WhereTheChangeStands> */
    #[Override]
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        return $this->becomes ?? HowAgreedWorkIsGoing::stillRunning();
    }

    private function answered(): WhatTheStackMadeOfIt
    {
        return $this->answer instanceof Obstacle
            ? WhatTheStackMadeOfIt::refused($this->answer)
            : WhatTheStackMadeOfIt::said($this->answer);
    }
}
