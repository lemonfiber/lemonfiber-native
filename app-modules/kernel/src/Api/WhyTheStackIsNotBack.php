<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** Why the stack is not as an update found it and what to do, in its words, or that it is. */
final readonly class WhyTheStackIsNotBack
{
    private function __construct(private string $why) {}

    /** As the stack wrote it; blank where it said nothing of it. */
    public static function said(string $why): self
    {
        return new self(trim($why));
    }

    /** The stack is as the update found it. */
    public static function itIs(): self
    {
        return new self('');
    }

    public function isBack(): bool
    {
        return $this->why === '';
    }

    public function why(): string
    {
        return $this->why;
    }
}
