<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use function in_array;

use Modules\Kernel\Api\ActingOnTheAnnounces;
use Modules\Kernel\Api\ALineToReplay;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowTheAnnouncesRead;
use Modules\Operator\Internal\ViewModels\AStacksWordOnAChip;
use Modules\Operator\Internal\ViewModels\TheAnnouncesAsShown;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

use function trim;

/**
 * Reloading the filters, replaying an announce line through them and running the wiring proof, from the announces screen, with announce-driven grabbing as the stack then answers it.
 *
 * A line is replayed on a tracker one of the channels announces, against one
 * filter the watcher loaded or every filter. The screen that uses it takes
 * {@see \Modules\Kernel\Api\GrabbingFromAnnounces} as a private `$announcing`,
 * {@see \Modules\Kernel\Api\SecureStorage} as a private `$storage` and
 * {@see \Modules\Kernel\Api\Clock} as a private `$clock`, and holds its
 * reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait ActsOnTheAnnounces
{
    /** @use AsksWorkOfWhatItShows<TheAnnounces> */
    use AsksWorkOfWhatItShows;

    /** The announce line, as the operator typed it. */
    public string $line = '';

    /** The tracker the line was announced on, as a channel names it; empty until one is chosen. */
    public string $tracker = '';

    /** The one filter the line is held against; empty for every filter. */
    public string $filter = '';

    /** Have the watcher read its filters again. */
    public function reload(): void
    {
        $this->sending(ActingOnTheAnnounces::Reload, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->announcing->reload($stack, $session));
    }

    /** Replay the typed line on the chosen tracker, grabbing nothing; nothing is asked without a line and a tracker. */
    public function replay(): void
    {
        if (! $this->mayReplay()) {
            return;
        }

        $line = $this->filter === '' ? ALineToReplay::throughEvery($this->line, $this->tracker) : ALineToReplay::through($this->line, $this->tracker, $this->filter);
        $this->sending(ActingOnTheAnnounces::Replay, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->announcing->replay($stack, $session, $line));
    }

    /** Run the wiring proof. */
    public function prove(): void
    {
        $this->sending(ActingOnTheAnnounces::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->announcing->prove($stack, $session));
    }

    /** Replay on this tracker; one no channel announces chooses nothing. */
    public function replayOn(string $tracker): void
    {
        if (in_array($tracker, $this->answer()->trackers, strict: true)) {
            $this->tracker = $tracker;
        }
    }

    /** Replay against this filter, or every filter given none; one the watcher did not load chooses nothing. */
    public function replayThrough(string $filter): void
    {
        foreach ($this->answer()->filters as $loaded) {
            if ($loaded->name === $filter) {
                $this->filter = $filter;

                return;
            }
        }

        if ($filter === '') {
            $this->filter = '';
        }
    }

    /** Whether a line is typed and a tracker chosen, so the line may be replayed. */
    public function mayReplay(): bool
    {
        return trim($this->line) !== '' && in_array($this->tracker, $this->answer()->trackers, strict: true);
    }

    /**
     * The trackers a line may be replayed on, each with whether it is chosen.
     *
     * @return list<AStacksWordOnAChip>
     */
    public function trackersToReplayOn(): array
    {
        $trackers = [];

        foreach ($this->answer()->trackers as $tracker) {
            $trackers[] = new AStacksWordOnAChip($tracker, $tracker === $this->tracker);
        }

        return $trackers;
    }

    /**
     * The filters a line may be held against alone, each with whether it is chosen.
     *
     * @return list<AStacksWordOnAChip>
     */
    public function filtersToReplayThrough(): array
    {
        $filters = [];

        foreach ($this->answer()->filters as $filter) {
            $filters[] = new AStacksWordOnAChip($filter->name, $filter->name === $this->filter);
        }

        return $filters;
    }

    /** Announce-driven grabbing, as the screen reads it. */
    abstract public function answer(): TheAnnouncesAsShown;

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->announcing->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param TheAnnounces $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = new HowTheAnnouncesRead()->these($reading, $this->clock->now());
    }
}
