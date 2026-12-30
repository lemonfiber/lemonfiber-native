<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Listed;
use Modules\Operator\Internal\ViewModels\TheSecretAsEnteredAsShown;
use Modules\Operator\Internal\ViewModels\TheSecretEntryTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/**
 * Where entering a secret has got to, as the template draws it, never with its value.
 */
final readonly class HowEnteringASecretReads
{
    /** Nothing has been entered yet. */
    public function notAsked(): TheSecretEntryTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::notAsked());
    }

    /** This phone holds no session for the stack. */
    public function signedOut(): TheSecretEntryTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::signedOut());
    }

    /** The stack is still at it. */
    public function running(): TheSecretEntryTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::running());
    }

    /** The stack has no outcome for it any more. */
    public function ended(?WhyTheWorkEnded $why): TheSecretEntryTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::ended($why));
    }

    /** The stack refused it, in its own words, which name the secret and never its value. */
    public function refused(ARefusalInItsWords $why): TheSecretEntryTurnedOutToBe
    {
        return new TheSecretEntryTurnedOutToBe(
            stands: WhereTheWorkStands::answered(),
            refused: new HowARefusalReads()->inItsWords($why),
            entered: null,
        );
    }

    /** What stood in the way of asking. */
    public function met(Obstacle $why): TheSecretEntryTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::met($why));
    }

    /** What entering it came to. */
    public function answered(TheSecretAsEntered $entered): TheSecretEntryTurnedOutToBe
    {
        return new TheSecretEntryTurnedOutToBe(
            stands: WhereTheWorkStands::answered(),
            refused: null,
            entered: new TheSecretAsEnteredAsShown(
                secret: $entered->secret(),
                whose: HowASettingIsShown::whose($entered->whose()),
                held: $entered->isHeld(),
                restarts: Listed::services($entered->reaches()->restarts()),
                starts: Listed::services($entered->reaches()->starts()),
                waiting: new HowAServiceWaitingReads()->these($entered->reaches()->leavesWaiting()),
                unrestarted: $entered->reaches()->unrestarted(),
                proofs: HowTheProofsOwedRead::afterAValueGiven()->came($entered->reaches()->proofs()),
                guards: new HowAMoveInPlaceReads()->guards($entered->followed()->guards()),
                unsettled: new HowStepsUnsettledRead()->after($entered->isHeld() && $entered->reaches()->heldThroughout(), $entered->followed()->unsettled()),
            ),
        );
    }


    private function without(WhereTheWorkStands $stands): TheSecretEntryTurnedOutToBe
    {
        return new TheSecretEntryTurnedOutToBe(stands: $stands, refused: null, entered: null);
    }
}
