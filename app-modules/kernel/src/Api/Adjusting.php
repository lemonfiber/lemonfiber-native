<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Changing what a stack is set to, asked of the stack rather than decided here.
 *
 * Apart from {@see Arranging} on purpose. A port whose one method both read and
 * wrote would hand every caller that only wanted to look the capability to
 * change, and the settings screen is mostly looked at.
 *
 * **Two methods, because reading and writing are different acts.** Asked without
 * a yes, the stack answers with its review and writes nothing, whatever the
 * setting. The yes is the name that review carried, and {@see ASettingAgreed} can
 * only be made from a review that has one.
 */
interface Adjusting
{
    /**
     * What would happen if this setting were set to this, without setting it.
     *
     * Nothing is written. What comes back is where the change would stand and
     * what it would cost, which is what the operator is shown before being
     * asked anything.
     *
     * Answers {@see WhatTheStackMadeOfIt} rather than raising: a stack that is
     * asleep and a stack that declines are both ordinary states of the world.
     */
    public function wouldBe(Stack $stack, Session $session, WhatToSet $asked): WhatTheStackMadeOfIt;

    /**
     * Set it, having been shown what that would come to and agreed.
     *
     * `letting` says whether every download still coming down inside what it stops
     * lands first; the stack does that waiting.
     *
     * A stack whose review no longer stands writes nothing and answers with the
     * review anew, which is read and agreed to like the first. One that takes the
     * change on as a job answers with its name, and {@see whatBecameOf()} follows it.
     */
    public function agreedTo(Stack $stack, Session $session, ASettingAgreed $agreed, WhetherToWait $letting): WhatTheStackMadeOfIt;

    /**
     * Where a change the stack took on as a job got to.
     *
     * @return HowAgreedWorkIsGoing<WhereTheChangeStands>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing;
}
