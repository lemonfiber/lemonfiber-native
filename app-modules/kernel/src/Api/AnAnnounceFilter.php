<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One announce filter: whether it is enabled, where it delivers, its grabs against its cap, whether it holds at its cap, whether it is silent, and when it last matched.
 */
final readonly class AnAnnounceFilter
{
    private function __construct(
        private string $name,
        private bool $enabled,
        private string $destination,
        private int $grabs,
        private AGrabCap $cap,
        private bool $capped,
        private bool $silent,
        private WhenItSays $lastMatched,
    ) {}

    /** The filter as the stack said it; `$cap` says none where it has none, and `$lastMatched` unsaid where it never matched. */
    public static function of(string $name, bool $enabled, string $destination, int $grabs, AGrabCap $cap, bool $capped, bool $silent, WhenItSays $lastMatched): self
    {
        return new self($name, $enabled, $destination, $grabs, $cap, $capped, $silent, $lastMatched);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /** The destination it delivers to, as the watcher names it. */
    public function destination(): string
    {
        return $this->destination;
    }

    /** The grabs inside the window now. */
    public function grabs(): int
    {
        return $this->grabs;
    }

    public function cap(): AGrabCap
    {
        return $this->cap;
    }

    /** Whether it holds at its cap, which is holding and not failing. */
    public function holdsAtItsCap(): bool
    {
        return $this->capped;
    }

    /** Whether it is enabled and matched nothing over the silence window. */
    public function isSilent(): bool
    {
        return $this->silent;
    }

    public function lastMatched(): WhenItSays
    {
        return $this->lastMatched;
    }
}
