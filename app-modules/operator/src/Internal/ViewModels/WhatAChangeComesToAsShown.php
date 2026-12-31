<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What a proposed change comes to on the machine, as the lines a template draws in order.
 */
final readonly class WhatAChangeComesToAsShown
{
    /**
     * @param list<ALineOfWhatAChangeComesTo> $lines      every line, in the order drawn
     * @param bool                            $interrupts whether it would interrupt a download still coming down
     * @param bool                            $untold     whether it stops a download client that did not say what it is downloading
     * @param list<AnOpeningAsShown>          $opens      what it opens, in the stack's order
     */
    public function __construct(public array $lines, public bool $interrupts, public array $opens = [], public bool $untold = false) {}

    /** Whether the yes is offered as two: letting the downloads finish, and going ahead now. */
    public function offersWaiting(): bool
    {
        return $this->interrupts || $this->untold;
    }
}
