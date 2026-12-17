<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The metrics pipeline, flattened for a template. */
final readonly class TheMetricsAsShown
{
    /** @param list<AMetricsTargetAsShown> $targets each service in the stack, scraped or unmonitored */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public string $remedy,
        public bool $hosted,
        public array $targets,
        public int $keepDays,
        public ?ASizeAsShown $held,
        public ?ASizeAsShown $projected,
    ) {}
}
