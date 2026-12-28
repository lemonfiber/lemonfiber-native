<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\HouseholdHandoffAction;
use Modules\Kernel\Api\AHandoff;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\HandingOverADevice;
use Modules\Kernel\Api\HandoffSaysNothing;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SomebodyInTheHousehold;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheDoorSaysNothing;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack to hand one person's device over, and follows it.
 *
 * Built the way {@see Removers} is: the action is asked as the SDK's
 * `household-handoff`, with the person's name, and the stack answers with a
 * handle the hand-off arrives through. A name the stack turns down is said in
 * its own words and handed on as the refusal.
 *
 * **Each asking carries a key of its own**, for {@see HandingOverADevice}' reason.
 */
final readonly class Connectors implements HandingOverADevice
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /** @return WhatBecameOfTheWork<AHandoff> */
    public function handOver(Stack $stack, Session $session, SomebodyInTheHousehold $who): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new HouseholdHandoffAction(name: $who->name()));
    }

    /** @return WhatBecameOfTheWork<AHandoff> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): AHandoff => Handoffs::in($envelope));
        } catch (HandoffIsUnreadable|HandoffSaysNothing|InvitationSaysNothing|TheDoorSaysNothing $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
