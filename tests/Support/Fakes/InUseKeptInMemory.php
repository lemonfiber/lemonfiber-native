<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Connection\Internal\InUseKept;

/**
 * When the app last said on each stack that it is in use, kept in memory, for a test to arrange and read.
 */
final class InUseKeptInMemory implements InUseKept
{
    use KeepsOneRowAStackInMemory;
}
