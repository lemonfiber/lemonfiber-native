<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use function array_find;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\HandingOver;
use Modules\Kernel\Api\Hosting;
use Modules\Kernel\Api\HostingAgreed;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\Supervising;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Kernel\Api\WhatRunsUnattended;
use Modules\Kernel\Api\WhatTheHandoverDid;
use Modules\Operator\Internal\LooksAgainWhileOpen;
use Modules\Operator\Internal\NamesTheFormsToGuard;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowAHandoverIsAsked;
use Modules\Operator\Internal\Presenters\HowAHandoverReads;
use Modules\Operator\Internal\Presenters\HowHostingReads;
use Modules\Operator\Internal\ViewModels\WhatIsAskedOfACommand;
use Modules\Operator\Internal\ViewModels\WhatKeepsRunningTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhatOneUnattendedCommandSays;
use Modules\Operator\Internal\ViewModels\WhatTheHandoverShows;
use Modules\Wayfinding\Api\Screens\AsksAgain;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * What this machine keeps running when nobody is signed in.
 *
 * The question about the hours nobody was looking. Everything else this app
 * shows about a stack is true while somebody has it open; this is the one an
 * operator asks the morning after a reboot, and the one they cannot answer from
 * a phone any other way.
 *
 * **It asks once, when the frame is built, and holds what came back**, which is
 * {@see WhatStoppedComingIn}'s shape and what is required: one read per frame,
 * and a home network with a machine that may be asleep is the wrong thing to
 * talk to four times a second.
 *
 * **A machine that configures nothing is not a machine with nothing running.**
 * The two draw the same empty list, and only one of them invites an operator to
 * go looking for a switch. So the sentence saying what to do instead is a field
 * the template branches on rather than a row it might or might not have, and
 * the reading refuses a machine that claims the first and carries no sentence.
 *
 * **Handing a command over is offered here, as an act of its own.** Each row
 * offers keeping it running and taking it back, and neither is sent until the
 * operator has said yes to a question naming the command — {@see agree()} is
 * the only thing that sends, and it sends what was asked about. Nothing else on
 * this screen reaches the machine's service manager.
 *
 * **A command is handed over by its name alone.** A guard on the data location
 * installed again keeps the forms it guards, which the question names. One not
 * installed needs forms: the stack says which command takes them, and the
 * question then asks which. Nothing is guessed at from a command's name.
 *
 * **What came back is reported as the stack said it.** Where the command now
 * stands, whether it was started, where its words are written, every file
 * written or taken back, and whether it was a rehearsal — never *installed*,
 * which says nothing about whether anything is running it.
 *
 * **A machine with no manager offers neither.** The stack has already said it
 * cannot perform the act there, and the sentence saying what to do instead is
 * drawn in place of the controls.
 *
 * `Concealed` for the reason every stack-facing screen here is: what a house
 * runs is the household's business, and a diagnostic report is assembled from
 * what the operator chooses to send rather than from what a screen happened to
 * hold.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhatKeepsRunningHere extends NativeComponent
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use LooksAgainWhileOpen;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use FindsItsWayAround;
    use DrawsItsTemplate;
    use AsksAgain;
    use NamesTheFormsToGuard;

    public const string TEMPLATE = 'operator::what-keeps-running-here';

    /**
     * What came back, once the frame has asked.
     *
     * `public`, which is what `NativeComponent`'s property syncing needs to
     * reach: since 4.5.1 it writes only public, non-static properties, and a
     * screen whose state it cannot write silently stops holding what it thinks
     * it holds. It is also what fills the view's data, so the compiled
     * template finds the variable rather than an undefined one. The same
     * reason {@see WhatStoppedComingIn::$answered} gives.
     */
    public ?WhatKeepsRunningTurnedOutToBe $answered = null;

    /** What the operator has been asked about, where handing a command over is waiting on a yes. Public for {@see $answered}'s reason. */
    public ?HostingAgreed $asking = null;

    /** That question as it is drawn. Public for {@see $answered}'s reason. */
    public ?WhatIsAskedOfACommand $question = null;

    /** What came of the last handing over, until another is asked about. Public for {@see $answered}'s reason. */
    public ?WhatTheHandoverShows $handedOver = null;

    public function __construct(
        private readonly Hosting $hosting,
        private readonly SecureStorage $storage,
        protected readonly Supervising $supervising,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        private readonly Clock $clock,
    ) {}

    /**
     * Ask whether to hand the command of that name to this machine, or to
     * start it again where it is installed.
     *
     * Held rather than sent: {@see agree()} is the only thing that sends.
     */
    public function wouldInstall(string $named): void
    {
        $command = $this->listed($named);

        if ($command instanceof WhatOneUnattendedCommandSays) {
            $this->wouldYouLike(HandingOver::Install, $command, new HowAHandoverIsAsked()->install($command));
        }
    }

    /**
     * Ask whether to take the command of that name back off this machine.
     *
     * Held rather than sent, for {@see wouldInstall()}'s reason.
     */
    public function wouldRemove(string $named): void
    {
        $command = $this->listed($named);

        if ($command instanceof WhatOneUnattendedCommandSays) {
            $this->wouldYouLike(HandingOver::Remove, $command, new HowAHandoverIsAsked()->remove());
        }
    }

    /**
     * Carry out what the operator has just agreed to.
     *
     * It sends what was held and nothing a template passed in, so the command
     * that was asked about and the command that is handed over are the same
     * value. A command installed with forms is sent only once one is named.
     */
    public function agree(): void
    {
        $agreed = $this->asking;

        if (! $agreed instanceof HostingAgreed || ! $this->hasEveryChoice()) {
            return;
        }

        if ($this->question?->asksWhichForms === true) {
            $agreed = $agreed->forForms($this->theFormsNamed());
        }

        $this->asking = null;

        $stack = $this->stack();

        $this->handedOver = $this->storage->resume($stack->id())->either(
            held: fn(Session $session): WhatTheHandoverShows => $this->handOver($stack, $session, $agreed),
            notHeld: static fn(): WhatTheHandoverShows => new HowAHandoverReads()->signedOut($agreed->named()),
        );

        $this->answered = null;
    }

    /** Whether nothing is left to choose before the yes: it asks for no forms, or one is named. */
    public function hasEveryChoice(): bool
    {
        return $this->question?->asksWhichForms !== true || $this->choosing()->canStart;
    }

    /** Put the question away without doing anything about it. */
    public function neverMind(): void
    {
        $this->asking = null;
    }

    /**
     * What came back, asked once per frame.
     *
     * One accessor handing out the value rather than one per field, which is
     * {@see WhatStoppedComingIn::answer()}'s shape and its argument: a method
     * per field is a method this class spends on saying nothing.
     */
    public function answer(): WhatKeepsRunningTurnedOutToBe
    {
        return $this->answered ??= $this->ask();
    }

    /**
     * Resume the session, ask the machine, and flatten what came back.
     *
     * Split from {@see answer()} because the two are different questions — when
     * to ask, and what asking produced — and because `H8` counts the doors
     * either would otherwise have.
     */
    private function ask(): WhatKeepsRunningTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): WhatKeepsRunningTurnedOutToBe => $this->asked($stack, $session),
            notHeld: static fn(): WhatKeepsRunningTurnedOutToBe => new HowHostingReads()->signedOut(),
        );
    }

    /**
     * Hold the question about one command the listing carries.
     */
    private function wouldYouLike(HandingOver $doing, WhatOneUnattendedCommandSays $command, WhatIsAskedOfACommand $question): void
    {
        $this->handedOver = null;
        $this->formsAgain();
        $this->naming = [];
        $this->asking = HostingAgreed::to($doing, $command->name);
        $this->question = $question;
    }

    /**
     * The command of that name, where the listing offers handing one over.
     *
     * Built from what was read rather than from what the template passed: a
     * name the listing does not carry is not asked about, and neither is any
     * name on a machine where the stack said it cannot host anything.
     */
    private function listed(string $named): ?WhatOneUnattendedCommandSays
    {
        $answer = $this->answer();

        return $answer->handsOver
            ? array_find($answer->commands, static fn(WhatOneUnattendedCommandSays $command): bool => $command->name === $named)
            : null;
    }

    /** Hand it to the port, and fold whichever arm came back. */
    private function handOver(Stack $stack, Session $session, HostingAgreed $agreed): WhatTheHandoverShows
    {
        return $this->hosting->handOver($stack, $session, $agreed)->either(
            did: static fn(WhatTheHandoverDid $did): WhatTheHandoverShows => new HowAHandoverReads()->did($did),
            refused: static fn(ARefusalInItsWords $said): WhatTheHandoverShows => new HowAHandoverReads()->refused($agreed->named(), $said),
            met: function (Obstacle $why) use ($stack, $agreed, $session): WhatTheHandoverShows {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowAHandoverReads()->met($agreed->named(), $why);
            },
        );
    }

    /** What the machine said, or what the operator met instead. */
    private function asked(Stack $stack, Session $session): WhatKeepsRunningTurnedOutToBe
    {
        return $this->hosting->keptRunningOn($stack, $session)->either(
            keeps: fn(WhatRunsUnattended $running): WhatKeepsRunningTurnedOutToBe
                => new HowHostingReads()->this($running, $this->clock->now()),
            met: $this->lettingGoIfRefused($stack, $session, new HowHostingReads()->met(...)),
        );
    }
}
