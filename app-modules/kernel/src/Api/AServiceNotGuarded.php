<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** A service outside the forms a guard watched that still has the lost data location mounted, with the command that stops it. */
final readonly class AServiceNotGuarded
{
    private function __construct(private ServiceId $service, private TheCommandLine $stops) {}

    /** The service, and the command that stops it. */
    public static function stoppedBy(ServiceId $service, TheCommandLine $stops): self
    {
        return new self($service, $stops);
    }

    /** The service, left running. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The command that stops it. */
    public function stops(): TheCommandLine
    {
        return $this->stops;
    }
}
