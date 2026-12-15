<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Announce-driven grabbing as the stack answers it: where it stands, the watcher, its proof, each channel, each filter, each match held, the lines left unparsed, each destination's credential, and what a reload or a replay came to.
 */
final readonly class TheAnnounces
{
    private function __construct(
        private WhereTheAnnouncesStand $stands,
        private string $watcher,
        private ItsProof $proof,
        private TheAnnounceChannels $channels,
        private TheAnnounceFilters $filters,
        private TheHeldMatches $held,
        private int $unparsed,
        private TheNamedCredentials $destinations,
        private WhatTheReloadCameTo $reloaded,
        private WhatTheReplayCameTo $replayed,
        private bool $rehearsed,
    ) {}

    /** What the stack answered, with no reload or replay asked. */
    public static function reported(
        WhereTheAnnouncesStand $stands,
        string $watcher,
        ItsProof $proof,
        TheAnnounceChannels $channels,
        TheAnnounceFilters $filters,
        TheHeldMatches $held,
        int $unparsed,
        TheNamedCredentials $destinations,
    ): self {
        return new self($stands, $watcher, $proof, $channels, $filters, $held, $unparsed, $destinations, WhatTheReloadCameTo::notAsked(), WhatTheReplayCameTo::notAsked(), rehearsed: false);
    }

    /** The same answer, with what a reload or a replay came to and whether it was a rehearsal. */
    public function answering(WhatTheReloadCameTo $reloaded, WhatTheReplayCameTo $replayed, bool $rehearsed): self
    {
        return new self($this->stands, $this->watcher, $this->proof, $this->channels, $this->filters, $this->held, $this->unparsed, $this->destinations, $reloaded, $replayed, $rehearsed);
    }

    public function stands(): WhereTheAnnouncesStand
    {
        return $this->stands;
    }

    /** The watcher, by the service id it runs under. */
    public function watcher(): string
    {
        return $this->watcher;
    }

    public function proof(): ItsProof
    {
        return $this->proof;
    }

    public function channels(): TheAnnounceChannels
    {
        return $this->channels;
    }

    public function filters(): TheAnnounceFilters
    {
        return $this->filters;
    }

    public function held(): TheHeldMatches
    {
        return $this->held;
    }

    /** How many lines were recorded unparsed and skipped. */
    public function unparsed(): int
    {
        return $this->unparsed;
    }

    public function destinations(): TheNamedCredentials
    {
        return $this->destinations;
    }

    /** What reading the filters again came to, or that it was not asked. */
    public function reloaded(): WhatTheReloadCameTo
    {
        return $this->reloaded;
    }

    /** What a replay came to, or that none was asked. */
    public function replayed(): WhatTheReplayCameTo
    {
        return $this->replayed;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
