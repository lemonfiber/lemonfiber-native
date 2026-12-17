<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ReadingTheMetrics;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatTheMetricsSay;

/**
 * A stack whose metrics pipeline stands as a test says, counting each time it is asked.
 */
final class AStackThatGathersMetrics implements ReadingTheMetrics
{
    private int $asked = 0;

    private function __construct(private readonly WhatTheMetricsSay $answer) {}

    /** A stack whose metrics pipeline answers this. */
    public static function with(TheMetricsPipeline $said): self
    {
        return new self(WhatTheMetricsSay::said($said));
    }

    /** A stack the operator could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatTheMetricsSay::met($why));
    }

    /** How many times it was asked. */
    public function asked(): int
    {
        return $this->asked;
    }

    public function metrics(Stack $stack, Session $session): WhatTheMetricsSay
    {
        $this->asked++;

        return $this->answer;
    }
}
