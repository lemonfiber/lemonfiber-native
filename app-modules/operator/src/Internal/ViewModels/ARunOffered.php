<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Kernel\Api\WhatARunCovers;

/**
 * One run of checks Health offers, as the link that leads to it.
 */
final readonly class ARunOffered
{
    /**
     * @param string         $said       the catalogue key for the link's words
     * @param string|null    $familySaid the catalogue key for the family it runs, or null for every check
     * @param WhatARunCovers $covers     what the run covers, which the link leads to
     * @param string         $notOffered the catalogue key said in place of the link where the run cannot be offered, or empty
     */
    public function __construct(
        public string $said,
        public ?string $familySaid,
        public WhatARunCovers $covers,
        public string $notOffered = '',
    ) {}
}
