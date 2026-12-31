<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\AFormatChoiceMade;
use Modules\Kernel\Api\APresetToChoose;
use Modules\Kernel\Api\AReviewedChoice;
use Modules\Kernel\Api\ChoosingQuality;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheQualityChosen;
use Modules\Kernel\Api\WhatTheChoiceCameTo;
use Modules\Kernel\Api\WhatWasFoundOfTheQuality;
use Override;

/**
 * {@see ChoosingQuality}, answered from what a test put in it.
 *
 * Remembers **which** of the three was called and with what. The port keeps
 * choosing apart from confirming, so a fake counting them together would let
 * a screen pass that confirmed a choice nobody was shown held.
 *
 * Not `readonly`: what was asked is written when the asking happens.
 */
final class AStackThatChoosesQuality implements ChoosingQuality
{
    private ?APresetToChoose $chosen = null;

    private ?AReviewedChoice $agreed = null;

    private ?WhatTheChoiceCameTo $afterAYes = null;

    /** @var HowAgreedWorkIsGoing<AFormatChoiceMade>|null */
    private ?HowAgreedWorkIsGoing $becomes = null;

    private int $readings = 0;

    private int $choices = 0;

    private int $yeses = 0;

    private function __construct(
        private readonly WhatWasFoundOfTheQuality $reading,
        private readonly WhatTheChoiceCameTo $answer,
    ) {}

    /** A stack with this in force, which answers every choice with what the test gives. */
    public static function with(TheQualityChosen $inForce, ?WhatTheChoiceCameTo $answer = null): self
    {
        return new self(WhatWasFoundOfTheQuality::found($inForce), $answer ?? WhatTheChoiceCameTo::inForce($inForce));
    }

    /** A stack the operator could not reach, for the reason given, whatever is asked. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatWasFoundOfTheQuality::met($why), WhatTheChoiceCameTo::met($why));
    }

    /** The choice last asked about, or nothing where none was. */
    public function chosen(): ?APresetToChoose
    {
        return $this->chosen;
    }

    /** The yes last given, or nothing where none was. */
    public function agreed(): ?AReviewedChoice
    {
        return $this->agreed;
    }

    /** How many times what is in force was read. */
    public function readings(): int
    {
        return $this->readings;
    }

    /** How many choices were asked about, yeses aside. */
    public function choices(): int
    {
        return $this->choices;
    }

    /** How many reviewed choices were agreed to. */
    public function yeses(): int
    {
        return $this->yeses;
    }

    #[Override]
    public function inForceOn(Stack $stack, Session $session): WhatWasFoundOfTheQuality
    {
        $this->readings++;

        return $this->reading;
    }

    #[Override]
    public function wouldBe(Stack $stack, Session $session, APresetToChoose $asked): WhatTheChoiceCameTo
    {
        $this->chosen = $asked;
        $this->choices++;

        return $this->answer;
    }

    #[Override]
    public function agreedTo(Stack $stack, Session $session, AReviewedChoice $agreed): WhatTheChoiceCameTo
    {
        $this->agreed = $agreed;
        $this->yeses++;

        return $this->afterAYes ?? $this->answer;
    }

    /** @return HowAgreedWorkIsGoing<AFormatChoiceMade> */
    #[Override]
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        return $this->becomes ?? HowAgreedWorkIsGoing::stillRunning();
    }

    /** The same stack, which answers a yes with this rather than with its review. */
    public function answeringAYesWith(WhatTheChoiceCameTo $came): self
    {
        $this->afterAYes = $came;

        return $this;
    }

    /**
     * The same stack, whose choice taken on as a job comes to this when it is asked after.
     *
     * @param HowAgreedWorkIsGoing<AFormatChoiceMade> $becomes
     */
    public function thenBecomes(HowAgreedWorkIsGoing $becomes): self
    {
        $this->becomes = $becomes;

        return $this;
    }
}
