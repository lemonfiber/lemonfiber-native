<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** A service an act was to stop or start and could not, or that did not become healthy after it, with why. */
final readonly class AServiceNotMoved
{
    private function __construct(private ServiceId $service, private string $why) {}

    /** The service, and why in the stack's words; a blank reason is refused. */
    public static function because(ServiceId $service, string $why): self
    {
        if (trim($why) === '') {
            throw WhatFollowedSaysNothing::about('because');
        }

        return new self($service, trim($why));
    }

    public function service(): ServiceId
    {
        return $this->service;
    }

    public function why(): string
    {
        return $this->why;
    }
}
