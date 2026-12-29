<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\WherePeopleSignIn;
use Modules\Operator\Internal\TheCodesDrawn;
use Modules\Operator\Internal\ViewModels\AMemberAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\WherePeopleSignInAsShown;
use Modules\Operator\Internal\ViewModels\WhoIsInTurnedOutToBe;

/**
 * Who is in the household, as the rows a screen draws.
 *
 * `F2`: data in, view model out.
 */
final readonly class HowWhoIsInReads
{
    /** This device no longer holds a session for that stack. */
    public function signedOut(): WhoIsInTurnedOutToBe
    {
        return new WhoIsInTurnedOutToBe(HowTheReadingWent::theSessionEnded(), []);
    }

    /** The stack answered, and these are its members. */
    public function these(TheMembers $members, Instant $now): WhoIsInTurnedOutToBe
    {
        $rows = [];

        foreach ($members as $member) {
            $rows[] = new AMemberAsShown(
                name: $member->name(),
                standingSaid: $member->standingSaysMore() ? $member->saidOnTheScreen() : '',
                getsIn: new HowTheyGetInReads()->at($member->getsIn(), $now),
            );
        }

        $remarks = [];

        foreach ($members->remarks() as $remark) {
            $remarks[] = $remark->shown();
        }

        return new WhoIsInTurnedOutToBe(HowTheReadingWent::itCameBack(), $rows, $remarks, new HowAnObstacleReads()->all($members->whatStoodInTheWay()));
    }

    /** It did not, and this is what the operator met. */
    public function met(Obstacle $why): WhoIsInTurnedOutToBe
    {
        return new WhoIsInTurnedOutToBe(HowTheReadingWent::somethingStopped($why), []);
    }

    /** The same, saying where people make their account where they are not invited, with the address drawn as a code. */
    public function signingIn(WhoIsInTurnedOutToBe $shown, WherePeopleSignIn $there, TheCodesDrawn $drawn): WhoIsInTurnedOutToBe
    {
        if ($there->isByInvitation()) {
            return $shown;
        }

        return new WhoIsInTurnedOutToBe($shown->went, $shown->members, $shown->remarks, $shown->inTheWay, new WherePeopleSignInAsShown(
            said: $there->said(),
            address: $there->address()->url(),
            code: new HowACodeReads()->squares($drawn->for($there->address())),
        ));
    }
}
