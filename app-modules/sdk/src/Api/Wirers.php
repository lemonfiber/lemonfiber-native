<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\AdoptAction;
use Lemonfiber\Sdk\Generated\SeedAction;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheWiring;
use Modules\Kernel\Api\TheWiringSaysNothing;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WiringTheServices;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * {@see WiringTheServices}, answered by asking the stack.
 *
 * `seed` and `adopt` take nothing, and {@see self::whatBecameOf()} follows the
 * handle each answers with to its `seed` envelope. A request the stack turned
 * down keeps its sentence; a refused session and a machine that is not the one
 * paired stay the obstacles {@see WhatARefusalMeant} names.
 */
final readonly class Wirers implements WiringTheServices
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /** @return WhatBecameOfTheWork<TheWiring> */
    public function wire(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new SeedAction());
    }

    /** @return WhatBecameOfTheWork<TheWiring> */
    public function rehearseAdopting(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, new AdoptAction()->rehearsed());
    }

    /** @return WhatBecameOfTheWork<TheWiring> */
    public function adopt(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new AdoptAction());
    }

    /** @return WhatBecameOfTheWork<TheWiring> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheWiring => WhatTheWiringCameTo::in($envelope));
        } catch (SeedIsUnreadable|TheWiringSaysNothing $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
