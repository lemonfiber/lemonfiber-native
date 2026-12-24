<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use Closure;

use function trim;

/**
 * What replaying an announce line came to, as the watcher decided it, grabbing nothing; or nothing asked.
 */
final readonly class WhatTheReplayCameTo
{
    /** @param list<AFilterPassedOver> $passedOver */
    private function __construct(private ?HowAReplayWent $went, private string $filter = '', private array $passedOver = [], private string $why = '') {}

    public static function caught(string $filter): self
    {
        return new self(HowAReplayWent::Caught, filter: $filter);
    }

    /** No filter caught it, and each says why. */
    public static function uncaught(AFilterPassedOver ...$passedOver): self
    {
        return new self(HowAReplayWent::Uncaught, passedOver: array_values($passedOver));
    }

    public static function unparsed(): self
    {
        return new self(HowAReplayWent::Unparsed);
    }

    /** The watcher cannot decide a line without grabbing it, for the reason it gave. */
    public static function unsupported(string $why): self
    {
        return new self(HowAReplayWent::Unsupported, why: trim($why));
    }

    /** The watcher did not decide it, for the reason it gave. */
    public static function unanswered(string $why): self
    {
        return new self(HowAReplayWent::Unanswered, why: trim($why));
    }

    /** The watcher decided it in a word this app has no word for. */
    public static function something(): self
    {
        return new self(HowAReplayWent::Something);
    }

    /** No replay was asked for with this answer. */
    public static function notAsked(): self
    {
        return new self(null);
    }

    /**
     * Say what happens for each way a replay can go, and where none was asked.
     *
     * @template TCaught of object
     * @template TUncaught of object
     * @template TUnparsed of object
     * @template TUnsupported of object
     * @template TUnanswered of object
     * @template TNotAsked of object
     * @template TSomething of object
     *
     * @param  Closure(string): TCaught                  $caught      the filter that caught it
     * @param  Closure(AFilterPassedOver ...): TUncaught $uncaught    each filter that did not, with why
     * @param  Closure(): TUnparsed                      $unparsed
     * @param  Closure(string): TUnsupported             $unsupported why the watcher cannot decide a line without grabbing it
     * @param  Closure(string): TUnanswered              $unanswered  why the watcher did not decide it
     * @param  Closure(): TNotAsked                      $notAsked
     * @param  Closure(): TSomething                     $something   the watcher decided it in a word this app has no word for
     * @return TCaught|TUncaught|TUnparsed|TUnsupported|TUnanswered|TNotAsked|TSomething
     */
    public function either(Closure $caught, Closure $uncaught, Closure $unparsed, Closure $unsupported, Closure $unanswered, Closure $notAsked, Closure $something): object
    {
        return match ($this->went) {
            HowAReplayWent::Caught => $caught($this->filter),
            HowAReplayWent::Uncaught => $uncaught(...$this->passedOver),
            HowAReplayWent::Unparsed => $unparsed(),
            HowAReplayWent::Unsupported => $unsupported($this->why),
            HowAReplayWent::Unanswered => $unanswered($this->why),
            HowAReplayWent::Something => $something(),
            null => $notAsked(),
        };
    }
}
