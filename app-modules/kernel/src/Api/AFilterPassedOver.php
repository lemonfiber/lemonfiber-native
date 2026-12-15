<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One filter that did not catch a replayed line, and why, in the watcher's words.
 */
final readonly class AFilterPassedOver
{
    private function __construct(private string $filter, private string $why) {}

    public static function of(string $filter, string $why): self
    {
        return new self($filter, $why);
    }

    public function filter(): string
    {
        return $this->filter;
    }

    public function why(): string
    {
        return $this->why;
    }
}
