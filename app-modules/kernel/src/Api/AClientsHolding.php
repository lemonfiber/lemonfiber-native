<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * One download client, and what became of the limits it was given: its answer in both directions, what it said instead, or an answer this app has no word for.
 *
 * A client that did not answer is its own case rather than one with no
 * limits: its limits are unknown, and drawing them as none would read
 * better than the stack does.
 */
final readonly class AClientsHolding
{
    private function __construct(
        private string $client,
        private WhatADownloadClientSaid $pulling,
        private BothDirectionsHeld|string|null $answer,
    ) {}

    /** A client that answered for both directions. */
    public static function answered(string $client, WhatADownloadClientSaid $pulling, ADirectionHeld $down, ADirectionHeld $up): self
    {
        return new self(self::named($client), $pulling, BothDirectionsHeld::of($down, $up));
    }

    /** A client that did not answer, and what it said. */
    public static function silent(string $client, WhatADownloadClientSaid $pulling, string $said): self
    {
        return new self(self::named($client), $pulling, trim($said));
    }

    /** A client whose answer the stack names in a word this app has no word for. */
    public static function somethingElse(string $client, WhatADownloadClientSaid $pulling): self
    {
        return new self(self::named($client), $pulling, null);
    }

    /** The client, by the name the stack knows it under. */
    public function client(): string
    {
        return $this->client;
    }

    /** Whether it is fetching at all, unsaid where no cap made that a question. */
    public function pulling(): WhatADownloadClientSaid
    {
        return $this->pulling;
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TAnswered of object
     * @template TSilent of object
     * @template TSomethingElse of object
     *
     * @param Closure(ADirectionHeld, ADirectionHeld): TAnswered $answered
     * @param Closure(string): TSilent                           $silent
     * @param Closure(): TSomethingElse                          $somethingElse
     *
     * @return TAnswered|TSilent|TSomethingElse
     */
    public function either(Closure $answered, Closure $silent, Closure $somethingElse): object
    {
        $answer = $this->answer;

        if ($answer === null) {
            return $somethingElse();
        }

        return $answer instanceof BothDirectionsHeld ? $answered($answer->down(), $answer->up()) : $silent($answer);
    }

    /** Whether it answered, in words this app has. */
    public function hasAnswered(): bool
    {
        return $this->answer instanceof BothDirectionsHeld && $this->answer->isKnown();
    }

    /** Whether it answered that it does not do what it was asked in one direction. */
    public function misses(): bool
    {
        return $this->answer instanceof BothDirectionsHeld && $this->answer->misses();
    }

    /** Whether it said it is fetching nothing. */
    public function isStopped(): bool
    {
        return $this->pulling === WhatADownloadClientSaid::Stopped;
    }

    private static function named(string $client): string
    {
        $named = trim($client);

        if ($named === '') {
            throw LineSaysNothing::about('client');
        }

        return $named;
    }
}
