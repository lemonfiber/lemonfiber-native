<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/**
 * The last cross-seed pass or the one running, as drawn: whether one ran, when it started, when it ended or that it runs, whether it was a dry run, and each indexer.
 */
final readonly class APassAsShown
{
    /** @param list<AnIndexerAskedAsShown> $indexers */
    public function __construct(public bool $ran, public AgoAsShown $started, public AgoAsShown $ended, public bool $running, public bool $dryRun, public array $indexers) {}
}
