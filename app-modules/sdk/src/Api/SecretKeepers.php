<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\SettingsSecretAction;
use Modules\Kernel\Api\ASecretToEnter;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\ServiceIsUnnamed;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SettingSaysNothing;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application enters the value of a secret a service held back waits for, by `settings-secret`.
 *
 * The value is taken from its credential inside the call that sends it, and
 * nothing here keeps, logs or answers with it. A refusal is said in the
 * stack's words, which name the secret and never its value.
 */
final readonly class SecretKeepers implements EnteringASecret
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /**
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function enter(Stack $stack, Session $session, ASecretToEnter $secret): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new SettingsSecretAction(secret: $secret->secret(), value: $secret->forTheExchange()));
    }

    /**
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheSecretAsEntered => WhatTheSecretCameTo::in($envelope));
        } catch (SettingsAreUnreadable|SettingSaysNothing|ServiceIsUnnamed $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
