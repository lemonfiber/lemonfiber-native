<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Kernel\Api\WhatAScreenIsAbout;

/**
 * One category of the room the stack offers as costing nothing, flattened for a template.
 */
final readonly class ACategoryAsShown
{
    /**
     * @param WhatAScreenIsAbout|null $about      the category, which giving it back opens on, or null where giving it back cannot be offered
     * @param string                  $aboutSaid  the catalogue key for what the category is
     * @param int<0, max>             $files      how many files it holds
     * @param string                  $notOffered the catalogue key said in place of giving it back where that cannot be offered, or empty
     */
    public function __construct(
        public ?WhatAScreenIsAbout $about,
        public string $aboutSaid,
        public ASizeAsShown $size,
        public int $files,
        public string $notOffered = '',
    ) {}
}
