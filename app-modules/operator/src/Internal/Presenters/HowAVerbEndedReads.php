<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function array_filter;
use function array_values;
use function count;
use function explode;

use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\TheInstallsAStartOffers;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\AsText;
use Modules\Operator\Internal\ViewModels\AnInstallOfferedAsShown;
use Modules\Operator\Internal\ViewModels\APortHeldAsShown;
use Modules\Operator\Internal\ViewModels\AServiceNotBackAsShown;
use Modules\Operator\Internal\ViewModels\HowTheVerbWent;
use Modules\Operator\Internal\ViewModels\TheProofsOwedAsShown;
use Modules\Operator\Internal\ViewModels\TheStepsUnsettledAsShown;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

use function sprintf;
use function trim;

/**
 * What became of a verb sent from the screen about one thing, as the template draws it.
 *
 * One method per state of following it, each saying only its own state.
 *
 * **A verb that brings services up is complete only where the report says
 * so**, which is {@see WhatTheVerbCameTo::broughtEverythingBack()}'s decision.
 * Anything short of it is said as not having brought everything back, with
 * every service short of running named beside its state. A stop is not judged
 * that way: leaving services down is what it was for.
 *
 * **A rehearsal is worded as what would happen**, in every sentence, and
 * what did not come back is not named for one, because nothing was brought
 * up to come back.
 */
