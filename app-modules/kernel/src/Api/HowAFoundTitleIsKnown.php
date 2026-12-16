<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether the core holds a title a member found as itself, or put it together from what the search found.
 */
enum HowAFoundTitleIsKnown: string
{
    /** Held as itself. */
    case Itself = 'itself';

    /** Put together from what the search found, so what it is called and where it stands are only as complete as the search. */
    case Approximately = 'approximate';

    /** The catalogue key for what the title is, said with how it is known. */
    public function saidToTheMember(): string
    {
        return sprintf('household.search.known.%s', $this->value);
    }
}
