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
use Lemonfiber\Sdk\Generated\CrossSeedProveAction;
use Lemonfiber\Sdk\Generated\CrossSeedSearchAction;
use Modules\Kernel\Api\CrossSeeding;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCrossSeedingSays;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack about its cross-seeding, starts a pass through `cross-seed-search` and proves its wiring through `cross-seed-prove`.
 */
final readonly class CrossSeeders implements CrossSeeding
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function crossSeeding(Stack $stack, Session $session): WhatCrossSeedingSays
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatCrossSeedingSays::said(TheCrossSeedingRead::in($client->read(Api::CROSS_SEED_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatCrossSeedingSays::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|CrossSeedingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatCrossSeedingSays::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function look(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->searching($stack, $session, WhoseYes::Nobodys, new CrossSeedSearchAction()->rehearsed());
    }

    /**
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function searchAndAdd(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->searching($stack, $session, WhoseYes::APersons, new CrossSeedSearchAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new CrossSeedProveAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheCrossSeeding => TheCrossSeedingRead::in($envelope));
        } catch (CrossSeedingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    private function searching(Stack $stack, Session $session, WhoseYes $yes, CrossSeedSearchAction $action): WhatBecameOfTheWork
    {
        try {
            return $this->work()->answeredAtOnce($stack, $session, $yes, $action, static fn(Envelope $envelope): TheCrossSeeding => TheCrossSeedingRead::in($envelope));
        } catch (CrossSeedingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
