<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/**
 * The words an automation's read tags a credential with: taken, or not taken under the word its envelope gives that.
 */
enum HowACredentialWasTaken: string
{
    case Accepted = 'accepted';

    case Refused = 'refused';

    case Halted = 'halted';
}
