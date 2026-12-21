<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One file a cleanup rule chose: the curator's id for it, where it is, how large it is, the episodes it holds, the rule, and what the household's playback says of it, naming nobody.
 */
final readonly class ACleanupCandidate
{
    private function __construct(
        private CuratorId $file,
        private string $path,
        private int $size,
        private TheEpisodesAFileHolds $episodes,
        private WhyACandidateWasChosen $rule,
        private Instant $lastPlayed,
        private int $finished,
    ) {}

    public static function chosen(CuratorId $file, string $path, int $size, TheEpisodesAFileHolds $episodes, WhyACandidateWasChosen $rule, Instant $lastPlayed, int $finished): self
    {
        return new self($file, $path, $size, $episodes, $rule, $lastPlayed, $finished);
    }

    /** The curator's id for the file. */
    public function file(): CuratorId
    {
        return $this->file;
    }

    /** Where the file is, as the curator holds it. */
    public function path(): string
    {
        return $this->path;
    }

    /** How large the file is, in bytes. */
    public function size(): int
    {
        return $this->size;
    }

    public function episodes(): TheEpisodesAFileHolds
    {
        return $this->episodes;
    }

    public function rule(): WhyACandidateWasChosen
    {
        return $this->rule;
    }

    /** When anybody last played it. */
    public function lastPlayed(): Instant
    {
        return $this->lastPlayed;
    }

    /** How many plays of it were finished. */
    public function finished(): int
    {
        return $this->finished;
    }
}
