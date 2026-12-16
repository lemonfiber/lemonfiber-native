<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * How far filling in what was played before the recorder heard it has come.
 */
final readonly class HowFarTheBackfillCame
{
    private function __construct(
        private bool $asked,
        private bool $done,
        private WhetherTheServerKeepsPlays $reporting,
        private WhenItSays $horizon,
        private WhenItSays $reached,
    ) {}

    public static function of(bool $asked, bool $done, WhetherTheServerKeepsPlays $reporting, WhenItSays $horizon, WhenItSays $reached): self
    {
        return new self($asked, $done, $reporting, $horizon, $reached);
    }

    /** Whether the operator asked for it. */
    public function wasAsked(): bool
    {
        return $this->asked;
    }

    /** Whether it has reached the newest play the server reports. */
    public function isDone(): bool
    {
        return $this->done;
    }

    public function reporting(): WhetherTheServerKeepsPlays
    {
        return $this->reporting;
    }

    /** The oldest play the server reports, where it said. */
    public function horizon(): WhenItSays
    {
        return $this->horizon;
    }

    /** The newest play filled in so far, where one has been. */
    public function reached(): WhenItSays
    {
        return $this->reached;
    }
}
