<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Telling a stack to put back one run of changes it recorded, and asking what became of it.
 *
 * One conversation, so one port, for the reason {@see KeepingCurrent} gives.
 *
 * **The yes takes the record's own rows.** The stack asks for no confirmation,
 * so what the operator agrees to is what the record already says: which
 * changes carry the run's stamp and how many go with it. {@see ARunAgreedTo}
 * can only be built from that. A run that updated a plugin is rehearsed first,
 * because putting it back puts data back as well.
 */
interface PuttingARunBack
{
    /**
     * Put the run back, or come away with a reason.
     *
     * Answers {@see Underway}: the stack takes the work on and hands back
     * something to follow it by.
     */
    public function putBack(Stack $stack, Session $session, ARunAgreedTo $agreed): Underway;

    /**
     * Ask what putting the run back would do, putting nothing back.
     *
     * Followed as putting it back is, to a report that says it is a rehearsal.
     */
    public function rehearse(Stack $stack, Session $session, ARunAgreedTo $asked): Underway;

    /** What became of putting it back, or of rehearsing it, by the handle asking answered. */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowPuttingARunBackIsGoing;
}
