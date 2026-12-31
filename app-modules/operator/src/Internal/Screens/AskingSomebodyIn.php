<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Closure;
use Illuminate\Contracts\Translation\Translator;
use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationAgreed;
use Modules\Kernel\Api\AnInvitationAskedFor;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\Encoding;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\Inviting;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Sharing;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Kernel\Api\WhetherACodeIsWanted;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\ChoosesWhatAnInvitationAsks;
use Modules\Operator\Internal\FollowsOneJobAtATime;
use Modules\Operator\Internal\GivesANewWayIn;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\PassesAnInvitationOn;
use Modules\Operator\Internal\Presenters\HowAWayInReads;
use Modules\Operator\Internal\Presenters\HowTheInvitationReads;
use Modules\Operator\Internal\Presenters\HowWhoIsInReads;
use Modules\Operator\Internal\TheCodesDrawn;
use Modules\Operator\Internal\ViewModels\TheInvitationTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WherePeopleSignInAsShown;
use Modules\Operator\Internal\ViewModels\WhoIsInTurnedOutToBe;
use Modules\Operator\Internal\WhatTheInvitationIsAskedWith;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

use function trim;

/**
 * Asking somebody in: who is in already, what an invitation would grant, sending it, and handing it over.
 *
 * **It opens on who is in.** The one reading a frame asks for is everybody the
 * media server holds an account for, joined or still invited, so an operator
 * asking somebody in sees first whether they are in already, and a password is
 * taken off by picking the person rather than by spelling them.
 *
 * **Nothing is made until the operator has seen what it would make.** The
 * first tap asks the stack to rehearse the invitation, and what comes back —
 * the libraries, the limit, unrated material, whether they may ask, how long
 * it stands, and what would be taken back on the way past — is drawn before
 * anything else is offered. The yes is a second tap, and it sends the request
 * the rehearsal was asked with rather than whatever is in the fields now.
 *
 * **Every answer is work the stack names and this follows** through
 * {@see FollowsOneJobAtATime}: while it runs the screen shows what the job says.
 *
 * **The address is handed over as it came**: as text, as a code another phone
 * scans off this one's screen, and through the device's own sharing with the
 * stack's caution beside it. Nothing here sends anything to anybody.
 *
 * **A new way in is given by picking the person**, and only a person the
 * reading listed. Nothing on this screen shows, sets or carries a password.
 *
 * `Concealed` for the reason every stack-facing screen here is, and because an
 * invitation's address is a way in to somebody's household.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class AskingSomebodyIn extends NativeComponent implements AwaitsAnOutcome
{
    use NamesTheWordsItDraws;
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use ChoosesWhatAnInvitationAsks;
    use GivesANewWayIn;
    use PassesAnInvitationOn;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    /** @use FollowsOneJobAtATime<TheInvitationTurnedOutToBe> */
    use FollowsOneJobAtATime, FindsItsWayAround {
        FollowsOneJobAtATime::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::asking-somebody-in';

    /** What the last invitation was asked with, which is what a yes sends. */
    public ?AnInvitationAskedFor $asked = null;

    /** The invitation the stack last answered, rehearsed or carried out. */
    public ?AnInvitation $invitation = null;

    /** Who the work in hand is about, which every report on it is drawn with. */
    public string $about = '';

    /** Who is in, once this frame has asked. Public for {@see WhatIsRunningHere::$answered}'s reason. */
    public ?WhoIsInTurnedOutToBe $answered = null;

    public function __construct(
        private readonly Inviting $inviting,
        private readonly Encoding $encoding,
        protected readonly Sharing $sharing,
        private readonly SecureStorage $storage,
        protected readonly TheWayAround $around,
        protected readonly Translator $catalogue,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
        private readonly Clock $clock,
    ) {}

    /**
     * Open with a name already typed, where another screen sent somebody here for them.
     *
     * Only the field is filled: nothing is asked until the operator taps.
     */
    public function mount(?string $about = null): void
    {
        if ($about === null || trim($about) === '') {
            return;
        }

        $this->name = $about;
    }

    /**
     * Ask again, which an obstacle must not take away.
     *
     * Asks after the work being followed where there is some; otherwise it
     * puts the fields back in front of the operator, who asks by tapping. A
     * request that never reached the stack is not sent again on its own.
     */
    public function again(): void
    {
        $this->askAfterAgain();
        $this->answered = null;
    }

    /** Leave the answer and start over, keeping what was typed. */
    public function startAgain(): void
    {
        $this->asked = null;
        $this->invitation = null;
        $this->passedOn = null;
        $this->theCodeGoesAlong = false;
        $this->reset = null;
        $this->neverMind();
        $this->forget();
    }

    /**
     * Ask the stack what inviting them would come to, making nothing.
     *
     * What was typed becomes the request here, and a name left blank or an
     * age that is not a number is said on the screen rather than sent.
     */
    public function offer(): void
    {
        if ($this->answered?->signsIn instanceof WherePeopleSignInAsShown) {
            return;
        }

        $this->startAgain();

        $this->reported(WhatTheInvitationIsAskedWith::from($this->name, $this->libraries, $this->age, $this->unrated)->either(
            asked: fn(AnInvitationAskedFor $asked): TheInvitationTurnedOutToBe => $this->put(
                $asked->name(),
                function (Stack $stack, Session $session) use ($asked): WhatBecameOfTheWork {
                    $this->asked = $asked->giving($this->inviteGivesACode ? WhetherACodeIsWanted::Wanted : WhetherACodeIsWanted::Unwanted);

                    return $this->inviting->wouldInvite($stack, $session, $this->asked);
                },
            ),
            notAskable: static fn(string $why): TheInvitationTurnedOutToBe => new HowTheInvitationReads()->notAskable($why),
        ));
    }

    /**
     * Invite them, as the rehearsal on the screen described.
     *
     * Reached only beneath a rehearsal that leaves something to hand over; a
     * tap from anywhere else does nothing, rather than sending a request
     * nobody was shown.
     */
    public function send(): void
    {
        $asked = $this->asked;
        $offered = $this->invitation;

        if (! $asked instanceof AnInvitationAskedFor || ! $offered instanceof AnInvitation || ! $offered->wasRehearsed() || ! $offered->standing()->leavesSomethingToHandOver() || ! $offered->isOffered() || $this->answered?->signsIn instanceof WherePeopleSignInAsShown) {
            return;
        }

        $agreed = AnInvitationAgreed::after($asked, $offered);
        $this->invitation = null;
        $this->forget();
        $this->reported($this->put(
            $asked->name(),
            fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->inviting->invite($stack, $session, $agreed),
        ));
    }

    /** Who is in, asked once per frame. */
    public function answer(): WhoIsInTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->answered ??= $this->storage->resume($stack->id())->either(
            held: function (Session $session) use ($stack): WhoIsInTurnedOutToBe {
                $found = $this->inviting->whoIsIn($stack, $session);
                $there = $found->wherePeopleSignIn();

                return new HowWhoIsInReads()->signingIn($found->either(
                    found: fn(TheMembers $members): WhoIsInTurnedOutToBe => new HowWhoIsInReads()->these($members, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowWhoIsInReads()->met(...)),
                ), $there, TheCodesDrawn::of($this->encoding, $there->address()));
            },
            notHeld: static fn(): WhoIsInTurnedOutToBe => new HowWhoIsInReads()->signedOut(),
        );
    }

    /** Where asking has got to, asked once per frame. */
    public function howItIsGoing(): TheInvitationTurnedOutToBe
    {
        return $this->whatBecameOfTheJob();
    }

    protected function ask(string $name, Closure $asking): void
    {
        $this->reported($this->put($name, $asking));
    }

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheInvitationTurnedOutToBe
    {
        return $this->shown($this->inviting->whatBecameOf($stack, $session, $job), $stack, $session, $this->about);
    }

    protected function whileNoJobIsFollowed(): TheInvitationTurnedOutToBe
    {
        return new HowTheInvitationReads()->notAsked();
    }

    protected function withNoSessionHeld(): TheInvitationTurnedOutToBe
    {
        return new HowTheInvitationReads()->signedOut($this->about);
    }

    /**
     * One act put to the stack, with the session this device holds for it.
     *
     * @param Closure(Stack, Session): WhatBecameOfTheWork<AnInvitation> $asking
     */
    private function put(string $name, Closure $asking): TheInvitationTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheInvitationTurnedOutToBe => $this->shown($asking($stack, $session), $stack, $session, $name),
            notHeld: static fn(): TheInvitationTurnedOutToBe => new HowTheInvitationReads()->signedOut($name),
        );
    }

    /**
     * What the stack said, as the screen draws it, holding what to follow or to agree to.
     *
     * @param WhatBecameOfTheWork<AnInvitation> $became
     */
    private function shown(WhatBecameOfTheWork $became, Stack $stack, Session $session, string $name): TheInvitationTurnedOutToBe
    {
        return $became->either(
            underway: function (Job $job) use ($name): TheInvitationTurnedOutToBe {
                $this->follow($job);
                $this->about = $name;

                return new HowTheInvitationReads()->running($name);
            },
            answered: function (AnInvitation $invitation): TheInvitationTurnedOutToBe {
                $this->invitation = $invitation;

                if (! $invitation->wasRehearsed()) {
                    $this->answered = null;
                }

                return new HowTheInvitationReads()->answered($invitation, TheCodesDrawn::of($this->encoding, new HowAWayInReads()->page($invitation), $invitation->toHand()->address()->joining(), $invitation->toHand()->address()), $this->clock->now());
            },
            ended: function (?WhyTheWorkEnded $why) use ($name): TheInvitationTurnedOutToBe {
                $this->answered = null;

                return new HowTheInvitationReads()->ended($why, $name);
            },
            refused: function (ARefusalInItsWords $because) use ($name): TheInvitationTurnedOutToBe {
                $this->answered = null;

                return new HowTheInvitationReads()->refused($because, $name);
            },
            met: function (Obstacle $why) use ($stack, $session, $name): TheInvitationTurnedOutToBe {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowTheInvitationReads()->met($why, $name);
            },
        );
    }
}
