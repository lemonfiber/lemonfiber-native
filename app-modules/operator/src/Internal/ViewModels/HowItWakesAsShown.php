<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** How a command that wakes on a rhythm has been waking, as the lines a screen draws. */
final readonly class HowItWakesAsShown
{
    /**
     * @param bool       $isLate    whether the stack says it is late, which is said before anything else about the command
     * @param string     $said      the key for whether it wakes on time, or empty where the stack says nothing of it
     * @param string     $lastSaid  the key for when it last did its work, taking `:ago`, or that it never did
     * @param AgoAsShown $last      how long ago that was, or saying nothing where it never did
     * @param string     $missedWhy why its last try came to nothing, in the stack's words, or empty where none did
     * @param AgoAsShown $missed    how long ago that try was, or saying nothing where none did
     */
    public function __construct(
        public bool $isLate,
        public string $said,
        public string $lastSaid,
        public AgoAsShown $last,
        public string $missedWhy,
        public AgoAsShown $missed,
    ) {}

    /** A command the stack says nothing of it for. */
    public static function saysNothing(): self
    {
        return new self(isLate: false, said: '', lastSaid: '', last: AgoAsShown::saysNothing(), missedWhy: '', missed: AgoAsShown::saysNothing());
    }
}
