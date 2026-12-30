<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What removing everything lemonfiber keeps takes and what holds it back, flattened for a template. */
final readonly class WhatForgettingTakesAsShown
{
    /**
     * @param list<ARootAsShown> $services    each place that goes with a service's own files in it, under that service's name
     * @param list<string>       $running     each service the stack says still runs, which holds the removal back
     * @param string             $runningSaid the key for what the stack said of what runs
     * @param ?TheBackupsAsShown $onlyBackups the backups, where they are all that is left, or null
     * @param string             $noBackup    that no backup is made and how to keep what goes, in the stack's words
     * @param TheJobsAsShown     $jobs        the jobs on the machine that go with it
     */
    public function __construct(
        public array $services,
        public array $running,
        public string $runningSaid,
        public ?TheBackupsAsShown $onlyBackups,
        public string $noBackup,
        public TheJobsAsShown $jobs,
    ) {}
}
