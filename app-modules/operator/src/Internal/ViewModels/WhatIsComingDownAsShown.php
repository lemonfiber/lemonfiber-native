<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What an action that stops services would interrupt, as the question before it draws it.
 */
final readonly class WhatIsComingDownAsShown
{
    /**
     * @param bool                                 $found  whether the stack could be asked
     * @param list<ADownloadAStopInterruptsAsShown> $coming each download still coming down, in the stack's order
     * @param list<ALineToSay>                      $unsaid each client that did not say what it is downloading, and why
     */
    public function __construct(
        public bool $found,
        public array $coming,
        public array $unsaid = [],
    ) {}

    /** Whether going ahead may interrupt a download the operator has read of, or could not be told of. */
    public function mayInterrupt(): bool
    {
        return ! $this->found || $this->offersWaiting();
    }

    /** Whether the yes is offered as two: letting them finish, and going ahead now. */
    public function offersWaiting(): bool
    {
        return $this->coming !== [] || $this->unsaid !== [];
    }
}
