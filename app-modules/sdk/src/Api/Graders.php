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
use Lemonfiber\Sdk\Generated\Kind;
use Lemonfiber\Sdk\Generated\MusicEnvelope;
use Lemonfiber\Sdk\Generated\QualitySetAction;
use Lemonfiber\Sdk\UnrecognisedWord;
use Modules\Kernel\Api\AFormatChoiceMade;
use Modules\Kernel\Api\APresetToChoose;
use Modules\Kernel\Api\AReviewedChoice;
use Modules\Kernel\Api\ChoosingQuality;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\HowAgreedWorkIsGoing;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\JobHasNoName;
use Modules\Kernel\Api\QualitySaysNothing;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheChoiceCameTo;
use Modules\Kernel\Api\WhatWasFoundOfTheQuality;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\Quoted;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Modules\Sdk\Internal\WhyItEnded;

/**
 * {@see ChoosingQuality}, answered by asking the stack.
 *
 * **One action, two calls, and the difference is the `offer`.** The review is
 * asked for as a rehearsal, which writes nothing. The name it carried is the
 * yes, and only {@see AReviewedChoice} holds one.
 *
 * **Which answer came back is the stack's to say.** A preset is answered with
 * the whole of what is in force and a format for music with what its service
 * made of it, so the envelope's kind decides which is read — not the kind of
 * media that was asked for, which would be this app deciding what the stack
 * answers with.
 */
final readonly class Graders implements ChoosingQuality
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function inForceOn(Stack $stack, Session $session): WhatWasFoundOfTheQuality
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            $envelope = $client->read(Api::QUALITY_ENDPOINT);

            // Inside the same `try` as the request, for the argument
            // {@see Recorders::recordedOn()} makes.
            return WhatWasFoundOfTheQuality::found(WhatIsChosen::in($envelope));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatWasFoundOfTheQuality::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|QualityIsUnreadable|QualitySaysNothing|InstantIsBeforeTheEpoch $why) {
            return WhatWasFoundOfTheQuality::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    public function wouldBe(Stack $stack, Session $session, APresetToChoose $asked): WhatTheChoiceCameTo
    {
        return $this->sent($stack, $session, new QualitySetAction(preset: $asked->preset(), mediaType: $this->kind($asked))->rehearsed(), WhoseYes::Nobodys);
    }

    public function agreedTo(Stack $stack, Session $session, AReviewedChoice $agreed): WhatTheChoiceCameTo
    {
        $asked = $agreed->asked();

        return $this->sent($stack, $session, new QualitySetAction(preset: $asked->preset(), mediaType: $this->kind($asked), offer: Quoted::offer($agreed->offer())), WhoseYes::APersons);
    }

    /** @return HowAgreedWorkIsGoing<AFormatChoiceMade> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        try {
            return $this->outcome($stack, $session, $job);
        } catch (CertificateWasRefused|RequestFailed $why) {
            return HowAgreedWorkIsGoing::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|UnreadableResponse|UnexpectedKind|QualityIsUnreadable|QualitySaysNothing $why) {
            return HowAgreedWorkIsGoing::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * What the stack says about the choice, with only `NoSuchJob` caught, for {@see Upkeepers::outcome()}'s reason.
     *
     * @return HowAgreedWorkIsGoing<AFormatChoiceMade>
     */
    private function outcome(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing
    {
        try {
            return GatedClient::of($this->clients, $stack, $session)->whatBecameOf($job->shown())->answering(
                stillRunning: static fn(): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::stillRunning(),
                finished: static fn(Envelope $envelope): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::done(WhatMusicCameTo::in($envelope)),
                ended: static fn(string|UnrecognisedWord $why): HowAgreedWorkIsGoing => HowAgreedWorkIsGoing::ended(WhyItEnded::of($why)),
            );
        } catch (NoSuchJob) {
            return HowAgreedWorkIsGoing::noOutcome();
        }
    }

    /** The one call both methods make. */
    private function sent(Stack $stack, Session $session, QualitySetAction $choice, WhoseYes $yes): WhatTheChoiceCameTo
    {
        try {
            $envelope = GatedClient::of($this->clients, $stack, $session)->act(
                $choice,
                IdempotencyKey::from($this->entropy->nonce())->sent(),
                $yes,
            );

            // Inside the same `try` as the call, for {@see Adjustments}'
            // reason: on a write, *did it happen* is the question, and an
            // answer this side could not read does not say.
            return $yes === WhoseYes::APersons && $envelope->kind === Kind::Job->value
                ? WhatTheChoiceCameTo::underway(Handles::in($envelope))
                : $this->cameTo($envelope);
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheChoiceCameTo::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|HandleIsUnreadable|JobHasNoName|QualityIsUnreadable|QualitySaysNothing|InstantIsBeforeTheEpoch $why) {
            return WhatTheChoiceCameTo::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /** The kind of media a choice names: none for everything, which is how the stack tells the two apart. */
    private function kind(APresetToChoose $asked): ?string
    {
        return $asked->isForEverything() ? null : $asked->kind();
    }

    /**
     * The answer, read by whichever reader its kind names.
     *
     * @param Envelope<mixed> $envelope
     */
    private function cameTo(Envelope $envelope): WhatTheChoiceCameTo
    {
        return $envelope->kind === MusicEnvelope::KIND->value
            ? WhatTheChoiceCameTo::forMusic(WhatMusicCameTo::in($envelope))
            : WhatTheChoiceCameTo::inForce(WhatIsChosen::in($envelope));
    }
}
