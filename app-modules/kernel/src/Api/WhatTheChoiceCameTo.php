<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * What asking a stack to choose a quality came to, or the reason the asking did not complete.
 *
 * Four arms, because the stack answers a preset with the whole of what is in
 * force, a format for music with what its service made of it, and a format it
 * takes a while to carry to that service with the name of the job. The refused
 * arm says the asking did not complete, and deliberately not that the choice
 * was not made, for {@see WhatTheStackMadeOfIt}'s reason.
 */
final readonly class WhatTheChoiceCameTo
{
    private function __construct(private TheQualityChosen|AFormatChoiceMade|Job|Obstacle $answer) {}

    /** The stack answered with the quality in force. */
    public static function inForce(TheQualityChosen $chosen): self
    {
        return new self($chosen);
    }

    /** The stack answered with what choosing a format for music did. */
    public static function forMusic(AFormatChoiceMade $made): self
    {
        return new self($made);
    }

    /** The stack took the choice on as this job, and what it came to is asked after. */
    public static function underway(Job $job): self
    {
        return new self($job);
    }

    /** The asking did not complete, and this is what stood in the way. */
    public static function met(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TInForce of object
     * @template TMusic of object
     * @template TUnderway of object
     * @template TMet of object
     *
     * @param Closure(TheQualityChosen): TInForce $inForce
     * @param Closure(AFormatChoiceMade): TMusic  $forMusic
     * @param Closure(Job): TUnderway             $underway
     * @param Closure(Obstacle): TMet             $met
     *
     * @return TInForce|TMusic|TUnderway|TMet
     */
    public function either(Closure $inForce, Closure $forMusic, Closure $underway, Closure $met): object
    {
        return match (true) {
            $this->answer instanceof Obstacle => $met($this->answer),
            $this->answer instanceof Job => $underway($this->answer),
            $this->answer instanceof AFormatChoiceMade => $forMusic($this->answer),
            default => $inForce($this->answer),
        };
    }
}
