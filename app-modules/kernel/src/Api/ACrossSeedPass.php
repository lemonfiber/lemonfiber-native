<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The last cross-seed pass, or the one running: when it started and ended, whether it was a dry run, and each indexer it asked.
 */
final readonly class ACrossSeedPass
{
    private function __construct(private Instant $started, private WhenItSays $ended, private bool $dryRun, private TheIndexersAsked $indexers) {}

    /** A dry run, which adds nothing; `$ended` is unsaid while it runs. */
    public static function dryRun(Instant $started, WhenItSays $ended, AnIndexerAsked ...$indexers): self
    {
        return new self($started, $ended, dryRun: true, indexers: TheIndexersAsked::these(...$indexers));
    }

    /** A pass that adds what it matches; `$ended` is unsaid while it runs. */
    public static function adding(Instant $started, WhenItSays $ended, AnIndexerAsked ...$indexers): self
    {
        return new self($started, $ended, dryRun: false, indexers: TheIndexersAsked::these(...$indexers));
    }

    public function started(): Instant
    {
        return $this->started;
    }

    public function ended(): WhenItSays
    {
        return $this->ended;
    }

    public function wasADryRun(): bool
    {
        return $this->dryRun;
    }

    public function indexers(): TheIndexersAsked
    {
        return $this->indexers;
    }
}
