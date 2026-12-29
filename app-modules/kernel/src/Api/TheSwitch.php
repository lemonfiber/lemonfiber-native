<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function count;

/**
 * What one run of a switch reported: what it stopped, what it started, what it left running, and everything a start reports.
 */
final readonly class TheSwitch
{
    private function __construct(
        private WhatTheVerbCameTo $start,
        private TheServicesNamed $stopped,
        private TheServicesNamed $started,
        private TheServicesNamed $kept,
        private ?TheCommandLine $stoppedWith,
        private bool $moved = true,
    ) {}

    /** The stack's report, each list in the order it gave, with what starting the new set came to. */
    public static function said(WhatTheVerbCameTo $start, TheServicesNamed $stopped, TheServicesNamed $started, TheServicesNamed $kept): self
    {
        return new self($start, $stopped, $started, $kept, null);
    }

    /** A switch that moved nothing, for want of a yes to the parts it offers to install. */
    public static function unmoved(WhatTheVerbCameTo $start): self
    {
        return new self($start, TheServicesNamed::of(), TheServicesNamed::of(), TheServicesNamed::of(), null, moved: false);
    }

    /** Whether it moved anything, or on a rehearsal would. */
    public function movedAnything(): bool
    {
        return $this->moved;
    }

    /** What starting the new set came to, as a start of a form reports it. */
    public function start(): WhatTheVerbCameTo
    {
        return $this->start;
    }

    /** Each part the switch offers to install. */
    public function installs(): TheInstallsAStartOffers
    {
        return $this->start->besides()->installs();
    }

    /** Every service a yes to it would stop, whether or not it starts again, or none where it is no rehearsal. */
    public function wouldStop(): Services
    {
        if ($this->did() !== WhetherItWasRehearsed::Rehearsed) {
            return Services::none();
        }

        $stopped = [];

        foreach ($this->stopped as $name) {
            $stopped[] = ServiceId::called($name);
        }

        return Services::these(...$stopped)->and($this->installs()->restarts());
    }

    /** Whether a yes can be given to it: it offers no install, or names the offer its installs answer and they ask nothing apart from it beyond their shapes. */
    public function mayBeAgreed(): bool
    {
        return count($this->installs()) === 0 || ($this->offer()->wasNamed() && ! $this->installs()->asks()->asksBeyondTheShapes());
    }

    /** The name the installs it offers answer to, or none where one could not be read. */
    public function offer(): AnOffer
    {
        return $this->start->offer();
    }

    /** The same report, with the command that stops what falls outside the new set. */
    public function stoppingWith(TheCommandLine $command): self
    {
        return new self($this->start, $this->stopped, $this->started, $this->kept, $command, $this->moved);
    }

    public function did(): WhetherItWasRehearsed
    {
        return $this->start->was();
    }

    /** Stopped, because the new set does not hold them. */
    public function stopped(): TheServicesNamed
    {
        return $this->stopped;
    }

    /** Started, because the new set holds them and they were not up. */
    public function started(): TheServicesNamed
    {
        return $this->started;
    }

    /** Left running, not restarted: both sets hold them. */
    public function kept(): TheServicesNamed
    {
        return $this->kept;
    }

    /**
     * The command that stops what falls outside, or that nothing had to stop.
     *
     * @template TWith of object
     * @template TNone of object
     *
     * @param Closure(TheCommandLine): TWith $with
     * @param Closure(): TNone               $none
     *
     * @return TWith|TNone
     */
    public function stopCommand(Closure $with, Closure $none): object
    {
        return $this->stoppedWith instanceof TheCommandLine ? $with($this->stoppedWith) : $none();
    }
}
