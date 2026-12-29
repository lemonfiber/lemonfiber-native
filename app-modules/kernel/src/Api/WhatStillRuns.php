<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/** Each service still running, or that the stack could not tell. */
final readonly class WhatStillRuns
{
    private function __construct(private ?Services $running) {}

    /** These run, which may be none. */
    public static function these(Services $running): self
    {
        return new self($running);
    }

    /** The stack could not tell. */
    public static function untold(): self
    {
        return new self(null);
    }

    /** Whether the stack named a service that runs, which holds back removing what it keeps. */
    public function namesAny(): bool
    {
        return $this->running instanceof Services && ! $this->running->isEmpty();
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TTold of object
     * @template TUntold of object
     *
     * @param Closure(Services): TTold $told
     * @param Closure(): TUntold       $untold
     *
     * @return TTold|TUntold
     */
    public function either(Closure $told, Closure $untold): object
    {
        return $this->running instanceof Services ? $told($this->running) : $untold();
    }
}
