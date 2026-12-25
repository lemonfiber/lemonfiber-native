<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** A part in front of a service an act started, named by the service, the adapter asked where the stack named one, and the stack's reason. */
final readonly class APartInFront
{
    private function __construct(private ServiceId $service, private string $adapter, private string $why) {}

    /** As the stack said it; the adapter is `''` where it named none, and a blank reason is refused. */
    public static function said(ServiceId $service, string $adapter, string $why): self
    {
        if (trim($why) === '') {
            throw TheWiringSaysNothing::about('why');
        }

        return new self($service, trim($adapter), trim($why));
    }

    /** The service the part stands in front of. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The adapter asked, or `''` where the stack named none. */
    public function adapter(): string
    {
        return $this->adapter;
    }

    /** The stack's reason, in its words. */
    public function why(): string
    {
        return $this->why;
    }
}
