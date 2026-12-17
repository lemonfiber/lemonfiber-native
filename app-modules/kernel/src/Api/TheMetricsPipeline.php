<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The metrics pipeline, as the stack answers it: where it stands, whether this machine scrapes, each target, and the store's size against the days it keeps.
 */
final readonly class TheMetricsPipeline
{
    private function __construct(
        private WhereTheMetricsStand $stands,
        private bool $hosted,
        private TheMetricsTargets $targets,
        private HowMuchTheMetricsHold $held,
        private bool $rehearsed,
    ) {}

    public static function reported(WhereTheMetricsStand $stands, bool $hosted, TheMetricsTargets $targets, HowMuchTheMetricsHold $held, bool $rehearsed): self
    {
        return new self($stands, $hosted, $targets, $held, $rehearsed);
    }

    public function stands(): WhereTheMetricsStand
    {
        return $this->stands;
    }

    /** Whether this machine runs the scraper. */
    public function isHosted(): bool
    {
        return $this->hosted;
    }

    public function targets(): TheMetricsTargets
    {
        return $this->targets;
    }

    public function held(): HowMuchTheMetricsHold
    {
        return $this->held;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
