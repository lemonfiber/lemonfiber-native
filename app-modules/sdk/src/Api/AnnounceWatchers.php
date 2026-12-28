<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\AnnounceProveAction;
use Lemonfiber\Sdk\Generated\AnnounceReloadAction;
use Lemonfiber\Sdk\Generated\AnnounceReplayAction;
use Modules\Kernel\Api\ALineToReplay;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\GrabbingFromAnnounces;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheAnnouncesSay;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack about its announce-driven grabbing, reloads its filters through `announce-reload`, replays a line through `announce-replay` and proves its wiring through `announce-prove`.
 */
final readonly class AnnounceWatchers implements GrabbingFromAnnounces
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function announces(Stack $stack, Session $session): WhatTheAnnouncesSay
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatTheAnnouncesSay::said(TheAnnouncesRead::in($client->read(Api::ANNOUNCE_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheAnnouncesSay::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|AnnouncesAreUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatTheAnnouncesSay::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function reload(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->answered($stack, $session, WhoseYes::APersons, new AnnounceReloadAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function replay(Stack $stack, Session $session, ALineToReplay $line): WhatBecameOfTheWork
    {
        return $this->answered($stack, $session, WhoseYes::APersons, $line->either(
            throughEvery: static fn(): AnnounceReplayAction => new AnnounceReplayAction(line: $line->line(), tracker: $line->tracker()),
            through: static fn(string $filter): AnnounceReplayAction => new AnnounceReplayAction(line: $line->line(), tracker: $line->tracker(), filter: $filter),
        ));
    }

    /**
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new AnnounceProveAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheAnnounces => TheAnnouncesRead::in($envelope));
        } catch (AnnouncesAreUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    private function answered(Stack $stack, Session $session, WhoseYes $yes, ActionRequest $action): WhatBecameOfTheWork
    {
        try {
            return $this->work()->answeredAtOnce($stack, $session, $yes, $action, static fn(Envelope $envelope): TheAnnounces => TheAnnouncesRead::in($envelope));
        } catch (AnnouncesAreUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
