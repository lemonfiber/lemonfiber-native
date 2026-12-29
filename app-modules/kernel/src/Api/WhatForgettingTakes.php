<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

/**
 * What removing everything lemonfiber keeps takes beside the list of it, and what holds it back.
 */
final readonly class WhatForgettingTakes
{
    /** @param list<AServicesOwnFiles> $services */
    private function __construct(private array $services, private WhatStillRuns $running, private TheBackupsThatStay $onlyBackups, private string $noBackup) {}

    /** The stack was asked about nothing of the kind. */
    public static function nothingSaid(): self
    {
        return new self([], WhatStillRuns::untold(), TheBackupsThatStay::none(), '');
    }

    /** What the stack said of it: its sentence that no backup is made, what runs, the backups where they are all that is left, and each service whose files go. */
    public static function said(string $noBackup, WhatStillRuns $running, TheBackupsThatStay $onlyBackups, AServicesOwnFiles ...$services): self
    {
        return new self(array_values($services), $running, $onlyBackups, $noBackup);
    }

    /** @return list<AServicesOwnFiles> */
    public function services(): array
    {
        return $this->services;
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
