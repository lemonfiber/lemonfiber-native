<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * A member's viewing history as a stack answered it, or what stood in the way.
 */
final readonly class WhatTheirHistorySays
{
    private function __construct(private WhatTheyWatched|Obstacle $answer) {}

    public static function said(WhatTheyWatched $said): self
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
     * @param Closure(WhatTheyWatched): TSaid $said
     * @param Closure(Obstacle): TMet         $met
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
