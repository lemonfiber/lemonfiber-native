<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The metrics pipeline, flattened for a template. */
final readonly class TheMetricsAsShown
{
    /**
     * @param ?ItsProofAsShown               $proof      whether the pipeline works, as its last proof found; none where it was not read
     * @param list<AMetricsTargetAsShown>    $targets    each service in the stack, scraped or unmonitored
     * @param list<AMetricsDashboardAsShown> $dashboards each dashboard generated from the stack
     * @param WhoDrawsTheDashboardsAsShown   $renderer   the renderer that draws them
     */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public string $remedy,
        public ?ItsProofAsShown $proof,
        public bool $hosted,
        public array $targets,
        public array $dashboards,
        public WhoDrawsTheDashboardsAsShown $renderer,
        public int $keepDays,
        public ?ASizeAsShown $held,
        public ?ASizeAsShown $projected,
    ) {}
}
