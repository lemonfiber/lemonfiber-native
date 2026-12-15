<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What an announce watcher caught and did not grab: each match it held, and how many lines it could not parse.
 */
final readonly class WhatWasNotGrabbed
{
    private function __construct(private TheHeldMatches $held, private int $unparsed) {}

    public static function of(TheHeldMatches $held, int $unparsed): self
    {
        return new self($held, $unparsed);
    }

    public function held(): TheHeldMatches
    {
        return $this->held;
    }

    /** How many lines were recorded unparsed and skipped. */
    public function unparsed(): int
    {
        return $this->unparsed;
    }
}
