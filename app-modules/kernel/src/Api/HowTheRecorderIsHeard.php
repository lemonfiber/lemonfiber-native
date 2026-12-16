<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Where the playback recorder runs, when it last heard a session, and whether its figures are the last known. */
final readonly class HowTheRecorderIsHeard
{
    private function __construct(
        private bool $hosted,
        private WhenItSays $lastHeard,
        private bool $stale,
    ) {}

    public static function of(bool $hosted, WhenItSays $lastHeard, bool $stale): self
    {
        return new self($hosted, $lastHeard, $stale);
    }

    /** Whether this machine runs the recorder. */
    public function isHosted(): bool
    {
        return $this->hosted;
    }

    /** When a session was last heard, where one has been. */
    public function lastHeard(): WhenItSays
    {
        return $this->lastHeard;
    }

    /** Whether the figures are the last known while the media server does not answer. */
    public function isStale(): bool
    {
        return $this->stale;
    }
}
