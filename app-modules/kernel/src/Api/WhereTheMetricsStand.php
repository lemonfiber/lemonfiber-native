<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where the metrics pipeline stands, as the stack answers it.
 */
enum WhereTheMetricsStand: string implements AWordFromTheStack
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

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the metrics screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unconfigured, self::Healthy, self::Partial, self::Stale, self::UnconfiguredStore => sprintf('metrics.state.%s', $this->value),
        };
    }

    /** The key for what the operator can do about this state, on the metrics screen. */
    public function remedyOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unconfigured, self::Healthy, self::Partial, self::Stale, self::UnconfiguredStore => sprintf('metrics.remedy.%s', $this->value),
        };
    }
}
