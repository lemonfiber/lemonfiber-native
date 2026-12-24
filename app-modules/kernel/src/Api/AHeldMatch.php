<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * One match held: the filter that matched it, the release, and whether its filter holds at its cap, its destination did not answer, or the stack says why in a word this app has no word for.
 */
final readonly class AHeldMatch
{
    private function __construct(private string $filter, private string $release, private bool $capped, private string $destination, private string $why, private bool $named = true) {}

    /** Held because its filter holds at its cap. */
    public static function capped(string $filter, string $release): self
    {
        return new self($filter, $release, capped: true, destination: '', why: '');
    }

    /** Held because its destination did not answer, for the reason the watcher gave. */
    public static function unanswered(string $filter, string $release, string $destination, string $why): self
    {
        return new self($filter, $release, capped: false, destination: $destination, why: trim($why));
    }

    /** Held for a reason the stack names in a word this app has no word for. */
    public static function forSomethingElse(string $filter, string $release): self
    {
        return new self($filter, $release, capped: false, destination: '', why: '', named: false);
    }

    public function filter(): string
    {
        return $this->filter;
    }

    public function release(): string
    {
        return $this->release;
    }

    public function isCapped(): bool
    {
        return $this->capped;
    }

    /** Whether the stack says why it is held in a word this app has no word for. */
    public function isHeldForSomethingElse(): bool
    {
        return ! $this->named;
    }

    /** The destination that did not answer; empty where it is held for another reason. */
    public function destination(): string
    {
        return $this->destination;
    }

    /** Why the destination did not answer; empty where it is held for another reason. */
    public function why(): string
    {
        return $this->why;
    }
}
