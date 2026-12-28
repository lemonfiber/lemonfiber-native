<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\HowDriftWasJudged;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheWiring;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\ViewModels\TheWiringAsShown;
use Modules\Operator\Internal\ViewModels\TheWiringTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/**
 * Where a wiring run has got to, as the fields a screen draws.
 *
 * `F2`: data in, view model out. One method per state, each saying only its
 * own.
 *
 * Each connection is drawn in its own state, by {@see HowAConnectionReads},
 * and every service a stop of a part the run could not claim back left
 * running is drawn under the stack's reason.
 */
final readonly class HowTheWiringReads
{
    /** Nothing has been asked yet. */
    public function notAsked(): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::notAsked());
    }

    /** This device no longer holds a session for the stack. */
    public function signedOut(): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::signedOut());
    }

    /** The stack is still carrying the run out. */
    public function running(): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::running());
    }

    /** The stack has no outcome for it any more, which is not the same as refusing it. */
    public function ended(?WhyTheWorkEnded $why): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::ended($why));
    }

    /** The stack turned the request down, and this is its reason. */
    public function refused(ARefusalInItsWords $because): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::answered(), refusal: new HowARefusalReads()->inItsWords($because));
    }

    /** Asking, or asking after it, met this instead. */
    public function met(Obstacle $why): TheWiringTurnedOutToBe
    {
        return new TheWiringTurnedOutToBe(WhereTheWorkStands::met($why));
    }

    /** What the run came to. */
    public function answered(TheWiring $wiring): TheWiringTurnedOutToBe
    {
        $connections = [];

        foreach ($wiring as $connection) {
            $connections[] = new HowAConnectionReads()->one($connection);
        }

        return new TheWiringTurnedOutToBe(
            stands: WhereTheWorkStands::answered(),
            wiring: new TheWiringAsShown(
                rehearsed: $wiring->wasRehearsed(),
                judgedSaid: match ($wiring->judged()) {
                    HowDriftWasJudged::Assessed => 'stacks.wiring.assessed',
                    HowDriftWasJudged::Unassessable => 'stacks.wiring.unassessable',
                    HowDriftWasJudged::Something => TheWordsForSomethingElse::SAID,
                },
                connections: $connections,
                leftRunning: new HowServicesLeftRunningRead()->grouped($wiring->unstopped()),
            ),
        );
    }
}
