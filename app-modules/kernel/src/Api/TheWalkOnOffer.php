<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/** The walk a stack would give if one started now, or the reason a walk would stop at first. */
final readonly class TheWalkOnOffer
{
    private function __construct(private WhichWalk|WhyTheWalkthroughStopped $offer) {}

    public static function walking(WhichWalk $walk): self
    {
        return new self($walk);
    }

    public static function stoppingAt(WhyTheWalkthroughStopped $why): self
    {
        return new self($why);
    }

    /**
     * @template TWalking of object
     * @template TStopping of object
     *
     * @param Closure(WhichWalk): TWalking                $walking
     * @param Closure(WhyTheWalkthroughStopped): TStopping $stopping
     *
     * @return TWalking|TStopping
     */
    public function either(Closure $walking, Closure $stopping): object
    {
        return $this->offer instanceof WhichWalk ? $walking($this->offer) : $stopping($this->offer);
    }
}
