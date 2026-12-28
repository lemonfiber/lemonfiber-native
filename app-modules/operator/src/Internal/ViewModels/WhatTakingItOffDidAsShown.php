<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What a removal agreed to did, as the rows that draw it: a rehearsal, complete, or partial.
 */
final readonly class WhatTakingItOffDidAsShown
{
    /**
     * @param string                        $saidAs      the catalogue key for how far it got
     * @param bool                          $isFinished  whether it removed anything, which a rehearsal did not
     * @param list<string>                  $gone        what went, by the name the reading gave it
     * @param list<string>                  $credentials the credentials it destroyed, by name
     * @param list<SomethingOutsideAsShown> $left        what is still there, with what the machine said and how to finish by hand
     * @param ?TheBackupsAsShown            $backups     the backups it left, or null where the stack said nothing of them
     * @param list<ARunStillGoingAsShown>   $stillGoing  each scheduled run that goes on after the services were stopped
     * @param bool                          $madeNoCopy  whether it destroyed configuration no copy was made of
     */
    public function __construct(
        public string $saidAs,
        public bool $isFinished,
        public array $gone,
        public array $credentials,
        public array $left,
        public ?TheBackupsAsShown $backups = null,
        public array $stillGoing = [],
        public bool $madeNoCopy = false,
    ) {}
}
