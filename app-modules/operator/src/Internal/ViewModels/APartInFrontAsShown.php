<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** A part in front of a service an act started that could not be claimed, or whose holder could not be checked, flattened for a template. */
final readonly class APartInFrontAsShown
{
    /**
     * @param string $said    the catalogue key for what became of it: stopped again, still running, or left running unchecked
     * @param string $service the service it stands in front of
     * @param string $adapter the adapter asked, or empty where the stack named none
     * @param string $why     the stack's reason, in its words
     */
    public function __construct(
        public string $said,
        public string $service,
        public string $adapter,
        public string $why,
    ) {}
}
