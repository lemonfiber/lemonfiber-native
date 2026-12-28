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
use Lemonfiber\Sdk\Generated\CleanupApplyAction;
use Lemonfiber\Sdk\Generated\CleanupPlanAction;
use Lemonfiber\Sdk\Generated\CleanupProveAction;
use Lemonfiber\Sdk\Generated\RefusalCode;
use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\CleaningUpTheLibrary;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCleanupSays;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack how library cleanup stands, draws a plan through `cleanup-plan`, applies the plan the operator confirmed through `cleanup-apply` and proves it through `cleanup-prove`.
 *
 * A plan refused because the library changed since it was drawn answers as moved, so it is drawn again and confirmed afresh rather than read as a failure.
 */
final readonly class LibraryCleaners implements CleaningUpTheLibrary
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function cleanup(Stack $stack, Session $session): WhatCleanupSays
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatCleanupSays::said(TheCleanupRead::in($client->read(Api::CLEANUP_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatCleanupSays::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|CleanupIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatCleanupSays::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function plan(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, new CleanupPlanAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function apply(Stack $stack, Session $session, ACleanupPlanId $plan): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new CleanupApplyAction($plan->shown()));
    }

    /**
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new CleanupProveAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheCleanup => TheCleanupRead::in($envelope));
        } catch (CleanupIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy, RefusalCode::PlanChanged);
    }
}
