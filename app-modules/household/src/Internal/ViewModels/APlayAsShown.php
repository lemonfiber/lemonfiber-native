<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

/** One thing a member watched, flattened for a template: what it is, how long ago they started it, and how far through they got. */
final readonly class APlayAsShown
{
    /**
     * @param string             $title  what it is called: an episode's own name where it is one
     * @param string             $series the series an episode belongs to, or empty
     * @param ALineAsShown       $named  an episode's title, with where it falls in its series as far as the server says
     */
    public function __construct(
        public string $title,
        public string $series,
        public ALineAsShown $named,
        public HowLongAgoAsShown $watched,
        public ALineAsShown $got,
    ) {}
}
