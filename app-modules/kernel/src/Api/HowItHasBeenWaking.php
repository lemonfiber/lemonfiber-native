<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** How a command that wakes on a rhythm has been waking: whether on time, when it last did its work, and the last try that came to nothing. */
final readonly class HowItHasBeenWaking
{
    private function __construct(
        private HowItWakes $state,
        private WhenItSays $lastCompleted,
        private WhenItSays $missedAt,
        private string $missedWhy,
    ) {}

    /** The state the stack gave, and when it last did its work, or unsaid where it never did. */
    public static function told(HowItWakes $state, WhenItSays $lastCompleted): self
    {
        return new self($state, $lastCompleted, WhenItSays::unsaid(), '');
    }

    /** The same, whose last try came to nothing then, for this reason in the stack's words. */
    public static function comingToNothing(self $waking, Instant $at, string $why): self
    {
        return new self($waking->state, $waking->lastCompleted, WhenItSays::at($at), $why);
    }

    /** Whether it wakes on time. */
    public function state(): HowItWakes
    {
        return $this->state;
    }

    /** When it last did its work. */
    public function lastCompleted(): WhenItSays
    {
        return $this->lastCompleted;
    }

    /** When its last try came to nothing, or unsaid where none did since it last did its work. */
    public function missedAt(): WhenItSays
    {
        return $this->missedAt;
    }

    /** Why that try came to nothing, or empty where none did. */
    public function missedWhy(): string
    {
        return $this->missedWhy;
    }
}
