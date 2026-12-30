<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What one run of a switch reported, flattened for a template. */
final readonly class TheSwitchAsShown
{
    /**
     * @param string       $didSaid      the catalogue key leading the report: rehearsed, made, failed or moved nothing
     * @param bool         $movedAnything whether it moved anything, was to or on a rehearsal would, so the lists are drawn
     * @param bool         $mayBeApplied whether this is a rehearsal a yes may be given to
     * @param list<string> $stopped      each service it stops, in the stack's order
     * @param list<string> $started      each service it starts
     * @param list<string> $kept         each service both sets hold, kept running and not restarted, those installing a part starts again left out
     * @param string       $stopCommand  the command it stops what falls outside with, as typed, or empty where nothing stops
     * @param HowTheVerbWent $start      what starting the new set came to, as a start of a form is drawn
     * @param string       $installsSaid the catalogue key for where a yes to those installs is given, or empty where it offers none
     * @param list<string> $startsAgain  each running service of another part that installing them stops and starts again
     */
    public function __construct(
        public string $didSaid,
        public bool $movedAnything,
        public bool $mayBeApplied,
        public array $stopped,
        public array $started,
        public array $kept,
        public string $stopCommand,
        public HowTheVerbWent $start,
        public string $installsSaid,
        public array $startsAgain,
    ) {}
}
