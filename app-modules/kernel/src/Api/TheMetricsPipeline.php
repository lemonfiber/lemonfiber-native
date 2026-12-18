<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The metrics pipeline, as the stack answers it: where it stands, its proof, whether this machine scrapes, each target, each dashboard and the renderer that draws them, and the store's size against the days it keeps.
 */
final readonly class TheMetricsPipeline
{
    private function __construct(
        private WhereTheMetricsStand $stands,
        private ItsProof $proof,
        private bool $hosted,
        private TheMetricsTargets $targets,
        private TheMetricsDashboards $dashboards,
        private WhoDrawsTheDashboards $renderer,
        private HowMuchTheMetricsHold $held,
        private bool $rehearsed,
    ) {}

    public static function reported(WhereTheMetricsStand $stands, ItsProof $proof, bool $hosted, TheMetricsTargets $targets, TheMetricsDashboards $dashboards, WhoDrawsTheDashboards $renderer, HowMuchTheMetricsHold $held, bool $rehearsed): self
    {
        return new self($stands, $proof, $hosted, $targets, $dashboards, $renderer, $held, $rehearsed);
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

    /** Whether the pipeline works, as its last proof found. */
    public function proof(): ItsProof
    {
        return $this->proof;
    }

    public function targets(): TheMetricsTargets
    {
        return $this->targets;
    }

    public function dashboards(): TheMetricsDashboards
    {
        return $this->dashboards;
    }

    public function renderer(): WhoDrawsTheDashboards
    {
        return $this->renderer;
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
