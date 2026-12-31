<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\NoSuchJob;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\ConfigSetAction;
use Lemonfiber\Sdk\Generated\Kind;
use Lemonfiber\Sdk\UnrecognisedWord;
use Modules\Kernel\Api\Adjusting;
use Modules\Kernel\Api\ASettingAgreed;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\JobHasNoName;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SettingIsUnnamed;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheStackMadeOfIt;
use Modules\Kernel\Api\WhatToSet;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WhetherToWait;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\Quoted;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Modules\Sdk\Internal\WhyItEnded;

/**
 * {@see Adjusting}, answered by asking the stack.
 *
 * **One action, two calls, and the difference is the `offer`.** Without one the
 * stack answers with its review and writes nothing. The name that review carried
 * is the yes, and only {@see ASettingAgreed} holds one.
 */
final readonly class Adjustments implements Adjusting
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function wouldBe(Stack $stack, Session $session, WhatToSet $asked): WhatTheStackMadeOfIt
    {
        return $this->sent($stack, $session, new ConfigSetAction(key: $asked->key, value: $asked->value)->rehearsed(), WhoseYes::Nobodys);
    }

    public function agreedTo(Stack $stack, Session $session, ASettingAgreed $agreed, WhetherToWait $letting): WhatTheStackMadeOfIt
    {
        $asked = $agreed->asked();

        return $this->sent($stack, $session, new ConfigSetAction(wait: $letting->waits(), key: $asked->key, value: $asked->value, offer: Quoted::offer($agreed->offer())), WhoseYes::APersons);
    }

    /** @return HowAgreedWorkIsGoing<WhereTheChangeStands> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        try {
            return $this->outcome($stack, $session, $job);
        } catch (CertificateWasRefused|RequestFailed $why) {
            return HowAgreedWorkIsGoing::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|UnreadableResponse|UnexpectedKind|SettingIsUnreadable|SettingIsUnnamed $why) {
            return HowAgreedWorkIsGoing::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * What the stack says about the change, with only `NoSuchJob` caught, for {@see Upkeepers::outcome()}'s reason.
     *
     * @return HowAgreedWorkIsGoing<WhereTheChangeStands>
     */
    private function outcome(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        try {
            return GatedClient::of($this->clients, $stack, $session)->whatBecameOf($job->shown())->answering(
                stillRunning: static fn(): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::stillRunning(),
                finished: static fn(Envelope $envelope): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::done(Dials::reviewIn($envelope)),
                ended: static fn(string|UnrecognisedWord $why): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::ended(WhyItEnded::of($why)),
            );
        } catch (NoSuchJob) {
            return HowAgreedWorkIsGoing::noOutcome();
        }
    }

    /** The one call both methods make: a job where the stack takes a change agreed to on, and its review otherwise, given anew where the yes no longer fits. A job nobody agreed to is no answer. */
    private function sent(Stack $stack, Session $session, ConfigSetAction $change, WhoseYes $yes): WhatTheStackMadeOfIt
    {
        try {
            $envelope = GatedClient::of($this->clients, $stack, $session)->act(
                $change,
                IdempotencyKey::from($this->entropy->nonce())->sent(),
                $yes,
            );

            // Inside the same `try` as the call, for {@see Arrangements}'
            // reason: an answer the client fetched and this side could not
            // read is the same thing to the operator as one that never
            // arrived — and on a write, *did it happen* is the question.
            return $yes === WhoseYes::APersons && $envelope->kind === Kind::Job->value
                ? WhatTheStackMadeOfIt::underway(Handles::in($envelope))
                : WhatTheStackMadeOfIt::said(Dials::reviewIn($envelope));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheStackMadeOfIt::refused(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|HandleIsUnreadable|JobHasNoName|SettingIsUnreadable|SettingIsUnnamed $why) {
            return WhatTheStackMadeOfIt::refused($this->clients->whatStoodInTheWay($stack, $why));
        }
    }
}
