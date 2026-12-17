<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where the metrics pipeline stands, as the stack answers it.
 */
enum WhereTheMetricsStand: string
{
    /** No service in the stack declares an exporter, so nothing is scraped. */
    case Unconfigured = 'unconfigured';

    /** Every target answered its last scrape with every series it declares. */
    case Healthy = 'healthy';

    /** A target is down or a series it declares is missing. */
    case Partial = 'partial';

    /** No sample is newer than two scrape intervals. */
    case Stale = 'stale';

    /** The store cannot be written, so nothing scraped is kept. */
    case UnconfiguredStore = 'unconfigured-store';

    /** The key for this state, on the metrics screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('metrics.state.%s', $this->value);
    }

    /** The key for what the operator can do about this state, on the metrics screen. */
    public function remedyOnTheScreen(): string
    {
        return sprintf('metrics.remedy.%s', $this->value);
    }
}
