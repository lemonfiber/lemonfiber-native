<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * Library cleanup as a stack answered it, or what stood in the way.
 */
final readonly class WhatCleanupSays
{
    private function __construct(private TheCleanup|Obstacle $answer) {}

    public static function said(TheCleanup $said): self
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
     * @param Closure(TheCleanup): TSaid $said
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
