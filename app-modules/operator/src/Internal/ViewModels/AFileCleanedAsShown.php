<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One file the last apply asked a curator to remove, and what that came to, flattened for a template. */
final readonly class AFileCleanedAsShown
{
    /** @param string $why why it was kept, in the stack's words; empty where it was not */
    public function __construct(
        public string $title,
        public string $path,
        public string $cameToSaid,
        public string $tone,
        public string $why,
    ) {}
}
