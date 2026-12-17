<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** One service the metrics pipeline holds, flattened for a template. */
final readonly class AMetricsTargetAsShown
{
    /**
     * @param list<string> $missing each series it declares that its last scrape did not hold
     * @param string       $why     why its last scrape failed, in the stack's words; empty where it did not
     */
    public function __construct(
        public string $service,
        public string $stateSaid,
        public string $tone,
        public bool $down,
        public AgoAsShown $lastScrape,
        public array $missing,
        public int $dropped,
        public string $why,
    ) {}
}
