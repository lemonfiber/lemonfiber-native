<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Every running service an update of the stack stops and starts again, whether that is for its backup, and which of them answers at the household's names.
 */
final readonly class WhatAnUpdateStops
{
    private function __construct(private Services $services, private Services $answering, private bool $forABackup) {}

    /** Nothing stops. */
    public static function nothing(): self
    {
        return new self(Services::none(), Services::none(), forABackup: false);
    }

    /** These stop, and of them these answer at the household's names. */
    public static function these(Services $services, Services $answering): self
    {
        return new self($services, $answering, forABackup: false);
    }

    /** The same, stopping for a backup of the stack. */
    public function forABackup(): self
    {
        return new self($this->services, $this->answering, forABackup: true);
    }

    /** The ones among these alone, with no backup. */
    public function onlyOf(Services $services): self
    {
        return new self($this->services->among($services), $this->answering->among($services), forABackup: false);
    }

    /** The services, in the stack's order. */
    public function services(): Services
    {
        return $this->services;
    }

    /** The one of them that answers at the household's names, or none. */
    public function answering(): Services
    {
        return $this->answering;
    }

    /** Whether everything running stops while a backup is made. */
    public function backsUp(): bool
    {
        return $this->forABackup;
    }
}
