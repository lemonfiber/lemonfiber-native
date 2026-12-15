<?php

declare(strict_types=1);

namespace Modules\Connection\Internal\Store;

use Illuminate\Database\ConnectionInterface;
use Modules\Connection\Internal\InUseKept;

/**
 * When the app last said on each stack that it is in use, in the phone's own database.
 */
final readonly class InUseInTheDatabase implements InUseKept
{
    use KeepsOneRowAStack;

    public const string TABLE = 'connection_in_use_kept';

    public function __construct(protected ConnectionInterface $database) {}
}
