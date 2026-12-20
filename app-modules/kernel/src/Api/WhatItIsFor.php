<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What a setting, or one of its choices, is for, as the stack wrote it, or nothing where it says nothing.
 *
 * Carried as the stack wrote it and drawn as text alone: no markup is read in
 * it and no address in it is made a link.
 */
final readonly class WhatItIsFor
{
    private function __construct(private string $said) {}

    /** As the stack wrote it, the spaces around it left off; blank says nothing. */
    public static function said(string $said): self
    {
        return new self(trim($said));
    }

    /** Where the stack says nothing. */
    public static function nothing(): self
    {
        return new self('');
    }

    /** The words, or blank where the stack says nothing. */
    public function shown(): string
    {
        return $this->said;
    }
}
