<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the cross-seeding screen asks a stack to do.
 */
enum SearchingForCrossSeeds: string implements AnAction
{
    /** Start a pass, as a dry run or adding what it matches. */
    case Search = 'cross-seed-search';

    /** Run the wiring proof. */
    case Prove = 'cross-seed-prove';

    public function asked(): string
    {
        return $this->value;
    }
}
