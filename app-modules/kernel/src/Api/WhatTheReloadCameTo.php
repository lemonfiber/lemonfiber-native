<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * What reading an announce watcher's filters again came to: how many it loaded, why it did not read them, something this app has no word for, or nothing asked.
 */
final readonly class WhatTheReloadCameTo
{
    private function __construct(private ?bool $loaded, private int $filters, private string $why, private bool $named = true) {}

    public static function loaded(int $filters): self
    {
        return new self(loaded: true, filters: $filters, why: '');
    }

    /** It did not read them, for the reason the watcher gave. */
    public static function unanswered(string $why): self
    {
        return new self(loaded: false, filters: 0, why: trim($why));
    }

    /** It came to something the stack names in a word this app has no word for. */
    public static function something(): self
    {
        return new self(loaded: null, filters: 0, why: '', named: false);
    }

    /** No reload was asked for with this answer. */
    public static function notAsked(): self
    {
        return new self(loaded: null, filters: 0, why: '');
    }

    /**
     * Say what happens for each way a reload can go, and where none was asked.
     *
     * @template TLoaded of object
     * @template TUnanswered of object
     * @template TNotAsked of object
     * @template TSomething of object
     *
     * @param  Closure(int): TLoaded         $loaded     how many filters it loaded
     * @param  Closure(string): TUnanswered  $unanswered why it did not read them
     * @param  Closure(): TNotAsked          $notAsked
     * @param  Closure(): TSomething         $something  it came to something this app has no word for
     * @return TLoaded|TUnanswered|TNotAsked|TSomething
     */
    public function either(Closure $loaded, Closure $unanswered, Closure $notAsked, Closure $something): object
    {
        if (! $this->named) {
            return $something();
        }

        return match ($this->loaded) {
            true => $loaded($this->filters),
            false => $unanswered($this->why),
            null => $notAsked(),
        };
    }
}
