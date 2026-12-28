<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\UninstallAction;
use Modules\Kernel\Api\AnUninstall;
use Modules\Kernel\Api\AnUninstallAgreed;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\RoomSaysNothing;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TakingLemonfiberOff;
use Modules\Kernel\Api\UninstallSaysNothing;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatWasFoundOfTheUninstall;
use Modules\Kernel\Api\WhichRemoval;
use Modules\Sdk\Api\Fields\UninstallField;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack what taking lemonfiber off would come to, and to do it.
 *
 * **The reading is a read.** `/api/uninstall` answers at once with what one
 * removal would reach, removing nothing, for the tier it is asked about.
 *
 * **The removal is the action, and it quotes the reading.** `uninstall` is
 * asked with the tier, the yes, the reading's name and whether to let what
 * is still coming down land, and the stack answers with a handle
 * {@see self::whatBecameOf()} follows.
 *
 * **A refusal keeps the stack's sentence**, for {@see Ushers}' reason: an
 * agreement missing where the library is taken, or naming a reading that no
 * longer stands, is turned down with a sentence that is the operator's answer.
 */
final readonly class Dismantlers implements TakingLemonfiberOff
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function surveyed(Stack $stack, Session $session, WhichRemoval $tier): WhatWasFoundOfTheUninstall
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            $envelope = $client->read(Api::UNINSTALL_ENDPOINT, [UninstallField::Tier->value => $tier->value]);

            // Inside the same `try` as the request, for the argument
            // {@see Recorders::recordedOn()} makes.
            return WhatWasFoundOfTheUninstall::found(Uninstalls::in($envelope));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatWasFoundOfTheUninstall::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|UninstallIsUnreadable|UninstallSaysNothing|RoomSaysNothing $why) {
            return WhatWasFoundOfTheUninstall::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /** @return WhatBecameOfTheWork<AnUninstall> */
    public function takeItOff(Stack $stack, Session $session, AnUninstallAgreed $agreed): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new UninstallAction(
            wait: $agreed->waiting()->waits(),
            offer: $agreed->agreement(),
            confirm: true,
            tier: $agreed->tier()->value,
        ));
    }

    /** @return WhatBecameOfTheWork<AnUninstall> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): AnUninstall => Uninstalls::in($envelope));
        } catch (UninstallIsUnreadable|UninstallSaysNothing|RoomSaysNothing $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
