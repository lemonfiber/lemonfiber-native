<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Whether a service takes the credential an automation holds for it, and why not where it does not.
 */
final readonly class HowACredentialStands
{
    private function __construct(private bool $taken, private string $why) {}

    public static function taken(): self
    {
        return new self(taken: true, why: '');
    }

    /** It is not taken, for the reason the tool gave. */
    public static function refused(string $why): self
    {
        return new self(taken: false, why: trim($why));
    }

    public function isTaken(): bool
    {
        return $this->taken;
    }

    /** Why it is not taken; empty where it is. */
    public function why(): string
    {
        return $this->why;
    }
}
