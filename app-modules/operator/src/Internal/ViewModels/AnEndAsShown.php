<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What ending a grant leaves with the plugin, flattened for a template: whether it may still hold the credential, and the command that takes that copy back.
 */
final readonly class AnEndAsShown
{
    /**
     * @param bool   $mayStillHold whether the plugin may still hold the credential
     * @param string $rotate       the command that replaces it at the terminal, or empty where the stack named none
     */
    public function __construct(
        public bool $mayStillHold,
        public string $rotate,
    ) {}
}
