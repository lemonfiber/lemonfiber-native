<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Operator\Internal\ViewModels\AFileCleanedAsShown;

/** The last apply of a cleanup plan, on its way into the screen's reading. */
final readonly class TheApplyAsDone
{
    /** @param list<AFileCleanedAsShown> $files */
    public function __construct(public AgoAsShown $at, public array $files) {}
}
