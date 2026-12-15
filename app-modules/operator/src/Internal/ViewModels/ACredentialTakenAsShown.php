<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One credential an automation holds, as drawn: whose, whether it is taken, and why not.
 */
final readonly class ACredentialTakenAsShown
{
    public function __construct(public string $name, public bool $taken, public string $why) {}
}
