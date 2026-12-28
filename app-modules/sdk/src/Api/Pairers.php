<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\CompanionPairAction;
use Modules\Kernel\Api\APairingCode;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\FingerprintIsNotAFingerprint;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\MakingPairingCodes;
use Modules\Kernel\Api\PairingIsNotReadable;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack for a pairing code, and follows it.
 *
 * Built the way {@see Ushers} is: the stack answers the asking with a handle,
 * and the code arrives through it. A stack that turns it down — not served
 * encrypted on the network, no address a phone could reach — says why in its
 * own words, and that sentence is handed on as the refusal.
 *
 * **Each asking carries a key of its own**, for {@see MakingPairingCodes}' reason.
 */
final readonly class Pairers implements MakingPairingCodes
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /** @return WhatBecameOfTheWork<APairingCode> */
    public function make(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new CompanionPairAction());
    }

    /** @return WhatBecameOfTheWork<APairingCode> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): APairingCode => PairingCodes::in($envelope));
        } catch (PairingIsUnreadable|PairingIsNotReadable|FingerprintIsNotAFingerprint $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
