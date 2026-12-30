<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** A run of a service on its schedule that goes on after a stop until it ends by itself, with the command that ends it sooner. */
final readonly class ARunStillGoing
{
    private function __construct(private ServiceId $service, private string $endedWith) {}

    /** The service, and the command as the stack wrote it; a blank command is refused. */
    public static function of(ServiceId $service, string $endedWith): self
    {
        if (trim($endedWith) === '') {
            throw WhatFollowedSaysNothing::about('stop');
        }

        return new self($service, trim($endedWith));
    }

    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The command that ends it before it ends by itself. */
    public function endedWith(): string
    {
        return $this->endedWith;
    }
}
