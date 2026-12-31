<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\TheCodesDrawn;
use Modules\Operator\Internal\ViewModels\ALineToSay;
use Modules\Operator\Internal\ViewModels\AnInvitationAsShown;
use Modules\Operator\Internal\ViewModels\AnInvitationToHandAsShown;
use Modules\Operator\Internal\ViewModels\ARefusalAsShown;
use Modules\Operator\Internal\ViewModels\AWayInAsShown;
use Modules\Operator\Internal\ViewModels\TheAddressesToHandOver;
use Modules\Operator\Internal\ViewModels\TheInvitationTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhatWasGrantedAsShown;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/**
 * Where asking somebody in has got to, as the fields a screen draws.
 *
 * `F2`: data in, view model out. One method per state, each saying only its
 * own, so a template never reads an address off a rehearsal or off somebody
 * who has already joined.
 */
final readonly class HowTheInvitationReads
{
    /** Nothing has been asked yet. */
    public function notAsked(): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::notAsked(), '');
    }

    /** What was typed is not something to ask with, and nothing was sent. */
    public function notAskable(string $why): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::answered(), '', notAskable: $why);
    }

    /** This device no longer holds a session for the stack. */
    public function signedOut(string $name): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::signedOut(), $name);
    }

    /** The stack is still carrying it out. */
    public function running(string $name): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::running(), $name);
    }

    /** The stack has no outcome for it any more, which is not the same as refusing it. */
    public function ended(?WhyTheWorkEnded $why, string $name): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::ended($why), $name);
    }

    /** The stack refused, and this is its reason. */
    public function refused(ARefusalInItsWords $because, string $name): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::answered(), $name, refusal: new HowARefusalReads()->inItsWords($because));
    }

    /** Asking, or asking after it, met this instead. */
    public function met(Obstacle $why, string $name): TheInvitationTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::met($why), $name);
    }

    /**
     * The invitation the stack answered, with each address drawn as a code where there is one to hand over.
     *
     * The codes are passed in rather than made here, because making one is a
     * port's work and a presenter asks nothing of anybody.
     */
    public function answered(AnInvitation $invitation, TheCodesDrawn $drawn, Instant $now): TheInvitationTurnedOutToBe
    {
        $toHand = $invitation->toHand();
        $somethingToHand = $invitation->standing()->leavesSomethingToHandOver();
        $handsOver = ! $invitation->wasRehearsed() && $somethingToHand;

        return new TheInvitationTurnedOutToBe(
            stands: WhereTheWorkStands::answered(),
            refusal: null,
            askedFor: $toHand->name(),
            notAskable: '',
            invitation: new AnInvitationAsShown(
                rehearsed: $invitation->wasRehearsed(),
                mayBeSent: $invitation->wasRehearsed() && $somethingToHand && $invitation->isOffered(),
                notOffered: $invitation->wasRehearsed() && ! $invitation->isOffered() ? TheWordsForSomethingElse::NOT_OFFERED : '',
                standingSaid: $this->standingSaid($invitation),
                askingSaid: $invitation->linked()->saidOnTheScreen(),
                toHand: $handsOver ? $this->handedOver($toHand, $drawn) : $this->notHandedOver($toHand, $somethingToHand),
                granted: $invitation->granted(
                    these: $this->granted(...),
                    nothing: WhatWasGrantedAsShown::nothing(...),
                ),
                withdrawn: $this->listed($invitation->withdrawn()),
                withdrawnSaid: $invitation->wasRehearsed() ? 'stacks.invitation.would_withdraw' : 'stacks.invitation.withdrew',
                suspended: $this->listed($invitation->suspended()),
                suspendedSaid: $invitation->wasRehearsed() ? 'stacks.invitation.would_switch_off' : 'stacks.invitation.switched_off',
                wayIn: $this->wayIn($invitation, $drawn, $now),
                signedOut: new HowSigningOutReads()->of($invitation),
                elsewhere: $this->elsewhere($invitation),
                wasSharedBefore: $this->wasSharedBefore($invitation),
            ),
        );
    }

    /** Whether it is accepted at a host outside the stack, which nobody already in is asked to do. */
    private function isAcceptedElsewhere(AnInvitation $invitation): bool
    {
        return $invitation->standing()->leavesSomethingToHandOver() && $invitation->accepting()->isElsewhere();
    }

    private function standingSaid(AnInvitation $invitation): string
    {
        return $this->isAcceptedElsewhere($invitation) ? 'stacks.invitation.elsewhere.invited' : $invitation->standing()->saidOnTheScreen();
    }

    private function elsewhere(AnInvitation $invitation): ?ALineToSay
    {
        return $this->isAcceptedElsewhere($invitation) ? new ALineToSay('stacks.invitation.elsewhere.accepts', ['host' => $invitation->accepting()->host()]) : null;
    }

    private function wasSharedBefore(AnInvitation $invitation): bool
    {
        return $this->isAcceptedElsewhere($invitation) && $invitation->accepting()->wasSharedBefore();
    }

    /** What they get in with, or nothing where nothing is handed over. */
    private function wayIn(AnInvitation $invitation, TheCodesDrawn $drawn, Instant $now): ?AWayInAsShown
    {
        return $invitation->wasRehearsed() || ! $invitation->standing()->leavesSomethingToHandOver() ? null : new HowAWayInReads()->handed($invitation, $drawn, $now);
    }

    /** What is handed over, with each address and the code of it; it lapses, since anybody it is handed to has not joined. */
    private function handedOver(AnInvitationToHand $toHand, TheCodesDrawn $drawn): AnInvitationToHandAsShown
    {
        return new AnInvitationToHandAsShown(
            name: $toHand->name(),
            url: $toHand->address()->url(),
            caution: $toHand->address()->caution(),
            hours: $toHand->hours(),
            unjoinable: $toHand->address()->whyNotJoinable(),
            lapses: true,
            handed: new TheAddressesToHandOver(
                code: new HowACodeReads()->squares($drawn->for($toHand->address())),
                joins: $toHand->address()->join(),
                joinCode: new HowACodeReads()->squares($drawn->for($toHand->address()->joining())),
            ),
        );
    }

    /** What would be handed over, on a rehearsal or for somebody who has joined: no address to hand and no code of one. */
    private function notHandedOver(AnInvitationToHand $toHand, bool $lapses): AnInvitationToHandAsShown
    {
        return new AnInvitationToHandAsShown(
            name: $toHand->name(),
            url: $toHand->address()->url(),
            caution: $toHand->address()->caution(),
            hours: $toHand->hours(),
            unjoinable: $toHand->address()->whyNotJoinable(),
            lapses: $lapses,
        );
    }

    /** What was written on the account, as the rows that draw it. */
    private function granted(WhatWasGranted $granted): WhatWasGrantedAsShown
    {
        $libraries = [];

        foreach ($granted->libraries() as $library) {
            $libraries[] = $library;
        }

        return new WhatWasGrantedAsShown(
            wroteNothing: false,
            libraries: $libraries,
            limit: $granted->limit(),
            unratedSaid: $granted->unrated()->saidOnTheScreen(),
            requestingSaid: $granted->requesting()->saidOnTheScreen(),
            askingSaid: $granted->asking(
                heldTo: static fn(HowTheHouseholdAsks $policy): ALineToSay => new ALineToSay(match ($policy) {
                    HowTheHouseholdAsks::Trusted => 'stacks.invitation.held_to.trusted',
                    HowTheHouseholdAsks::WithinALimit => 'stacks.invitation.held_to.within-a-limit',
                    HowTheHouseholdAsks::EverythingWaits => 'stacks.invitation.held_to.everything-waits',
                    HowTheHouseholdAsks::Something => TheWordsForSomethingElse::SAID,
                }, []),
                untold: static fn(): ALineToSay => new ALineToSay('stacks.invitation.held_to.untold', []),
            )->key,
            filtering: $granted->filtering(),
        );
    }

    /** A state with no invitation in it. */
    private function without(
        WhereTheWorkStands $stands,
        string $name,
        ?ARefusalAsShown $refusal = null,
        string $notAskable = '',
    ): TheInvitationTurnedOutToBe {
        return new TheInvitationTurnedOutToBe(
            stands: $stands,
            refusal: $refusal,
            askedFor: $name,
            notAskable: $notAskable,
            invitation: null,
        );
    }

    /**
     * Each name, in the order the stack gave them.
     *
     * @param iterable<string> $names
     *
     * @return list<string>
     */
    private function listed(iterable $names): array
    {
        $listed = [];

        foreach ($names as $name) {
            $listed[] = $name;
        }

        return $listed;
    }
}
