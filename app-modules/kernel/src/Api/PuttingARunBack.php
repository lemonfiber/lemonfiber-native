<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Telling a stack to put back one run of changes it recorded, and asking what became of it.
 *
 * One conversation, so one port, for the reason {@see KeepingCurrent} gives.
 *
 * **The yes takes what the operator was shown.** For most runs that is the
 * record's own rows. A run that deletes files is asked about first, and its yes
 * takes that answer: {@see ARunAgreedTo} can only be built from the one or the other.
 */
interface PuttingARunBack
{
    /** Ask what putting the run back would do, files deleted among it, with nothing put back; followed as {@see putBack()} is. */
    public function look(Stack $stack, Session $session, ARunToPutBack $shown): Underway;

    /**
     * Put the run back, or come away with a reason.
     *
     * Answers {@see Underway}: the stack takes the work on and hands back
     * something to follow it by.
     */
    public function putBack(Stack $stack, Session $session, ARunAgreedTo $agreed): Underway;

    /** What became of putting it back, by the handle agreeing answered. */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowPuttingARunBackIsGoing;
}
