<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One credential an automation holds, as drawn: whose, whether it is taken, and why not.
 */
final readonly class ACredentialTakenAsShown
{
    /**
     * @param string $something  the key said in place of whether it is taken, where the stack says that in a word this app has no word for; blank otherwise
     * @param string $notOffered the key said in place of an act whether it is taken decides, where that is such a word; blank otherwise
     */
    public function __construct(public string $name, public bool $taken, public string $why, public string $something = '', public string $notOffered = '') {}
}
