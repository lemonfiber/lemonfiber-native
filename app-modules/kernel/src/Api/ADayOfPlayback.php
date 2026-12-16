<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One day kept, with its totals, naming no member and no title.
 */
final readonly class ADayOfPlayback
{
    private function __construct(private string $day, private int $plays, private int $seconds) {}

    public static function of(string $day, int $plays, int $seconds): self
    {
        return new self($day, $plays, $seconds);
    }

    /** The day, as the stack writes it. */
    public function day(): string
    {
        return $this->day;
    }

    public function plays(): int
    {
        return $this->plays;
    }

    /** How long was watched that day, in seconds. */
    public function seconds(): int
    {
        return $this->seconds;
    }
}
