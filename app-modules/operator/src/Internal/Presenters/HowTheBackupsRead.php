<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\TheBackupsThatStay;
use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\TheBackupsAsShown;

/** The directory a stack's backups lie in, as an operator reads it. */
final readonly class HowTheBackupsRead
{
    /** What to draw of them, or null where the stack said nothing. */
    public function this(TheBackupsThatStay $backups): ?TheBackupsAsShown
    {
        if (! $backups->areSaid()) {
            return null;
        }

        $big = HowBig::of($backups->bytes());

        return new TheBackupsAsShown(
            where: $backups->where(),
            archives: $backups->archives(),
            size: new ASizeAsShown(figure: $big->figure, unit: $big->said),
            newest: $backups->newest(),
            byHand: $backups->byHand(),
        );
    }
}
