<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The metrics store's size: the days it keeps, the bytes it holds, and the bytes it is projected to hold.
 */
final readonly class HowMuchTheMetricsHold
{
    private function __construct(private int $keepDays, private int $bytes, private int $projectedBytes) {}

    public static function of(int $keepDays, int $bytes, int $projectedBytes): self
    {
        return new self($keepDays, $bytes, $projectedBytes);
    }

    /** How many days are kept. */
    public function keepDays(): int
    {
        return $this->keepDays;
    }

    /** The bytes the store holds. */
    public function bytes(): int
    {
        return $this->bytes;
    }

    /** The bytes a day over the last seven days, over the days kept. */
    public function projectedBytes(): int
    {
        return $this->projectedBytes;
    }
}
