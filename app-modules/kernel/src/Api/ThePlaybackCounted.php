<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Counting what is played, as the stack answers it: where it stands, its proof, how the recorder is heard, the backfill, how long it is kept and each day's totals, naming no member and no title.
 */
final readonly class ThePlaybackCounted
{
    private function __construct(
        private WherePlaybackCountingStands $stands,
        private ItsProof $proof,
        private HowTheRecorderIsHeard $heard,
        private HowFarTheBackfillCame $backfill,
        private int $keepDays,
        private TheDaysOfPlayback $days,
        private bool $rehearsed,
    ) {}

    public static function reported(
        WherePlaybackCountingStands $stands,
        ItsProof $proof,
        HowTheRecorderIsHeard $heard,
        HowFarTheBackfillCame $backfill,
        int $keepDays,
        TheDaysOfPlayback $days,
        bool $rehearsed,
    ): self {
        return new self($stands, $proof, $heard, $backfill, $keepDays, $days, $rehearsed);
    }

    public function stands(): WherePlaybackCountingStands
    {
        return $this->stands;
    }

    public function proof(): ItsProof
    {
        return $this->proof;
    }

    public function heard(): HowTheRecorderIsHeard
    {
        return $this->heard;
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

    public function days(): TheDaysOfPlayback
    {
        return $this->days;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
