<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantNamed;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Operator\Internal\TheNamesOfYours;
use Modules\Operator\Internal\ViewModels\AGrantAsShown;

/**
 * One grant of a credential to a third-party plugin, as the row that draws it, dated against the frame's moment.
 *
 * One presenter for the credentials screen, a grant change's account and a plugin's
 * own list, so a grant reads the same wherever it is drawn.
 */
final readonly class HowAGrantReads
{
    public function __construct(private TheNamesOfYours $names) {}

    /** The grant at that place among those the stack listed, or on its own where it has no place. */
    public function one(ACredentialGrant $grant, ?int $which, Instant $now): AGrantAsShown
    {
        return $this->dated($grant, $which, AgoAsShown::sinceWritten($grant->approved(), $now));
    }

    /** The grant on its own, saying nothing of when it was approved. */
    public function onItsOwn(ACredentialGrant $grant): AGrantAsShown
    {
        return $this->dated($grant, null, AgoAsShown::saysNothing());
    }

    /** The grant at that place, approved as that says. */
    private function dated(ACredentialGrant $grant, ?int $which, AgoAsShown $approved): AGrantAsShown
    {
        return new AGrantAsShown(
            which: $which,
            plugin: $grant->plugin()->named(),
            carries: new HowAGrantedCredentialReads($this->names)->of($grant),
            fills: $grant->fills(),
            approved: $approved,
            waiting: $grant->state() === WhetherAGrantCrosses::Waiting,
            named: AGrantNamed::of($grant)->namedInAPath(),
            somehow: $grant->state() === WhetherAGrantCrosses::Something,
            notOffered: WhetherAYesIsOffered::where(agreeable: true, saidInWordsThisAppHas: $grant->isOffered())->notOffered,
        );
    }
}
