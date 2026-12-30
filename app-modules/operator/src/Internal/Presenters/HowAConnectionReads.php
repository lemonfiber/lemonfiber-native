<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Operator\Internal\ViewModels\AConnectionAsShown;

/**
 * One connection, as the template draws it wherever the stack reports one: a wiring run's, a claim a first start asked, or one a reset could not put back.
 *
 * **Each connection is drawn in its own state.** One sentence for each
 * answer, so *skipped* never reads as failed, and a value the
 * operator changed reads as kept rather than as wired or as something to put
 * back. A state this app has no word for is said as one. The stack's words — a
 * reason, a service's rejection, or what a restart left as it was — are
 * carried beside the sentence as they came.
 */
final readonly class HowAConnectionReads
{
    /**
     * Each connection, in the stack's order.
     *
     * @return list<AConnectionAsShown>
     */
    public function these(TheConnections $connections): array
    {
        $shown = [];

        foreach ($connections as $connection) {
            $shown[] = $this->one($connection);
        }

        return $shown;
    }

    /** One connection, in its own state, with the stack's words and what it breaks. */
    public function one(AConnection $connection): AConnectionAsShown
    {
        $ended = $connection->ended();

        return new AConnectionAsShown(
            connection: $connection->connection(),
            stateSaid: $this->state($ended->state()),
            said: $ended->said(),
            ours: $ended->ours(),
            yours: $ended->yours(),
            credential: $ended->credential(),
            cure: $ended->cure(),
            breakage: $connection->breaks()->breakage(),
            remediation: $connection->breaks()->remediation(),
            leftAloneByDeclaration: $ended->state() === WhereAConnectionStands::Observed,
            left: $ended->left(),
        );
    }

    /** The catalogue key for how one connection turned out. */
    private function state(WhereAConnectionStands $state): string
    {
        return match ($state) {
            WhereAConnectionStands::Wired => 'stacks.wiring.state.wired',
            WhereAConnectionStands::Restarted => 'stacks.wiring.state.restarted',
            WhereAConnectionStands::AlreadyWired => 'stacks.wiring.state.already_wired',
            WhereAConnectionStands::Drifted => 'stacks.wiring.state.drifted',
            WhereAConnectionStands::Stale => 'stacks.wiring.state.stale',
            WhereAConnectionStands::Conflicted => 'stacks.wiring.state.conflicted',
            WhereAConnectionStands::Adopted => 'stacks.wiring.state.adopted',
            WhereAConnectionStands::Unmanaged => 'stacks.wiring.state.unmanaged',
            WhereAConnectionStands::WouldWire => 'stacks.wiring.state.would_wire',
            WhereAConnectionStands::WouldAdopt => 'stacks.wiring.state.would_adopt',
            WhereAConnectionStands::Observed => 'stacks.wiring.state.observed',
            WhereAConnectionStands::Unmatched => 'stacks.wiring.state.unmatched',
            WhereAConnectionStands::LeftOff => 'stacks.wiring.state.left_off',
            WhereAConnectionStands::Skipped => 'stacks.wiring.state.skipped',
            WhereAConnectionStands::Failed => 'stacks.wiring.state.failed',
            WhereAConnectionStands::Refused => 'stacks.wiring.state.refused',
            WhereAConnectionStands::Kept => 'stacks.wiring.state.kept',
            WhereAConnectionStands::TakenBack => 'stacks.wiring.state.taken_back',
            WhereAConnectionStands::WouldTakeBack => 'stacks.wiring.state.would_take_back',
            WhereAConnectionStands::NotGranted => 'stacks.wiring.state.not_granted',
            WhereAConnectionStands::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
