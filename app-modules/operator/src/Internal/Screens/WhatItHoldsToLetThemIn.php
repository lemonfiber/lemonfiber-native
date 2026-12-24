<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Closure;
use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantChange;
use Modules\Kernel\Api\AGrantChangeAgreed;
use Modules\Kernel\Api\AGrantNamed;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ChangingACredentialGrant;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\FollowingWhatIsPlaying;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ReplacingTheInternalCertificate;
use Modules\Kernel\Api\Safekeeping;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheCredentialsHeld;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\CredentialsFollowed;
use Modules\Operator\Internal\FollowsAJob;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowAGrantChangeReads;
use Modules\Operator\Internal\Presenters\HowAReplacementReads;
use Modules\Operator\Internal\Presenters\HowTheCredentialsRead;
use Modules\Operator\Internal\ReplacesTheInternalCertificate;
use Modules\Operator\Internal\ViewModels\TheCredentialsTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\TheGrantChangeTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\TheReplacementTurnedOutToBe;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use UnitEnum;

/**
 * The credentials a stack holds to let services in, each with the grants of it to third-party plugins, ending a grant, giving one that waits, and replacing the media server's internal certificate.
 *
 * Each state is drawn in its own words, so a stale credential, an invalid one
 * and one mid-rotation are three different rows. A credential nothing uses
 * says so. What the store protects against, and what it does not, closes the
 * list.
 *
 * **It sets, changes and shows no value.** None reaches this app, and a
 * credential's value is set at the machine. A grant is ended, or one waiting
 * is given, by reading what that would restart first, and the yes carries the
 * offer that reading named; the answer replaces what was read. Opened at a
 * waiting grant's name, it reads giving that one at once. The media server's internal
 * certificate is replaced the same way, through
 * {@see ReplacesTheInternalCertificate}: the core makes it on the machine,
 * and it is not the certificate this app pinned for the stack.
 *
 * `Concealed` for the reason every stack-facing screen here is.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhatItHoldsToLetThemIn extends NativeComponent implements AwaitsAnOutcome
{
    use NamesTheWordsItDraws;
    use WritesItsTaps;
    use ReplacesTheInternalCertificate;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    /** @use FollowsAJob<TheGrantChangeTurnedOutToBe|TheReplacementTurnedOutToBe> */
    use FollowsAJob, FindsItsWayAround {
        FollowsAJob::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::what-it-holds-to-let-them-in';

    /** Every credential and grant, as last read or as ending or giving a grant answered. */
    public ?TheCredentialsHeld $held = null;

    /** The grant being ended or given, while one is. */
    public ?ACredentialGrant $changingIt = null;

    /** Whether it is being ended or given, as the action asking it is named; blank while neither is. */
    public string $changing = '';

    /** What the stack read of that change, which is what a yes agrees to. */
    public ?AGrantChange $reading = null;

    /** The grant this screen was opened to give, by name, once giving it was asked; blank before. */
    public string $openedFor = '';

    public function __construct(
        private readonly Safekeeping $safekeeping,
        private readonly ChangingACredentialGrant $changingGrants,
        protected readonly ReplacingTheInternalCertificate $replacingIt,
        protected readonly FollowingWhatIsPlaying $playing,
        private readonly Clock $clock,
        private readonly SecureStorage $storage,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
    ) {}

    /** What came back, after where ending or giving a grant or replacing the certificate has got to; the machine is asked only where nothing it said is held. */
    public function answer(): TheCredentialsTurnedOutToBe
    {
        $this->howItIsGoing();
        $this->howTheReplacementGoes();
        $answered = $this->ask();
        $this->giveWhatItWasOpenedFor();

        return $answered;
    }

    /** Ask what ending the grant at that place would do; anywhere else, for one waiting for a grant, or while work runs, nothing is asked. */
    public function revoke(int $which): void
    {
        $this->askToChange(ChangingAGrant::Revoke, $which, WhetherAGrantCrosses::Granted);
    }

    /** Ask what giving the grant waiting at that place would do, giving nothing yet; anywhere else, for one granted, or while work runs, nothing is asked. */
    public function give(int $which): void
    {
        $this->askToChange(ChangingAGrant::Give, $which, WhetherAGrantCrosses::Waiting);
    }

    /** Make the change the reading on the screen described; anywhere else, nothing is sent. */
    public function agree(): void
    {
        $grant = $this->changingIt;
        $how = ChangingAGrant::tryFrom($this->changing);
        $reading = $this->reading;

        if (! $grant instanceof ACredentialGrant || ! $how instanceof ChangingAGrant || ! $reading instanceof AGrantChange || ! $reading->readsAChangeOf($how, $grant) || ! $reading->grant()->isOffered()) {
            return;
        }

        $agreed = AGrantChangeAgreed::after($reading, $how, $grant);
        $this->reading = null;
        $this->forget(CredentialsFollowed::TheGrantChange);
        $this->reported($this->put(fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->changingGrants->change($stack, $session, $agreed)), CredentialsFollowed::TheGrantChange);
    }

    /** Read the credentials and grants again, because the operator said so. */
    public function again(): void
    {
        $this->held = null;
    }

    /** Leave ending or giving a grant or replacing the certificate, back to the list as last read. */
    public function backToTheCredentials(): void
    {
        $this->changingIt = null;
        $this->changing = '';
        $this->reading = null;
        $this->forget(CredentialsFollowed::TheGrantChange);
        $this->leaveTheReplacement();
    }

    /** Where ending or giving a grant has got to, asked once per frame. */
    public function howItIsGoing(): TheGrantChangeTurnedOutToBe
    {
        $report = $this->whatBecameOfTheJob(CredentialsFollowed::TheGrantChange);

        return $report instanceof TheGrantChangeTurnedOutToBe ? $report : new HowAGrantChangeReads()->notAsked();
    }

    protected function whatBecameOfIt(Stack $stack, Session $session, Job $job, UnitEnum $for): TheGrantChangeTurnedOutToBe|TheReplacementTurnedOutToBe
    {
        return match (CredentialsFollowed::asked($for)) {
            CredentialsFollowed::TheGrantChange => $this->whatTheChangeCameTo($stack, $session, $job),
            CredentialsFollowed::TheReplacement => $this->whatTheReplacementCameTo($stack, $session, $job),
        };
    }

    protected function whileNothingIsFollowed(UnitEnum $for): TheGrantChangeTurnedOutToBe|TheReplacementTurnedOutToBe
    {
        return match (CredentialsFollowed::asked($for)) {
            CredentialsFollowed::TheGrantChange => new HowAGrantChangeReads()->notAsked(),
            CredentialsFollowed::TheReplacement => new HowAReplacementReads()->notAsked(),
        };
    }

    protected function withoutASession(UnitEnum $for): TheGrantChangeTurnedOutToBe|TheReplacementTurnedOutToBe
    {
        return match (CredentialsFollowed::asked($for)) {
            CredentialsFollowed::TheGrantChange => new HowAGrantChangeReads()->signedOut(),
            CredentialsFollowed::TheReplacement => new HowAReplacementReads()->signedOut(),
        };
    }

    /** What became of the change followed; none is asked after where no change is held. */
    private function whatTheChangeCameTo(Stack $stack, Session $session, Job $job): TheGrantChangeTurnedOutToBe
    {
        $how = ChangingAGrant::tryFrom($this->changing);

        return $how instanceof ChangingAGrant ? $this->shown($this->changingGrants->whatBecameOf($stack, $session, $job, $how), $stack, $session) : new HowAGrantChangeReads()->notAsked();
    }

    /** Ask what that change to the grant at that place would do, where the grant there stands as the change needs and no work runs. */
    private function askToChange(ChangingAGrant $how, int $which, WhetherAGrantCrosses $standing): void
    {
        $grant = $this->theGrantAt($which);

        if ($this->awaitsAnOutcome() || ! $grant instanceof ACredentialGrant || $grant->state() !== $standing || ! $grant->isOffered()) {
            return;
        }

        $this->backToTheCredentials();
        $this->changingIt = $grant;
        $this->changing = $how->value;
        $this->reported($this->put(fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->changingGrants->read($stack, $session, $how, $grant)), CredentialsFollowed::TheGrantChange);
    }

    /** Ask what giving the waiting grant the screen was opened at would do, once, after the grants are read; a name that is no waiting grant asks nothing. */
    private function giveWhatItWasOpenedFor(): void
    {
        $named = $this->around->aboutOn($this);

        if ($named === '' || $this->openedFor === $named || ! $this->held instanceof TheCredentialsHeld) {
            return;
        }

        $this->openedFor = $named;

        foreach ($this->held->grants() as $at => $grant) {
            if (AGrantNamed::called($named)->names($grant)) {
                $this->give($at);

                return;
            }
        }
    }

    /** The grant at that place among those last read, or none. */
    private function theGrantAt(int $which): ?ACredentialGrant
    {
        $found = null;

        foreach ($this->held instanceof TheCredentialsHeld ? $this->held->grants() : [] as $at => $grant) {
            $found = $at === $which ? $grant : $found;
        }

        return $found;
    }

    /** Resume the session, ask the machine, and flatten what came back. */
    private function ask(): TheCredentialsTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheCredentialsTurnedOutToBe => $this->asked($stack, $session),
            notHeld: static fn(): TheCredentialsTurnedOutToBe => new HowTheCredentialsRead()->signedOut(),
        );
    }

    /** What the machine said it holds, or what the operator met instead; what ending or giving a grant answered stands for it. */
    private function asked(Stack $stack, Session $session): TheCredentialsTurnedOutToBe
    {
        $held = $this->held;

        if ($held instanceof TheCredentialsHeld) {
            return new HowTheCredentialsRead()->these($held, $this->clock->now());
        }

        return $this->safekeeping->heldOn($stack, $session)->either(
            found: function (TheCredentialsHeld $held): TheCredentialsTurnedOutToBe {
                $this->held = $held;

                return new HowTheCredentialsRead()->these($held, $this->clock->now());
            },
            met: $this->lettingGoIfRefused($stack, $session, new HowTheCredentialsRead()->met(...)),
        );
    }

    /**
     * One act put to the stack, with the session this device holds for it.
     *
     * @param Closure(Stack, Session): WhatBecameOfTheWork<WhatAGrantChangeCameTo> $asking
     */
    private function put(Closure $asking): TheGrantChangeTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheGrantChangeTurnedOutToBe => $this->shown($asking($stack, $session), $stack, $session),
            notHeld: static fn(): TheGrantChangeTurnedOutToBe => new HowAGrantChangeReads()->signedOut(),
        );
    }

    /**
     * What the stack said, as the screen draws it, holding what to follow or to agree to.
     *
     * Every answer carries the credentials and grants as they stand, which
     * replace what was read. A refusal reads them again, so a grant already
     * ended is drawn as gone.
     *
     * @param WhatBecameOfTheWork<WhatAGrantChangeCameTo> $became
     */
    private function shown(WhatBecameOfTheWork $became, Stack $stack, Session $session): TheGrantChangeTurnedOutToBe
    {
        return $became->either(
            underway: function (Job $job): TheGrantChangeTurnedOutToBe {
                $this->follow($job, CredentialsFollowed::TheGrantChange);

                return new HowAGrantChangeReads()->running();
            },
            answered: function (WhatAGrantChangeCameTo $came): TheGrantChangeTurnedOutToBe {
                $this->held = $came->held();
                $this->reading = $came->change();

                return new HowAGrantChangeReads()->answered($came, $this->clock->now());
            },
            ended: static fn(?WhyTheWorkEnded $why): TheGrantChangeTurnedOutToBe => new HowAGrantChangeReads()->ended($why),
            refused: function (ARefusalInItsWords $why): TheGrantChangeTurnedOutToBe {
                $this->held = null;

                return new HowAGrantChangeReads()->refused($why);
            },
            met: function (Obstacle $why) use ($stack, $session): TheGrantChangeTurnedOutToBe {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowAGrantChangeReads()->met($why);
            },
        );
    }
}
