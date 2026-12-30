<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * What removing everything lemonfiber keeps takes beside the list of it, each service whose own files go, and what holds it back.
 *
 * @implements IteratorAggregate<int, AServicesOwnFiles>
 */
final readonly class WhatForgettingTakes implements IteratorAggregate
{
    /** @param list<AServicesOwnFiles> $services */
    private function __construct(private array $services, private WhatStillRuns $running, private TheBackupsThatStay $onlyBackups, private string $noBackup, private TheJobsOnTheMachine $jobs) {}

    /** The stack was asked about nothing of the kind. */
    public static function nothingSaid(): self
    {
        return new self([], WhatStillRuns::untold(), TheBackupsThatStay::none(), '', TheJobsOnTheMachine::unread());
    }

    /** What the stack said of it: its sentence that no backup is made, what runs, the backups where they are all that is left, and each service whose files go. */
    public static function said(string $noBackup, WhatStillRuns $running, TheBackupsThatStay $onlyBackups, AServicesOwnFiles ...$services): self
    {
        return new self(array_values($services), $running, $onlyBackups, $noBackup, TheJobsOnTheMachine::unread());
    }

    /** The same, taking these jobs off the machine. */
    public function takingOff(TheJobsOnTheMachine $jobs): self
    {
        return new self($this->services, $this->running, $this->onlyBackups, $this->noBackup, $jobs);
    }

    public function jobs(): TheJobsOnTheMachine
    {
        return $this->jobs;
    }

    /** @return Traversable<int, AServicesOwnFiles> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->services);
    }

    public function running(): WhatStillRuns
    {
        return $this->running;
    }

    /** The backups, where they are all that is left of what lemonfiber keeps. */
    public function onlyBackups(): TheBackupsThatStay
    {
        return $this->onlyBackups;
    }

    /** That no backup is made and how to keep what goes, in the stack's words. */
    public function noBackup(): string
    {
        return $this->noBackup;
    }
}
