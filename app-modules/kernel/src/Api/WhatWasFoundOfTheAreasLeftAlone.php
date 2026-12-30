<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/** What asking a stack what it was told to leave alone came to: a list, or an obstacle. */
final readonly class WhatWasFoundOfTheAreasLeftAlone
{
    private function __construct(private TheAreasLeftAlone|Obstacle $answer) {}

    public static function listed(TheAreasLeftAlone $areas): self
    {
        return new self($areas);
    }

    public static function met(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * @template TListed of object
     * @template TMet of object
     *
     * @param  Closure(TheAreasLeftAlone): TListed  $listed
     * @param  Closure(Obstacle): TMet  $met
     * @return TListed|TMet
     */
    public function either(Closure $listed, Closure $met): object
    {
        return $this->answer instanceof Obstacle ? $met($this->answer) : $listed($this->answer);
    }
}
