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
use Lemonfiber\Sdk\Generated\InviteAction;
use Lemonfiber\Sdk\Generated\ReissueAction;
use Modules\Kernel\Api\ANewWayIn;
use Modules\Kernel\Api\ANewWayInAgreed;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationAgreed;
use Modules\Kernel\Api\AnInvitationAskedFor;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\Inviting;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasFoundOfTheMembers;
use Modules\Kernel\Api\WhetherACodeIsWanted;
use Modules\Kernel\Api\WhetherADeviceIsLost;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhatStoodInTheWayOfTheHousehold;
use Modules\Sdk\Internal\WherePeopleSignInSent;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack to let somebody in, and who is in already.
 *
 * Built the way {@see Menders} is: the client is fetched per stack and session,
 * each action is asked as the class the SDK generates for it, and the stack
 * answers each with a handle that {@see self::whatBecameOf()} follows to the
 * invitation.
 *
 * **Each asking carries a key of its own**, the rehearsal included, for
 * {@see Restorers}' reason.
 *
 * **A refusal keeps the stack's sentence.** The stack turns a request down —
 * a library it does not have, a name it cannot find, the account it signs in
 * with — at a status saying the fault is in the asking or the naming, and says
 * why in its `error` envelope. That sentence is the operator's answer, and it
 * is handed on as a refusal rather than folded into *the stack did not answer*.
 * A refused session stays the obstacle {@see WhatARefusalMeant} names, and a
 * fault on the stack's side, with no sentence to hand on, is the stack not
 * answering.
 *
 * **`NoSuchJob` is the stack having no outcome for the work**, which is
 * {@see WhatBecameOfTheWork::ended()} for {@see Menders}' reason.
 */
final readonly class Ushers implements Inviting
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function whoIsIn(Stack $stack, Session $session): WhatWasFoundOfTheMembers
    {
        try {
            $envelope = GatedClient::of($this->clients, $stack, $session)->read(Api::REQUESTS_ENDPOINT);

            // Inside the same `try` as the request, for the argument
            // {@see Recorders::recordedOn()} makes.
            return $this->members($envelope, $stack)->signingIn(WherePeopleSignInSent::in($envelope));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatWasFoundOfTheMembers::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|HouseholdIsUnreadable|InvitationSaysNothing $why) {
            return WhatWasFoundOfTheMembers::met(WhatStoodInTheWayOfTheHousehold::ofTheHousehold($this->clients, $stack, $why));
        }
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function wouldInvite(Stack $stack, Session $session, AnInvitationAskedFor $asked): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, $this->invitation($asked, agreed: false));
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function invite(Stack $stack, Session $session, AnInvitationAgreed $agreed): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, $this->invitation($agreed->asked(), agreed: true));
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function wouldGiveANewWayIn(Stack $stack, Session $session, ANewWayIn $asked): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::Nobodys, $this->reset($asked, agreed: false)->rehearsed());
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function giveANewWayIn(Stack $stack, Session $session, ANewWayInAgreed $agreed): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, $this->reset($agreed->asked(), agreed: true));
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): AnInvitation => Invitations::in($envelope));
        } catch (InvitationIsUnreadable|InvitationSaysNothing $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * The reset as the `reissue` action is asked, with the yes or without it.
     *
     * A stack carries a reset out without a yes unless it is a rehearsal, so what one
     * would come to is only ever sent as one.
     */
    private function reset(ANewWayIn $asked, bool $agreed): ReissueAction
    {
        return new ReissueAction(
            name: $asked->who()->name(),
            withCode: $asked->code() === WhetherACodeIsWanted::Wanted,
            lost: $asked->device() === WhetherADeviceIsLost::Lost,
            confirm: $agreed,
        );
    }

    /**
     * Who is in, or that the stack could not read the household, which leaves the rest of its answer standing.
     *
     * @param Envelope<mixed> $envelope
     */
    private function members(Envelope $envelope, Stack $stack): WhatWasFoundOfTheMembers
    {
        try {
            return WhatWasFoundOfTheMembers::found(Households::whoIsIn($envelope));
        } catch (HouseholdWentUnread $why) {
            return WhatWasFoundOfTheMembers::met(WhatStoodInTheWayOfTheHousehold::ofTheHousehold($this->clients, $stack, $why));
        }
    }

    /**
     * The invitation as the `invite` action is asked, with the yes or without it.
     *
     * `agreed` is named at both call sites, for {@see Adjustments}' reason: the
     * two lines deciding whether somebody gets an account read as
     * `agreed: false` and `agreed: true`. An age limit and a word about unrated
     * material carry a value only where one was said, read through the
     * kernel's folds, so nothing stands in for either.
     */
    private function invitation(AnInvitationAskedFor $asked, bool $agreed): InviteAction
    {
        // Collected by hand rather than through `iterator_to_array`, whose
        // `preserve_keys` argument would change nothing here.
        $libraries = [];

        foreach ($asked->libraries() as $library) {
            $libraries[] = $library;
        }

        $code = $asked->code() === WhetherACodeIsWanted::Wanted;
        $limited = $asked->age(
            upTo: static fn(int $age): InviteAction => new InviteAction(name: $asked->name(), libraries: $libraries, ageLimit: $age, withCode: $code, confirm: $agreed),
            none: static fn(): InviteAction => new InviteAction(name: $asked->name(), libraries: $libraries, withCode: $code, confirm: $agreed),
        );

        return $asked->unrated(
            chosen: static fn(WhatBecomesOfUnrated $unrated): InviteAction => new InviteAction(
                name: $limited->name,
                libraries: $limited->libraries,
                ageLimit: $limited->ageLimit,
                unrated: $unrated->asked(),
                withCode: $limited->withCode,
                confirm: $limited->confirm,
            ),
            unsaid: static fn(): InviteAction => $limited,
        );
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
