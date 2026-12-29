<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** One moment on record of how somebody gets in. */
final readonly class AMomentOfTheirWayIn
{
    private function __construct(private WhatHappenedToTheirWayIn $what, private Instant $at) {}

    public static function of(WhatHappenedToTheirWayIn $what, Instant $at): self
    {
        return new self($what, $at);
    }

    public function what(): WhatHappenedToTheirWayIn
    {
        return $this->what;
    }

    public function at(): Instant
    {
        return $this->at;
    }
}
