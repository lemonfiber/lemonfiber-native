<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\WhatALineIsAbout;
use Modules\Kernel\Api\WhatToDoWithTheDownloads;
use Modules\Stacks\Api\AStacksScreen;

/**
 * A word the second segment of a screen's path can carry.
 *
 * Most name something free, a service, a title or a download, and any name
 * reaches the stack. Pausing names one of two directions, a run names whole
 * seconds since the epoch and giving back names a category, and a word outside
 * them is refused before the stack is asked anything.
 */
final readonly class WhatAScreenIsOpenedOn
{
    private const string A_SERVICE = 'gluetun';

    private const string A_RUN = '1790150000';

    public static function at(AStacksScreen $at): string
    {
        $words = [
            AStacksScreen::Downloads->name => WhatToDoWithTheDownloads::Pause->value,
            AStacksScreen::RunBack->name => self::A_RUN,
            AStacksScreen::GiveBack->name => WhatALineIsAbout::Orphaned->value,
        ];

        return $words[$at->name] ?? self::A_SERVICE;
    }
}
