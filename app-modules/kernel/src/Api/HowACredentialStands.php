<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Whether a service takes the credential an automation holds for it, and why not where it does not, or a word this app has no word for.
 */
final readonly class HowACredentialStands
{
    private function __construct(private bool $taken, private string $why, private bool $named = true) {}

    public static function taken(): self
    {
        return new self(taken: true, why: '');
    }

    /** It is not taken, for the reason the tool gave. */
    public static function refused(string $why): self
    {
        return new self(taken: false, why: trim($why));
    }

    /** The stack says whether it is taken in a word this app has no word for. */
    public static function something(): self
    {
        return new self(taken: false, why: '', named: false);
    }

    /** Whether the stack says whether it is taken in a word this app has no word for. */
    public function isSaidInSomethingElse(): bool
    {
        return ! $this->named;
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
