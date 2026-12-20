<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One thing a service held back waits for, flattened for a template, never with its value. */
final readonly class AWantAsShown
{
    /**
     * @param ALineToSay $said        what it waits for
     * @param string     $description what the setting waited for is for, as the stack wrote it, blank where it says nothing or it is not a setting
     */
    public function __construct(
        public ALineToSay $said,
        public string $description,
    ) {}
}
