<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Listed;
use Modules\Operator\Internal\TheNamesOfYours;
use Modules\Operator\Internal\ViewModels\AGrantChangeAsShown;
use Modules\Operator\Internal\ViewModels\AGrantChangeSays;
use Modules\Operator\Internal\ViewModels\AnEndAsShown;
use Modules\Operator\Internal\ViewModels\TheGrantChangeTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/**
 * Where ending or giving a grant has got to, as the template draws it.
 */
final readonly class HowAGrantChangeReads
{
    /** Nothing has been asked yet. */
    public function notAsked(): TheGrantChangeTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::notAsked());
    }

    /** This phone holds no session for the stack. */
    public function signedOut(): TheGrantChangeTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::signedOut());
    }

    /** The stack is still at it. */
    public function running(): TheGrantChangeTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::running());
    }

    /** The stack has no outcome for it any more. */
    public function ended(?WhyTheWorkEnded $why): TheGrantChangeTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::ended($why));
    }

    /** The stack refused it, in its own words. */
    public function refused(ARefusalInItsWords $why): TheGrantChangeTurnedOutToBe
    {
        return new TheGrantChangeTurnedOutToBe(stands: WhereTheWorkStands::answered(), refused: new HowARefusalReads()->inItsWords($why), change: null);
    }

    /** What stood in the way of asking. */
    public function met(Obstacle $why): TheGrantChangeTurnedOutToBe
    {
        return $this->without(WhereTheWorkStands::met($why));
    }

    /** What the stack read of ending or giving the grant, or what that came to, dated against the frame's moment. */
    public function answered(WhatAGrantChangeCameTo $came, Instant $now): TheGrantChangeTurnedOutToBe
    {
        $change = $came->change();
        $names = TheNamesOfYours::in($came->held());

        return new TheGrantChangeTurnedOutToBe(
            stands: WhereTheWorkStands::answered(),
            refused: null,
            change: new AGrantChangeAsShown(
                how: $change->how()->value,
                wasDone: $change->wasDone(),
                says: $this->says($change->how(), $change->grant()->whose()),
                said: new HowAGrantedCredentialReads($names)->changed($change->grant()),
                grant: new HowAGrantReads($names)->one($change->grant(), null, $now),
                restarts: Listed::services($change->restarts()),
                unrestarted: $change->unrestarted(),
                leaves: self::leaves($change->leaves()),
            ),
        );
    }

    /** What ending a grant leaves with the plugin, as a template draws it wherever a grant is shown ended. */
    public static function leaves(WhatAnEndLeaves $leaves): AnEndAsShown
    {
        return new AnEndAsShown(mayStillHold: $leaves->mayStillHold(), rotate: $leaves->rotate());
    }


    private function without(WhereTheWorkStands $stands): TheGrantChangeTurnedOutToBe
    {
        return new TheGrantChangeTurnedOutToBe(stands: $stands, refused: null, change: null);
    }

    /** The keys a change of that kind is said in, to a grant of a service's credential or of the operator's own. */
    private function says(ChangingAGrant $how, WhoseCredentialItIs $whose): AGrantChangeSays
    {
        return match ($how) {
            ChangingAGrant::Give => new AGrantChangeSays(
                reading: 'stacks.credentials.give.reading',
                done: 'stacks.credentials.give.done',
                restarts: 'stacks.credentials.give.restarts',
                stays: $whose === WhoseCredentialItIs::TheOperators ? 'stacks.credentials.give.stays_yours' : 'stacks.credentials.give.stays',
                agree: 'stacks.credentials.give.agree',
            ),
            ChangingAGrant::Revoke => new AGrantChangeSays(
                reading: 'stacks.credentials.revoke.reading',
                done: 'stacks.credentials.revoke.done',
                restarts: 'stacks.credentials.revoke.restarts',
                stays: $whose === WhoseCredentialItIs::TheOperators ? 'stacks.credentials.revoke.stays_yours' : 'stacks.credentials.revoke.stays',
                agree: 'stacks.credentials.revoke.agree',
            ),
        };
    }
}
