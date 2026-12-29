<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * An update the stack offered, against what it will change.
 *
 * {@see Confirmed}'s argument applied to an update, and the same argument
 * {@see AgreedTo} makes for a verb: {@see KeepingCurrent::take()} takes one of
 * these, and the only way to make one is from a reading that offered an update.
 *
 * **An update is the stack's, not a release's.** The stack moves each service
 * onto the version its own build pins, so what is agreed to is the set of
 * services that would move. No release is named here, because none is chosen:
 * the release history explains where the pins came from and is not a menu.
 *
 * **The services are carried rather than looked up later.** The
 * confirmation names what it would change, which is only worth anything if
 * what was named is what gets done.
 */
final readonly class TakingAnUpdate implements AnAction
{
    private function __construct(
        private Services $changing,
        private Services $cannotBePutBack,
        private AnOffer $offer,
        private TheMovesInPlace $moves,
        private WhatBecameOfTheMovesInPlace $guards,
        private WhetherToWait $waiting,
        private PluginLines $approved,
        private WhatAnUpdateStops $stops,
        private bool $interrupting,
    ) {}

    /**
     * The update a reading offered.
     *
     * Refuses a reading with nothing to offer by throwing {@see NothingToTake},
     * so an update the stack did not report as available cannot be agreed to
     * by any caller.
     */
    public static function offeredBy(Upkeep $upkeep): self
    {
        if (! $upkeep->hasSomethingToOffer()) {
            throw NothingToTake::from($upkeep->againstThePins());
        }

        return new self($upkeep->changing(), $upkeep->cannotBePutBack()->and($upkeep->movesInPlace()->takeable()->permanent()), $upkeep->offer()->name(), $upkeep->movesInPlace(), $upkeep->followed()->guards(), WhetherToWait::GoAheadNow, PluginLines::none(), $upkeep->offer()->stops(), interrupting: false);
    }

    /**
     * The action's name, for a caller that has to name it before there is one
     * to ask for: what a stack says it serves is asked by name before a button
     * is drawn.
     */
    public static function named(): string
    {
        return 'update';
    }

    /**
     * The name lemonfiber's surface asks for this by.
     *
     * Here rather than on an enum of its own, because there is exactly one
     * thing to do about an update and a single-case enum would be a shape
     * pretending at a choice that does not exist. What matters is that the name
     * is spelled once, in the kernel, and never at a call site — the app
     * refuses an app that can name any action a stack offers, `setup` among
     * them, and the way that happens is a literal in an adapter.
     *
     * {@see WhatToDoWithIt::asked()} is the same method one verb over, and for
     * the same reason: the operator's word and the wire's are allowed to
     * differ, so neither can be read off the other.
     */
    public function asked(): string
    {
        return self::named();
    }

    /** The name the stack gave what it offered, carried back with the yes so a moved offer is refused. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }

    /**
     * The services this was agreed about.
     *
     * Handed out as the collection so the one caller that has to put names on
     * a wire iterates for them — an adapter reaching into a value object for
     * its insides is the thing typed collections exist to stop.
     */
    public function changing(): Services
    {
        return $this->changing;
    }

    /**
     * The services it would change in a way nothing puts back.
     *
     * Carried for the reason {@see changing()} is, and it is the stronger case
     * of the two: the rest of an evening can be undone afterwards and these
     * cannot, so a list re-read after the yes would be a warning about
     * whatever the stack had by then rather than about what was agreed to.
     */
    public function cannotBePutBack(): Services
    {
        return $this->cannotBePutBack;
    }

    /** The same update, letting what is still coming down land first or not. */
    public function letting(WhetherToWait $waiting): self
    {
        return new self($this->changing, $this->cannotBePutBack, $this->offer, $this->moves, $this->guards, $waiting, $this->approved, $this->stops, $this->interrupting);
    }

    /** The same update, approving these shapes apart from the offer, each written `<shape>@<service>`. */
    public function approving(PluginLines $shapes): self
    {
        return new self($this->changing, $this->cannotBePutBack, $this->offer, $this->moves, $this->guards, $this->waiting, $shapes, $this->stops, $this->interrupting);
    }

    /** Every shape approved apart from the offer, or none. */
    public function approved(): PluginLines
    {
        return $this->approved;
    }

    /** Whether what is still coming down lands first. */
    public function waiting(): WhetherToWait
    {
        return $this->waiting;
    }

    /** The same update, going ahead over what is still coming down, which the operator was told of or told could not be found out. */
    public function overTheDownloads(): self
    {
        return new self($this->changing, $this->cannotBePutBack, $this->offer, $this->moves, $this->guards, $this->waiting, $this->approved, $this->stops, interrupting: true);
    }

    /** Whether what is still coming down is interrupted: never where it is let finish. */
    public function interrupts(): bool
    {
        return $this->interrupting && ! $this->waiting->waits();
    }

    /**
     * What the stack is asked is still coming down inside.
     *
     * Everything it runs where the update makes a backup, because the whole
     * stack stops for one; otherwise the services it stops, or where the stack
     * named none the services the moves in place are of.
     */
    public function reach(): WhatAStopReaches
    {
        return match (true) {
            $this->stops->backsUp() => WhatAStopReaches::theWholeStack(),
            $this->stops->services()->isEmpty() => WhatAStopReaches::theServices(...$this->moves->inPlace()->services()),
            default => WhatAStopReaches::theServices(...$this->stops->services()),
        };
    }

    /**
     * What it stops, given what is approved.
     *
     * Everything the stack named where it makes a backup and something that
     * asks for one is taken: a service of its own that moves, or a plugin
     * whose update is approved. Otherwise the services of the moves in place
     * that are approved.
     */
    public function stops(): WhatAnUpdateStops
    {
        $taken = Services::none();
        $backsUp = ! $this->changing->isEmpty();

        foreach ($this->moves->takeable() as $move) {
            if ($move->asks()->isGivenBy($this->approved)) {
                $taken = $taken->and($move->stops());
                $backsUp = $backsUp || $move->installed()->isInstalled();
            }
        }

        return $backsUp && $this->stops->backsUp() ? $this->stops : $this->stops->onlyOf($taken);
    }

    /** Each of lemonfiber's own guards it would move, carried for the reason {@see changing()} is. */
    public function guards(): WhatBecameOfTheMovesInPlace
    {
        return $this->guards;
    }

    /** The moves in place and the plugin updates it would take, carried for the reason {@see changing()} is. */
    public function movesInPlace(): TheMovesInPlace
    {
        return $this->moves;
    }

    /**
     * Whether anything it would change cannot be put back.
     *
     * Asked rather than left to a screen counting the collection, so *is there
     * a warning to draw* has one answer and a template cannot arrive at a
     * different one by testing emptiness the other way round.
     */
    public function cannotBeWhollyUndone(): bool
    {
        return ! $this->cannotBePutBack->isEmpty();
    }
}
