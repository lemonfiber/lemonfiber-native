<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** One download client a stop would stop that did not say what it is downloading, and why. */
final readonly class AClientThatDidNotSay
{
    private function __construct(public ServiceId $service, public WhyAClientDidNotSay $why) {}

    public static function because(ServiceId $service, WhyAClientDidNotSay $why): self
    {
        return new self($service, $why);
    }
}
