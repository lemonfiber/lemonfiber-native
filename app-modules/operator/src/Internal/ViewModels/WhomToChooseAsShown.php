<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One member a choice can be made for, as the operator reads them.
 */
final readonly class WhomToChooseAsShown
{
    /**
     * @param string $name    the name their account is held under
     * @param bool   $claimed whether somebody has claimed the account
     */
    public function __construct(
        public string $name,
        public bool $claimed,
    ) {}
}
