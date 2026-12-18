<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Ending a grant a third-party plugin holds, or giving one it waits for: read first, made on a yes, and followed.
 *
 * Apart from {@see Safekeeping}, which only reads. What finished work answers
 * with is what the change came to, with every credential and grant after it.
 */
interface ChangingACredentialGrant
{
    /**
     * Ask what that change to the grant would do, changing nothing.
     *
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function read(Stack $stack, Session $session, ChangingAGrant $how, ACredentialGrant $grant): WhatBecameOfTheWork;

    /**
     * Make the change, as the reading agreed to described it.
     *
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function change(Stack $stack, Session $session, AGrantChangeAgreed $agreed): WhatBecameOfTheWork;

    /**
     * What became of that change, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job, ChangingAGrant $how): WhatBecameOfTheWork;
}
