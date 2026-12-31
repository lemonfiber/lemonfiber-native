<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What installing a plugin changes on the machine: every file it writes, every ask it leaves contested, every bundled setting it overrides, and every service that takes a privileged shape.
 *
 * The same before and after the yes; what the proofs and the stack's checks
 * came to is the install's own.
 */
final readonly class WhatAnInstallChanges
{
    private function __construct(
        private ThePluginChanges $changes,
        private TheContestsLeft $contests,
        private TheSettingsItOverrides $overrides,
        private TheShapesTaken $taking,
        private TheGrantsAsked $granting,
        private TheUpstreamsWritten $sharing,
        private TheServicesWaiting $waiting,
        private TheGrantsEnded $ended,
        private PluginLines $restarts,
        private TheCapabilitiesStillFilled $stillFilled,
    ) {}

    /** These, as the stack listed them. */
    public static function these(ThePluginChanges $changes, TheContestsLeft $contests, TheSettingsItOverrides $overrides, TheShapesTaken $taking, TheGrantsAsked $granting, TheUpstreamsWritten $sharing, TheServicesWaiting $waiting): self
    {
        return new self($changes, $contests, $overrides, $taking, $granting, $sharing, $waiting, TheGrantsEnded::these(), PluginLines::none(), TheCapabilitiesStillFilled::these());
    }

    /** The same, ending these grants. */
    public function ending(TheGrantsEnded $ended): self
    {
        return new self($this->changes, $this->contests, $this->overrides, $this->taking, $this->granting, $this->sharing, $this->waiting, $ended, $this->restarts, $this->stillFilled);
    }

    /** The same, stopping and starting again these running services, none of them the plugin's own. */
    public function restarting(PluginLines $restarts): self
    {
        return new self($this->changes, $this->contests, $this->overrides, $this->taking, $this->granting, $this->sharing, $this->waiting, $this->ended, $restarts, $this->stillFilled);
    }

    /** The same, leaving these capabilities to the services that fill them. */
    public function leavingFilled(TheCapabilitiesStillFilled $stillFilled): self
    {
        return new self($this->changes, $this->contests, $this->overrides, $this->taking, $this->granting, $this->sharing, $this->waiting, $this->ended, $this->restarts, $stillFilled);
    }

    /** Every capability the plugin provides that another service goes on filling. */
    public function stillFilled(): TheCapabilitiesStillFilled
    {
        return $this->stillFilled;
    }

    /** Every running service that is not the plugin's own and that it stops and starts again. */
    public function restarts(): PluginLines
    {
        return $this->restarts;
    }

    /** Every grant it ended or would end. */
    public function ended(): TheGrantsEnded
    {
        return $this->ended;
    }

    /** Every change, in order. */
    public function changes(): ThePluginChanges
    {
        return $this->changes;
    }

    /** Every ask it would leave contested. */
    public function contests(): TheContestsLeft
    {
        return $this->contests;
    }

    /** Every bundled setting it changes. */
    public function overrides(): TheSettingsItOverrides
    {
        return $this->overrides;
    }

    /** Every service taking a privileged shape. */
    public function taking(): TheShapesTaken
    {
        return $this->taking;
    }

    /** Every credential of another service it would hand the plugin. */
    public function granting(): TheGrantsAsked
    {
        return $this->granting;
    }

    /** Every adapter that would write the files of the service it fronts. */
    public function sharing(): TheUpstreamsWritten
    {
        return $this->sharing;
    }

    /** Every service it would leave held back until the operator gives what it needs to start. */
    public function waiting(): TheServicesWaiting
    {
        return $this->waiting;
    }
}
