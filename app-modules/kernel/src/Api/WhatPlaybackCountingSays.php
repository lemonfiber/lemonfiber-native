<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * Counting what is played as a stack answered it, or what stood in the way.
 */
final readonly class WhatPlaybackCountingSays
{
    private function __construct(private ThePlaybackCounted|Obstacle $answer) {}

    public static function said(ThePlaybackCounted $said): self
    {
        return new self($said);
    }

    public static function met(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * @template TSaid of object
     * @template TMet of object
     *
     * @param Closure(ThePlaybackCounted): TSaid $said
     * @param Closure(Obstacle): TMet            $met
     *
     * @return TSaid|TMet
     */
    public function either(Closure $said, Closure $met): object
    {
        return $this->answer instanceof Obstacle
            ? $met($this->answer)
            : $said($this->answer);
    }
}