final readonly class HowAVerbEndedReads
{
    /** Nothing was sent from this screen, so there is nothing to follow. */
    public function notAsked(): HowTheVerbWent
    {
        return $this->following(WhereTheWorkStands::notAsked());
    }

    /** This device no longer holds a session for the stack the verb was sent to. */
    public function signedOut(): HowTheVerbWent
    {
        return $this->following(WhereTheWorkStands::signedOut());
    }

    /** Sending it, or asking after it, met this instead. */
    public function met(Obstacle $why): HowTheVerbWent
    {
        return $this->following(WhereTheWorkStands::met($why));
    }

    /** The stack is still carrying it out. */
    public function running(): HowTheVerbWent
    {
        return $this->following(WhereTheWorkStands::running());
    }

    /** The stack has no outcome for it any more, which is not the same as it failing. */
    public function ended(?WhyTheWorkEnded $why): HowTheVerbWent
    {
        return $this->following(WhereTheWorkStands::ended($why));
    }

    /** What starting the new set of a switch came to; where the switch failed its command is the one it was to run, since the stack may have stopped before it. */
    public function ofASwitch(WhatTheVerbCameTo $report): HowTheVerbWent
    {
        return $this->reported($report, WhatToDoWithIt::Start, $report->ended()->hasFailed() ? 'stacks.command.was_to_run' : 'stacks.command.ran');
    }

    /** The stack's report of the verb, judged against what the verb was for. */
    public function done(WhatTheVerbCameTo $report, WhatToDoWithIt $verb): HowTheVerbWent
    {
        return $this->reported($report, $verb, 'stacks.command.ran');
    }

    /**
     * Each running service of another part that installing them stops and starts again, by its name.
     *
     * @return list<string>
     */
    public function startsAgain(TheInstallsAStartOffers $installs): array
    {
        $shown = [];

        foreach ($installs->restarts() as $service) {
            $shown[] = $service->named();
        }

        return $shown;
    }

    /** The report, with the heading over the command it carried out. */
    private function reported(WhatTheVerbCameTo $report, WhatToDoWithIt $verb, string $commandRan): HowTheVerbWent
    {
        $rehearsed = $report->was() === WhetherItWasRehearsed::Rehearsed;
        $because = $report->whetherItRan(
            ran: static fn(): AsText => AsText::nothing(),
            declined: static fn(string $why): AsText => AsText::of($why),
        )->said;
        $unstarted = $this->isUnstarted($report);
        $ran = $because === '' && ! $unstarted;
        $failed = $ran && $report->ended()->hasFailed();
        $wasToBringUp = $ran && ! $rehearsed && $verb->bringsSomethingUp();
        $command = $report->whetherItRan(
            ran: static fn(TheCommandLine $command): AsText => AsText::of($command->asTyped()),
            declined: static fn(): AsText => AsText::nothing(),
        )->said;

        return new HowTheVerbWent(
            stands: WhereTheWorkStands::answered(),
            wasRehearsed: $rehearsed,
            cameToSaid: match (true) {
                $unstarted => 'health.came_to.unstarted',
                $ran => $this->cameTo($report, $verb, $rehearsed),
                default => 'health.came_to.declined',
            },
            because: $because,
            amountsToSaid: $report->amountsTo(
                said: static fn(HowTheStackIsRunning $condition): AsText => AsText::of($condition->saidOnTheScreen()),
                unsaid: static fn(): AsText => AsText::nothing(),
            )->said,
            namesWhatDidNotComeBack: $wasToBringUp && ! $report->broughtEverythingBack(),
            notBack: $this->notBack($report->whatDidNotComeBack()),
            leftOutSaid: $rehearsed ? 'health.came_to.would_be_left_out' : 'health.came_to.left_out',
            leftOut: new HowWhatWasLeftOutReads()->of($report->leftOut()),
            portsHeld: $this->portsHeld($report->portsHeld()),
            editsKept: new HowAStackEditReads()->these($report->editsKept()),
            movesOnOffer: new HowAMoveInPlaceReads()->onOffer($report->movesInPlace()),
            guards: new HowAMoveInPlaceReads()->guards($report->besides()->followed()->guards()),
            installs: $this->installs($report->besides()->installs()),
            installOffer: $unstarted ? $report->offer()->either(named: AsText::of(...), none: AsText::nothing(...))->said : '',
            startsAgain: $this->startsAgain($report->besides()->installs()),
            withoutRender: [...$report->besides()->withoutRender()],
            whyNoRender: $report->besides()->whyNoRender(),
            commandSaid: $this->commandSaid($ran, $rehearsed, $commandRan),
            command: $command,
            proofs: HowTheProofsOwedRead::afterAStartOrAnUpdate()->came($report->besides()->proofs()),
            left: new HowWhatAVerbLeftReads()->of($report->besides()->left()),
            unsettled: $this->unsettled($report, $verb),
            failed: $failed,
            commandWrote: $this->lines($report->ended()->wrote()),
            fell: new HowWhatFellReads()->these($report->besides()->fell()),
        );
    }

    /**
     * Each part it offers to install.
     *
     * @return list<AnInstallOfferedAsShown>
     */
    private function installs(TheInstallsAStartOffers $installs): array
    {
        $shown = [];

        foreach ($installs as $install) {
            $shown[] = new AnInstallOfferedAsShown($install->plugin(), $install->why());
        }

        return $shown;
    }

    /** Whether it wrote and started nothing for want of a yes: it names installs, and ran no command. */
    private function isUnstarted(WhatTheVerbCameTo $report): bool
    {
        return count($report->besides()->installs()) > 0 && $report->whetherItRan(
            ran: static fn(): AsText => AsText::of('ran'),
            declined: static fn(string $why): AsText => AsText::of($why),
        )->said === '';
    }

    /** The heading over the command, in the tense the report allows, or none where nothing ran. */
    private function commandSaid(bool $ran, bool $rehearsed, string $commandRan): ?string
    {
        return match (true) {
            ! $ran => null,
            $rehearsed => 'stacks.command.will_run',
            default => $commandRan,
        };
    }

    /** Each step after it that did not come through, worded by whether it failed, held or cannot be said to have. */
    private function unsettled(WhatTheVerbCameTo $report, WhatToDoWithIt $verb): TheStepsUnsettledAsShown
    {
        $steps = $report->besides()->followed()->unsettled();

        return $report->ended()->hasFailed()
            ? new HowStepsUnsettledRead()->afterItFailed($steps)
            : new HowStepsUnsettledRead()->after((! $verb->bringsSomethingUp() || $report->broughtEverythingBack()) && $report->besides()->proofs()->heldThroughout(), $steps);
    }

    /**
     * What the command wrote, line by line, with no empty one.
     *
     * @return list<string>
     */
    private function lines(string $wrote): array
    {
        return array_values(array_filter(explode("\n", $wrote), static fn(string $line): bool => trim($line) !== ''));
    }

    /** What a verb that ran came to, in the tense the report allows. */
    private function cameTo(WhatTheVerbCameTo $report, WhatToDoWithIt $verb, bool $rehearsed): string
    {
        return match (true) {
            $rehearsed => 'health.came_to.rehearsed',
            $report->ended()->hasFailed() => 'health.came_to.failed',
            $verb->fetchesAhead() => 'health.came_to.fetched',
            ! $verb->bringsSomethingUp() => 'health.came_to.stopped',
            count($report->besides()->fell()) > 0 => 'health.came_to.not_all_stayed_up',
            ! $report->broughtEverythingBack() => 'health.came_to.not_everything_back',
            $report->besides()->proofs()->heldThroughout() => 'health.came_to.everything_back',
            default => 'health.came_to.not_all_as_it_should',
        };
    }

    /** @return list<AServiceNotBackAsShown> */
    private function notBack(WhereTheServicesEndedUp $services): array
    {
        $shown = [];

        foreach ($services as $service) {
            $shown[] = new AServiceNotBackAsShown($service->name(), $service->runs()->saidOnTheScreen());
        }

        return $shown;
    }

    /** @return list<APortHeldAsShown> */
    private function portsHeld(ThePortsHeld $ports): array
    {
        $shown = [];

        foreach ($ports as $held) {
            $shown[] = new APortHeldAsShown(sprintf('%d', $held->port()), $held->wantedBy(), $held->heldBy());
        }

        return $shown;
    }

    /** A state with no report to draw. */
    private function following(
        WhereTheWorkStands $stands,
    ): HowTheVerbWent {
        return new HowTheVerbWent(
            stands: $stands,
            wasRehearsed: false,
            cameToSaid: null,
            because: '',
            amountsToSaid: null,
            namesWhatDidNotComeBack: false,
            notBack: [],
            leftOutSaid: null,
            leftOut: [],
            portsHeld: [],
            editsKept: [],
            movesOnOffer: [],
            guards: [],
            installs: [],
            installOffer: '',
            startsAgain: [],
            withoutRender: [],
            whyNoRender: '',
            commandSaid: null,
            command: '',
            proofs: TheProofsOwedAsShown::none(),
        );
    }
}
