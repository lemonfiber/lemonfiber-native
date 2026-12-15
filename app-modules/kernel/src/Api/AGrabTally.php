<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A filter's grabs against its cap: how many inside the window now, the cap, and whether it holds at it.
 */
final readonly class AGrabTally
{
    private function __construct(private int $grabs, private AGrabCap $cap, private bool $capped) {}

    /** `$capped` where the watcher says the filter holds at its cap. */
    public static function of(int $grabs, AGrabCap $cap, bool $capped): self
    {
        return new self($grabs, $cap, $capped);
    }

    public function grabs(): int
    {
        return $this->grabs;
    }

    public function cap(): AGrabCap
    {
        return $this->cap;
    }

    public function holdsAtItsCap(): bool
    {
        return $this->capped;
    }
}
