<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One proof a plugin owes, by its title and the service it asks, or by its id where no declared proof gives them. */
final readonly class AProofOwedAsShown
{
    /**
     * @param string $title   what it establishes, or its id where no declared proof gives a title
     * @param string $service the service it asks, or empty where no declared proof names one
     */
    public function __construct(
        public string $title,
        public string $service,
    ) {}
}
