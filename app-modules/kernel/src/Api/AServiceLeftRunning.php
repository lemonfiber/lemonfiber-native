<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** A service an act started, or a stop of a part it could not claim back, left running because it could not be stopped again, with the stack's reason. */
final readonly class AServiceLeftRunning
{
    private function __construct(private ServiceId $service, private string $because) {}

    /** As the stack said it; a blank reason is refused. */
    public static function said(ServiceId $service, string $because): self
    {
        if (trim($because) === '') {
            throw SettingSaysNothing::about('because');
        }

        return new self($service, trim($because));
    }

    /** The service still running. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** Why it could not be stopped again, in the stack's words. */
    public function because(): string
    {
        return $this->because;
    }
}
