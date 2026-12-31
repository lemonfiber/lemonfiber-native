<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What the stack reported it removed of what it kept, and what it could not. */
final readonly class WhatForgettingRemoved
{
    /**
     * @param string                  $said the key for whether everything went
     * @param list<string>            $gone each place that went
     * @param list<APlaceLeftAsShown> $left each place it could not remove, and why
     * @param TheJobsAsShown          $jobs each job that stayed on the machine and why, or that they could not be read; nothing said where none stayed
     * @param bool                    $mayStillRun whether the stack could not tell what runs, so services may still be there
     */
    public function __construct(
        public string $said,
        public array $gone,
        public array $left,
        public TheJobsAsShown $jobs,
        public bool $mayStillRun,
    ) {}
}
