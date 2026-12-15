<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * What came of saying the app is in use: when the renewed grant lapses, or why the core renewed nothing.
 */
final readonly class HowSayingItIsInUseWent
{
    private function __construct(private Instant|Obstacle $answer) {}

    /** The core renewed the member's grant to play, which now lapses at this moment. */
    public static function renewed(Instant $lapsesAt): self
    {
        return new self($lapsesAt);
    }

    /** It renewed nothing, and this is why. */
    public static function refused(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * Say what happens in both cases, and get back what you built.
     *
     * @template TRenewed of object
     * @template TRefused of object
     *
     * @param  Closure(Instant): TRenewed  $renewed
     * @param  Closure(Obstacle): TRefused  $refused
     * @return TRenewed|TRefused
     */
    public function either(Closure $renewed, Closure $refused): object
    {
        return $this->answer instanceof Instant ? $renewed($this->answer) : $refused($this->answer);
    }
}
