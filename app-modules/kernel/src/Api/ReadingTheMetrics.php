<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack how its metrics pipeline stands.
 */
interface ReadingTheMetrics
{
    /** Ask a stack where its metrics pipeline stands, or come away with a reason. */
    public function metrics(Stack $stack, Session $session): WhatTheMetricsSay;
}
