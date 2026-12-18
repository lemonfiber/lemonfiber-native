<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Where one episode falls in its series: its season and its number in it.
 */
final readonly class WhereAnEpisodeFalls
{
    private function __construct(private int $season, private int $number) {}

    public static function at(int $season, int $number): self
    {
        return new self($season, $number);
    }

    public function season(): int
    {
        return $this->season;
    }

    public function number(): int
    {
        return $this->number;
    }
}
