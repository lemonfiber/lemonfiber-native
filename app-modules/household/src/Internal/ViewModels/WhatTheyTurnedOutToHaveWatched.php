<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\Obstacle;

/** A member's own viewing history, flattened for a template, or why it could not be shown. */
final readonly class WhatTheyTurnedOutToHaveWatched
{
    /** @param list<APlayAsShown> $plays newest first */
    private function __construct(
        public bool $isSignedIn,
        public ?HowTheirHistoryIsKept $kept,
        public HowLongAgoAsShown $begins,
        public array $plays,
        public ?WhatStoppedAMember $stopped = null,
    ) {}

    /**
     * The stack answered.
     *
     * @param list<APlayAsShown> $plays
     */
    public static function these(HowTheirHistoryIsKept $kept, HowLongAgoAsShown $begins, array $plays): self
    {
        return new self(isSignedIn: true, kept: $kept, begins: $begins, plays: $plays);
    }

    /** This device no longer holds a session for that stack. */
    public static function theSessionEnded(): self
    {
        return new self(isSignedIn: false, kept: null, begins: new HowLongAgoAsShown('', 0), plays: []);
    }

    /** Something stood in the way, and this is what the member met. */
    public static function somethingStopped(Obstacle $why): self
    {
        return $why->meansWeAreSignedOut()
            ? self::theSessionEnded()
            : new self(isSignedIn: true, kept: null, begins: new HowLongAgoAsShown('', 0), plays: [], stopped: WhatStoppedAMember::by($why));
    }

    /** Whether the screen has its own content to draw. */
    public function cameBack(): bool
    {
        return $this->isSignedIn && $this->kept instanceof HowTheirHistoryIsKept;
    }

    /** Whether it is kept and shown, so what they watched is drawn and hiding it is offered. */
    public function isKept(): bool
    {
        return $this->kept === HowTheirHistoryIsKept::Kept;
    }

    /** Whether they hid it, so showing it again is offered. */
    public function isHidden(): bool
    {
        return $this->kept === HowTheirHistoryIsKept::Hidden;
    }

    /** Whether it is turned off, so the screen says so. */
    public function isOff(): bool
    {
        return $this->kept === HowTheirHistoryIsKept::Off;
    }
}
