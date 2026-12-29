<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AMoveInPlace;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Operator\Internal\ViewModels\AMoveInPlaceAsShown;
use Modules\Operator\Internal\ViewModels\AVersionStepAsShown;

/** Moves in place and plugin updates, as the rows a screen draws: on offer, or as an act took them. */
final readonly class HowAMoveInPlaceReads
{
    /** A move an update will take, on its confirmation. */
    public const string WOULD_TAKE = 'updates.moves.would_take';

    /** A move on offer that a start named and did not take. */
    public const string ON_OFFER = 'updates.moves.on_offer';

    /** A move an update took. */
    public const string TOOK = 'updates.moves.took';

    /** A move an update tried and did not take. */
    public const string DID_NOT_TAKE = 'updates.moves.did_not_take';

    /** One of lemonfiber's own guards an act moved onto its plugin. */
    public const string GUARD_MOVED = 'updates.guards.moved';

    /** One of lemonfiber's own guards an act's rehearsal says it would move. */
    public const string GUARD_WOULD_MOVE = 'updates.guards.would_move';

    /** One of lemonfiber's own guards an act could not move, still on offer. */
    public const string GUARD_ON_OFFER = 'updates.guards.on_offer';

    /** What the moves in place open with. */
    public const string MOVES = 'updates.moves.heading';

    /** What the plugin updates open with. */
    public const string UPDATES = 'updates.plugins.heading';

    /** A plugin an update will bring to this release's copy, on its confirmation. */
    public const string WOULD_UPDATE = 'updates.plugins.would_update';

    /** A plugin installed at another copy, which a start named and did not update. */
    public const string CAN_UPDATE = 'updates.plugins.can_update';

    /** A plugin whose update the stack will not take. */
    public const string WILL_NOT_UPDATE = 'updates.plugins.will_not_update';

    /** A plugin an act updated. */
    public const string UPDATED = 'updates.plugins.updated';

    /** A plugin an act tried to update and did not. */
    public const string NOT_UPDATED = 'updates.plugins.not_updated';

    /** One of lemonfiber's own guards an act's rehearsal says it would update. */
    public const string GUARD_WOULD_UPDATE = 'updates.guards.would_update';

    /**
     * Each move and each plugin update an update will take, on its confirmation.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    public function wouldTake(TheMovesInPlace $moves): array
    {
        return $this->offered($moves, self::WOULD_TAKE, self::WOULD_UPDATE);
    }

    /**
     * Each move and each plugin update a start named and did not take.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    public function onOffer(TheMovesInPlace $moves): array
    {
        return $this->offered($moves, self::ON_OFFER, self::CAN_UPDATE);
    }

    /**
     * Each move and each plugin update an update tried, taken or not taken and why.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    public function tried(WhatBecameOfTheMovesInPlace $moves): array
    {
        return [
            ...$this->outcomes($moves->inPlace(), self::MOVES, self::TOOK, self::DID_NOT_TAKE),
            ...$this->outcomes($moves->updates(), self::UPDATES, self::UPDATED, self::NOT_UPDATED),
        ];
    }

    /**
     * Each of lemonfiber's own guards an act moved for good or updated, would, or could not.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    public function guards(WhatBecameOfTheMovesInPlace $guards): array
    {
        $shown = [];

        foreach ($guards as $went) {
            $updates = $went->move()->installed()->isInstalled();
            $shown[] = match (true) {
                $went->wasTaken() => $this->row($went->move(), $updates ? self::UPDATED : self::GUARD_MOVED),
                $went->why() === '' => $this->row($went->move(), $updates ? self::GUARD_WOULD_UPDATE : self::GUARD_WOULD_MOVE),
                default => $this->row($went->move(), $updates ? self::NOT_UPDATED : self::GUARD_ON_OFFER, owesAReason: true, because: $went->why()),
            };
        }

        return $shown;
    }

    /**
     * What became of each of one kind, the first of them under its heading.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    private function outcomes(WhatBecameOfTheMovesInPlace $tried, string $heading, string $taken, string $notTaken): array
    {
        $shown = [];

        foreach ($tried as $went) {
            $opens = $shown === [] ? $heading : '';
            $shown[] = $went->wasTaken()
                ? $this->row($went->move(), $taken, $opens)
                : $this->row($went->move(), $notTaken, $opens, owesAReason: true, because: $went->why());
        }

        return $shown;
    }

    /**
     * Each on offer, the moves in place before the plugin updates.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    private function offered(TheMovesInPlace $offered, string $move, string $update): array
    {
        return [
            ...$this->each($offered->inPlace(), self::MOVES, $move),
            ...$this->each($offered->updates(), self::UPDATES, $update),
        ];
    }

    /**
     * Each on offer of one kind, the first of them under its heading.
     *
     * @return list<AMoveInPlaceAsShown>
     */
    private function each(TheMovesInPlace $offered, string $heading, string $said): array
    {
        $shown = [];

        foreach ($offered as $one) {
            $shown[] = $this->row($one, $one->installed()->steps()->areRefused() ? self::WILL_NOT_UPDATE : $said, $shown === [] ? $heading : '');
        }

        return $shown;
    }

    private function row(AMoveInPlace $move, string $said, string $heading = '', bool $owesAReason = false, string $because = ''): AMoveInPlaceAsShown
    {
        $installed = $move->installed();
        $steps = [];

        foreach ($installed->steps() as $step) {
            $steps[] = new AVersionStepAsShown($step->service()->named(), $step->from(), $step->to(), $step->refusal());
        }

        $stops = [];

        foreach ($move->stops() as $service) {
            $stops[] = $service->named();
        }

        return new AMoveInPlaceAsShown(
            said: $said,
            service: $move->service()->named(),
            plugin: $move->plugin()->named(),
            owesAReason: $owesAReason,
            because: $because,
            from: $installed->version(),
            heading: $heading,
            cameWith: $installed->release(),
            withdrawnBecause: $installed->whyWithdrawn(),
            steps: $steps,
            stopsOnceMore: $installed->isInstalled() && ! $installed->steps()->areRefused() ? $stops : [],
        );
    }
}
