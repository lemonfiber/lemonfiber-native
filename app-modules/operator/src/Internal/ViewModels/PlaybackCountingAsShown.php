<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** Counting what is played, flattened for a template; it names no member and no title. */
final readonly class PlaybackCountingAsShown
{
    /** @param list<ADayOfPlaybackAsShown> $days each day kept, oldest first */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public bool $hosted,
        public ?ItsProofAsShown $proof,
        public bool $stale,
        public AgoAsShown $lastHeard,
        public int $keepDays,
        public string $reportingSaid,
        public bool $backfillAsked,
        public bool $backfillDone,
        public AgoAsShown $horizon,
        public AgoAsShown $reached,
        public array $days,
    ) {}
}
