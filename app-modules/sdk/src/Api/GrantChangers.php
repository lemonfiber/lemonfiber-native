<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\CredentialsGrantAction;
use Lemonfiber\Sdk\Generated\CredentialsRevokeAction;
use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantChangeAgreed;
use Modules\Kernel\Api\ChangingACredentialGrant;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\CredentialGrantSaysNothing;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\ServiceIsUnnamed;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhoseYes;

/**
 * Ending or giving one grant through the SDK: the `credentials-revoke` or `credentials-grant` action, read with no offer, sent again with the offer the reading named, and followed.
 */
final readonly class GrantChangers implements ChangingACredentialGrant
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    /**
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function read(Stack $stack, Session $session, ChangingAGrant $how, ACredentialGrant $grant): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, $this->asking($how, $grant->toBeChanged(), null));
    }

    /**
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function change(Stack $stack, Session $session, AGrantChangeAgreed $agreed): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, $this->asking($agreed->how(), $agreed->grant(), $agreed->agreement()));
    }

    /**
     * @return WhatBecameOfTheWork<WhatAGrantChangeCameTo>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job, ChangingAGrant $how): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): WhatAGrantChangeCameTo => CredentialsKept::afterAChange($envelope, $how));
        } catch (CredentialsIsUnreadable|CredentialGrantSaysNothing|ServiceIsUnnamed $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /** The action asking that change of that grant, quoting the offer where one was agreed to. */
    private function asking(ChangingAGrant $how, ACredentialGrant $grant, ?string $offer): ActionRequest
    {
        return $how === ChangingAGrant::Give
            ? new CredentialsGrantAction(offer: $offer, plugin: $grant->plugin()->named(), credential: $grant->credential())
            : new CredentialsRevokeAction(offer: $offer, plugin: $grant->plugin()->named(), credential: $grant->credential());
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
