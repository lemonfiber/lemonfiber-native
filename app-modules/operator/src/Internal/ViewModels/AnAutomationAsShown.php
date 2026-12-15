<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Stacks\Api\AStacksScreen;

/**
 * One automation as the automations screen draws it, with whether it opens the quality sync and the screen detailing it, where one does.
 */
final readonly class AnAutomationAsShown
{
    public function __construct(public string $kindSaid, public string $name, public ItsProofAsShown $proof, public bool $opensTheSync, public ?AStacksScreen $detail) {}
}
