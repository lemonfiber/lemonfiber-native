<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\RemoveAction;
use Modules\Kernel\Api\ARemoval;
use Modules\Kernel\Api\ARemovalAgreed;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\RemovalSaysNothing;
use Modules\Kernel\Api\RemovingSomebody;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SomebodyInTheHousehold;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack to take somebody out of the household.
 *
 * Built the way {@see Ushers} is: the client is fetched per stack and session,
 * the action is asked as the SDK's `remove`, and the stack answers with a
 * handle that {@see self::whatBecameOf()} follows to the removal.
 *
 * **One action read twice.** Without the yes, `remove` says what taking them
 * out would cost and takes nobody out; with it, it takes them out. The yes is
 * the name of the reading agreed to, sent as `offer`.
 *
 * **A refusal keeps the stack's sentence**, for {@see Ushers}' reason: a name
 * it cannot find, or the account it signs in with, is turned down at a status
 * saying the fault is in the asking, and that sentence is the operator's
 * answer. **`NoSuchJob` is the stack having no outcome for the work.**
 */
final readonly class Removers implements RemovingSomebody
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /** @return WhatBecameOfTheWork<ARemoval> */
    public function wouldRemove(Stack $stack, Session $session, SomebodyInTheHousehold $who): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, new RemoveAction(name: $who->name()));
    }

    /** @return WhatBecameOfTheWork<ARemoval> */
    public function remove(Stack $stack, Session $session, ARemovalAgreed $agreed): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new RemoveAction(name: $agreed->who()->name(), offer: $agreed->offer()));
    }

    /** @return WhatBecameOfTheWork<ARemoval> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): ARemoval => Removals::in($envelope));
        } catch (RemovalIsUnreadable|RemovalSaysNothing $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
