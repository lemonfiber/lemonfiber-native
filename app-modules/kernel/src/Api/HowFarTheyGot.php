<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * How far through something a member got: to the end, part of the way, or unknown where the device did not say.
 */
final readonly class HowFarTheyGot
{
    private function __construct(private bool $said, private ?int $percent) {}

    public static function finished(): self
    {
        return new self(said: true, percent: null);
    }

    /** So many percent of the way through. */
    public static function partly(int $percent): self
    {
        return new self(said: true, percent: $percent);
    }

    /** The device that played it did not say. */
    public static function unknown(): self
    {
        return new self(said: false, percent: null);
    }

    /**
     * @template TFinished of object
     * @template TPartly of object
     * @template TUnknown of object
     *
     * @param Closure(): TFinished  $finished
     * @param Closure(int): TPartly $partly
     * @param Closure(): TUnknown   $unknown
     *
     * @return TFinished|TPartly|TUnknown
     */
    public function either(Closure $finished, Closure $partly, Closure $unknown): object
    {
        if (! $this->said) {
            return $unknown();
        }

        return $this->percent === null ? $finished() : $partly($this->percent);
    }
}
