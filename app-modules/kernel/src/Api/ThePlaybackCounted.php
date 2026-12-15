<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Counting what is played, as the stack answers it: where it stands, its proof, the backfill, how long it is kept and each day's totals, naming no member and no title.
 */
final readonly class ThePlaybackCounted
{
    private function __construct(
        private WherePlaybackCountingStands $stands,
        private bool $hosted,
        private ItsProof $proof,
        private HowFarTheBackfillCame $backfill,
        private int $keepDays,
        private WhenItSays $lastHeard,
        private bool $stale,
        private TheDaysOfPlayback $days,
        private bool $rehearsed,
    ) {}

    public static function reported(
        WherePlaybackCountingStands $stands,
        bool $hosted,
        ItsProof $proof,
        HowFarTheBackfillCame $backfill,
        int $keepDays,
        WhenItSays $lastHeard,
        bool $stale,
        TheDaysOfPlayback $days,
        bool $rehearsed,
    ): self {
        return new self($stands, $hosted, $proof, $backfill, $keepDays, $lastHeard, $stale, $days, $rehearsed);
    }

    public function stands(): WherePlaybackCountingStands
    {
        return $this->stands;
    }

    /** Whether this machine runs the recorder. */
    public function isHosted(): bool
    {
        return $this->hosted;
    }

    public function proof(): ItsProof
    {
        return $this->proof;
    }

    public function backfill(): HowFarTheBackfillCame
    {
        return $this->backfill;
    }

    /** How many days are kept. */
    public function keepDays(): int
    {
        return $this->keepDays;
    }

    /** When a session was last heard, where one has been. */
    public function lastHeard(): WhenItSays
    {
        return $this->lastHeard;
    }

    /** Whether the figures are the last known while the media server does not answer. */
    public function isStale(): bool
    {
        return $this->stale;
    }

    public function days(): TheDaysOfPlayback
    {
        return $this->days;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
