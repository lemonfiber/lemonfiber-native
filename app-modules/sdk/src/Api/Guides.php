<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\NoSuchJob;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\WalkthroughAction;
use Lemonfiber\Sdk\UnrecognisedWord;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\HowTheWalkthroughIsGoing;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\JobHasNoName;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\Underway;
use Modules\Kernel\Api\WalkingThrough;
use Modules\Kernel\Api\WhatTheStackWouldWalk;
use Modules\Kernel\Api\WhatToWalk;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Modules\Sdk\Internal\WhyItEnded;

/**
 * The one place this application asks a stack to walk through fetching one thing.
 *
 * {@see Upkeepers} one action over, and built the same way: the action answers
 * a handle, and the handle is asked after until it answers the walkthrough's
 * own report. Before one starts, the stack's offer says which walk it would give.
 */
final readonly class Guides implements WalkingThrough
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function walk(Stack $stack, Session $session, WhatToWalk $asked): Underway
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            $envelope = $client->act(
                $asked->either(
                    named: static fn(string $item): WalkthroughAction => new WalkthroughAction(item: $item),
                    likeliest: static fn(): WalkthroughAction => new WalkthroughAction(),
                ),
                IdempotencyKey::from($this->entropy->nonce())->sent(),
                WhoseYes::APersons,
            );

            return Underway::as(Handles::in($envelope));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return Underway::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|HandleIsUnreadable|JobHasNoName $why) {
            return Underway::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    public function walkOnOffer(Stack $stack, Session $session): WhatTheStackWouldWalk
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatTheStackWouldWalk::told(TheWalkOnOfferRead::in($client->read(Api::WALKTHROUGH_OFFER_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheStackWouldWalk::refused(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|WalkOnOfferIsUnreadable $why) {
            return WhatTheStackWouldWalk::refused($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowTheWalkthroughIsGoing
    {
        try {
            return $this->outcome($stack, $session, $job);
        } catch (CertificateWasRefused|RequestFailed $why) {
            return HowTheWalkthroughIsGoing::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|UnreadableResponse|UnexpectedKind|WalkthroughIsUnreadable $why) {
            return HowTheWalkthroughIsGoing::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * What the stack says about the job, with only `NoSuchJob` caught.
     *
     * A name lemonfiber does not recognise is the stack answering that it has
     * no outcome for that walkthrough, which is one of the states the reading
     * returns rather than a failure to reach the machine; {@see Upkeepers}
     * draws the same line for the same reason.
     */
    private function outcome(Stack $stack, Session $session, Job $job): HowTheWalkthroughIsGoing
    {
        try {
            return GatedClient::of($this->clients, $stack, $session)->whatBecameOf($job->shown())->answering(
                stillRunning: static fn(): HowTheWalkthroughIsGoing => HowTheWalkthroughIsGoing::stillRunning(),
                finished: static fn(Envelope $envelope): HowTheWalkthroughIsGoing
                    => HowTheWalkthroughIsGoing::done(Walkthroughs::in($envelope)),
                ended: static fn(string|UnrecognisedWord $why): HowTheWalkthroughIsGoing => HowTheWalkthroughIsGoing::ended(WhyItEnded::of($why)),
            );
        } catch (NoSuchJob) {
            return HowTheWalkthroughIsGoing::noOutcome();
        }
    }
}
