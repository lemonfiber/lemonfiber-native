<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member's own viewing history, as the stack answers it: whether it is kept, where it begins, and each play, newest first.
 */
final readonly class WhatTheyWatched
{
    private function __construct(
        private HowTheirHistoryIsKept $kept,
        private WhenItSays $begins,
        private ThePlaysTheyWatched $plays,
        private bool $rehearsed,
    ) {}

    public static function answered(HowTheirHistoryIsKept $kept, WhenItSays $begins, ThePlaysTheyWatched $plays, bool $rehearsed): self
    {
        return new self($kept, $begins, $plays, $rehearsed);
    }

    public function kept(): HowTheirHistoryIsKept
    {
        return $this->kept;
    }

    /** Where the record's history begins, where anything has been recorded. */
    public function begins(): WhenItSays
    {
        return $this->begins;
    }

    public function plays(): ThePlaysTheyWatched
    {
        return $this->plays;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
