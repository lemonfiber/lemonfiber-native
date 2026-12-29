<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

/** One service whose own files lie in what lemonfiber keeps, and so go with it, with where they are. */
final readonly class AServicesOwnFiles
{
    /** @param list<string> $at */
    private function __construct(private ServiceId $service, private array $at) {}

    public static function of(ServiceId $service, string ...$at): self
    {
        return new self($service, array_values($at));
    }

    public function service(): ServiceId
    {
        return $this->service;
    }

    /** @return list<string> */
    public function at(): array
    {
        return $this->at;
    }
}
