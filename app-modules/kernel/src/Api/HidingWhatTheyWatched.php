<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member hiding their viewing history or showing it again, as the action the core is asked by.
 */
enum HidingWhatTheyWatched: string implements AnAction
{
    case Hide = 'watched-hide';

    public function asked(): string
    {
        return $this->value;
    }
}
