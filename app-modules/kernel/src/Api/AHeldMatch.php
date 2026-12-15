<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * One match held: the filter that matched it, the release, and whether its filter holds at its cap or its destination did not answer.
 */
final readonly class AHeldMatch
{
    private function __construct(private string $filter, private string $release, private bool $capped, private string $destination, private string $why) {}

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

    /** The destination that did not answer; empty where the filter's cap holds it. */
    public function destination(): string
    {
        return $this->destination;
    }

    /** Why the destination did not answer; empty where the filter's cap holds it. */
    public function why(): string
    {
        return $this->why;
    }
}
