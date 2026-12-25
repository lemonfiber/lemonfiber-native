<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What one wiring run came to, flattened for a template.
 *
 * A rehearsal says so before anything else, and whether drift could be judged
 * is said before the connections it is about.
 */
final readonly class TheWiringAsShown
{
    /**
     * @param bool                     $rehearsed   whether the run only said what it would do
     * @param string                   $judgedSaid  the catalogue key for whether drift could be judged
     * @param list<AConnectionAsShown> $connections every connection, in the stack's order
     * @param list<TheServicesLeftRunningAsShown> $leftRunning every service a stop of a part it could not claim back left running, under the stack's reason
     */
    public function __construct(
        public bool $rehearsed,
        public string $judgedSaid,
        public array $connections,
        public array $leftRunning,
    ) {}
}
