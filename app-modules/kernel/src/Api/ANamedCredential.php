<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One service an automation holds a credential for, by the name the tool gives it, and whether it takes it.
 */
final readonly class ANamedCredential
{
    private function __construct(private string $name, private HowACredentialStands $stands) {}

    public static function of(string $name, HowACredentialStands $stands): self
    {
        return new self($name, $stands);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function stands(): HowACredentialStands
    {
        return $this->stands;
    }
}
