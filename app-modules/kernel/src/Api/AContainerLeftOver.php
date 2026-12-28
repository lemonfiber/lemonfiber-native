<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** A container of a service the stack no longer has, which lemonfiber leaves alone, with the command that removes it. */
final readonly class AContainerLeftOver
{
    private function __construct(private string $service, private string $removedWith, private bool $cutOff) {}

    /** The service it ran, and the command that removes it, as the stack wrote it. */
    public static function of(string $service, string $removedWith): self
    {
        return new self($service, $removedWith, cutOff: false);
    }

    /** The same container, which lost the network it ran on. */
    public function withoutItsNetwork(): self
    {
        return new self($this->service, $this->removedWith, cutOff: true);
    }

    /** The service it ran. */
    public function service(): string
    {
        return $this->service;
    }

    /** The command that removes it. */
    public function removedWith(): string
    {
        return $this->removedWith;
    }

    /** Whether it lost the network it ran on. */
    public function lostItsNetwork(): bool
    {
        return $this->cutOff;
    }
}
