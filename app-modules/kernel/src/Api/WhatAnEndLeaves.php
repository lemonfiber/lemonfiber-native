<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What ending a grant leaves with the plugin: whether it may still hold the credential, and the command that replaces it and takes that copy back.
 *
 * Ending a grant stops handing the credential over; a copy the plugin kept is
 * taken back only by rotating the credential at the terminal.
 */
final readonly class WhatAnEndLeaves
{
    private function __construct(private bool $held, private string $rotate) {}

    /** As the stack said it: whether the plugin may still hold it, and the command that rotates it. */
    public static function said(bool $held, string $rotate): self
    {
        return new self($held, trim($rotate));
    }

    /** Nothing is left behind, as a grant given ends nothing. */
    public static function nothing(): self
    {
        return new self(held: false, rotate: '');
    }

    /** Whether the plugin may still hold the credential. */
    public function mayStillHold(): bool
    {
        return $this->held;
    }

    /** The command that replaces the credential, taking back any copy the plugin kept; blank where the stack named none. */
    public function rotate(): string
    {
        return $this->rotate;
    }
}
