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
use Lemonfiber\Sdk\Generated\PlaybackStatsBackfillAction;
use Lemonfiber\Sdk\Generated\PlaybackStatsProveAction;
use Modules\Kernel\Api\CountingPlayback;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatPlaybackCountingSays;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack how counting what is played stands, fills in what was played before it listened through `playback-stats-backfill` and proves it through `playback-stats-prove`.
 */
final readonly class PlaybackCounters implements CountingPlayback
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function counted(Stack $stack, Session $session): WhatPlaybackCountingSays
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatPlaybackCountingSays::said(ThePlaybackCountedRead::in($client->read(Api::PLAYBACK_STATS_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatPlaybackCountingSays::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|PlaybackCountingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatPlaybackCountingSays::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function backfill(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        try {
            return $this->work()->answeredAtOnce($stack, $session, WhoseYes::APersons, new PlaybackStatsBackfillAction(), static fn(Envelope $envelope): ThePlaybackCounted => ThePlaybackCountedRead::in($envelope));
        } catch (PlaybackCountingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new PlaybackStatsProveAction());
    }

    /**
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): ThePlaybackCounted => ThePlaybackCountedRead::in($envelope));
        } catch (PlaybackCountingIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
