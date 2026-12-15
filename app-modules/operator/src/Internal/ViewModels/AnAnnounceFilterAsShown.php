<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/**
 * One announce filter, as drawn: where it stands, where it delivers, its grabs against its cap and the cap's window, and when it last matched.
 */
final readonly class AnAnnounceFilterAsShown
{
    public function __construct(
        public string $name,
        public string $stateSaid,
        public string $tone,
        public string $destination,
        public int $grabs,
        public ?int $cap,
        public string $windowSaid,
        public int $windowCount,
        public AgoAsShown $lastMatched,
    ) {}
}
