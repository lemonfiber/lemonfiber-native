<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/** The walk a stack has on offer, or what stood in the way of asking. */
final readonly class WhatTheStackWouldWalk
{
    private function __construct(private TheWalkOnOffer|Obstacle $answer) {}

    public static function told(TheWalkOnOffer $offer): self
    {
        return new self($offer);
    }

    public static function refused(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * @template TTold of object
     * @template TRefused of object
     *
     * @param Closure(TheWalkOnOffer): TTold $told
     * @param Closure(Obstacle): TRefused    $refused
     *
     * @return TTold|TRefused
     */
    public function either(Closure $told, Closure $refused): object
    {
        return $this->answer instanceof Obstacle ? $refused($this->answer) : $told($this->answer);
    }
}
