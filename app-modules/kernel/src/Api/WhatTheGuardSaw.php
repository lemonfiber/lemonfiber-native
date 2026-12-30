<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What a guard did once it saw the data location go.
 *
 * The forms it watched, whether stopping them worked, each service it stopped,
 * each it could not, each outside those forms that still writes where the
 * drive was, and why it ended. *Whether it worked* is the part worth reading
 * twice: a guard that saw the drive go and could not stop the services has
 * protected nothing, and nothing here lets that read as a guard that did.
 */
final readonly class WhatTheGuardSaw
{
    private function __construct(
        private Forms $forms,
        private bool $stopped,
        private string $reason,
        private Services $services,
        private TheServicesLeftRunning $unstopped,
        private TheServicesNotGuarded $outside,
    ) {}

    /** The forms it was guarding, whether stopping them worked, and why it ended, as the stack said. */
    public static function of(Forms $forms, bool $stopped, string $reason): self
    {
        return new self($forms, $stopped, $reason, Services::none(), TheServicesLeftRunning::these(), TheServicesNotGuarded::these());
    }

    /** The same, naming each service it stopped, each it could not, and each outside its forms that still has the lost location. */
    public function naming(Services $services, TheServicesLeftRunning $unstopped, TheServicesNotGuarded $outside): self
    {
        return new self($this->forms, $this->stopped, $this->reason, $services, $unstopped, $outside);
    }

    /** The forms it was guarding, which it set out to stop. */
    public function forms(): Forms
    {
        return $this->forms;
    }

    /** Whether stopping them worked: the stack says it did, and names none it could not stop. */
    public function stoppedThem(): bool
    {
        return $this->stopped && $this->unstopped->count() === 0;
    }

    /** Why it ended, in the stack's words. */
    public function reason(): string
    {
        return $this->reason;
    }

    /** Each service it stopped. */
    public function services(): Services
    {
        return $this->services;
    }

    /** Each service it could not stop, with why. */
    public function unstopped(): TheServicesLeftRunning
    {
        return $this->unstopped;
    }

    /** Each service outside its forms that was left running with the lost location mounted. */
    public function outside(): TheServicesNotGuarded
    {
        return $this->outside;
    }
}
