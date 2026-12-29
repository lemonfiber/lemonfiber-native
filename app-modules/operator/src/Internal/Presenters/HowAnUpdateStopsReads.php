<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\WhatAnUpdateStops;
use Modules\Operator\Internal\ViewModels\WhatAnUpdateStopsAsShown;

/**
 * Turns what an update stops into what its confirmation draws.
 */
final readonly class HowAnUpdateStopsReads
{
    /** Everything running stops while the backup is made. */
    public const string FOR_THE_BACKUP = 'updates.stops.for_the_backup';

    /** The services parts moving in place are of stop. */
    public const string FOR_A_MOVE = 'updates.stops.for_a_move';

    /** What it stops, or null where the stack named nothing. */
    public function of(WhatAnUpdateStops $stops): ?WhatAnUpdateStopsAsShown
    {
        $services = [];

        foreach ($stops->services() as $service) {
            $services[] = $service->named();
        }

        if ($services === []) {
            return null;
        }

        $answering = '';

        foreach ($stops->answering() as $proxy) {
            $answering = $proxy->named();
        }

        return new WhatAnUpdateStopsAsShown($stops->backsUp() ? self::FOR_THE_BACKUP : self::FOR_A_MOVE, $services, $answering);
    }
}
