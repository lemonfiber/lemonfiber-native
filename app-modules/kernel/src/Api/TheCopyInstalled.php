<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** The copy of a plugin that is installed where an update brings it to this release's copy, or none where the part still runs as the stack's own service. */
final readonly class TheCopyInstalled
{
    private function __construct(private string $version, private string $cameWith, private string $withdrawn, private TheVersionSteps $steps) {}

    /** None installed: the part still runs as the stack's own service. */
    public static function none(): self
    {
        return self::at('');
    }

    /** The version installed, or none where it is empty. */
    public static function at(string $version): self
    {
        return new self($version, '', '', TheVersionSteps::these());
    }

    /** The version installed, the lemonfiber release it came with and why it was withdrawn, each of the last two empty where the stack said nothing of it. */
    public static function known(string $version, string $cameWith, string $withdrawn): self
    {
        return new self($version, $cameWith, $withdrawn, TheVersionSteps::these());
    }

    /** The same copy, whose update moves these services to another version. */
    public function moving(TheVersionSteps $steps): self
    {
        return new self($this->version, $this->cameWith, $this->withdrawn, $steps);
    }

    /** Whether a copy is installed. */
    public function isInstalled(): bool
    {
        return $this->version !== '';
    }

    /** The version installed, or empty where none is. */
    public function version(): string
    {
        return $this->version;
    }

    /** The lemonfiber release it came with, or empty where the stack named none. */
    public function release(): string
    {
        return $this->cameWith;
    }

    /** Why it was withdrawn, in the stack's words, or empty where it was not. */
    public function whyWithdrawn(): string
    {
        return $this->withdrawn;
    }

    /** Each service the update moves to another version. */
    public function steps(): TheVersionSteps
    {
        return $this->steps;
    }
}
