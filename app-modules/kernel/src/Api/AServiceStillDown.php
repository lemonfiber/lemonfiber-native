<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** A service an update stopped for its backup and did not start again, with why, in the stack's words. */
final readonly class AServiceStillDown
{
    private function __construct(private ServiceId $service, private string $why) {}

    /** The service, and why it did not start again. */
    public static function because(ServiceId $service, string $why): self
    {
        return new self($service, $why);
    }

    /** The service. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** Why it did not start again, in the stack's words. */
    public function why(): string
    {
        return $this->why;
    }
}
