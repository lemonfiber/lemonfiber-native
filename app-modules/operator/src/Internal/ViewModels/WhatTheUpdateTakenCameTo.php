<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What an update taken here came to, by its own report, as the fields a screen draws. */
final readonly class WhatTheUpdateTakenCameTo
{
    /**
     * @param list<WhatOneServiceTookItSays> $applied            what became of each service it touched, those not where the operator wanted them first
     * @param int                            $didNotArrive       how many of those are not where the operator wanted them
     * @param bool                           $anythingUnanswered whether the stack cannot say what some are doing
     * @param list<AMoveInPlaceAsShown>      $moved              what became of each move in place and each plugin update it tried
     * @param TheProofsOwedAsShown           $proofs             what it came to for each service it started for the first time
     * @param list<AMoveInPlaceAsShown>      $guards             each of lemonfiber's own guards it moved, updated or could not
     * @param bool                           $broughtAPlugin     whether it moved or updated a plugin, so it changed something where it touched no service of the stack's own
     * @param list<string>                   $stoppedAgain       each service it started and stopped again, because it did not run before
     * @param list<AServiceStillDownAsShown> $stillDown          each service it stopped for its backup and did not start again
     * @param TheStepsUnsettledAsShown $unsettled each step after it that did not come through
     * @param string $halted why the stack is not as the update found it and what to do, in its words, or empty where it is
     */
    public function __construct(
        public array $applied,
        public int $didNotArrive,
        public bool $anythingUnanswered,
        public array $moved,
        public TheProofsOwedAsShown $proofs,
        public array $guards = [],
        public TheStepsUnsettledAsShown $unsettled = new TheStepsUnsettledAsShown(),
        public string $halted = '',
        public bool $broughtAPlugin = false,
        public array $stoppedAgain = [],
        public array $stillDown = [],
    ) {}
}
