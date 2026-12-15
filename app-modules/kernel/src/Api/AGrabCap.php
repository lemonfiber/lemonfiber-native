<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * A filter's cap: so many grabs inside a window of so many seconds, or none.
 */
final readonly class AGrabCap
{
    private function __construct(private bool $capped, private int $grabs, private int $window) {}

    public static function of(int $grabs, int $windowSeconds): self
    {
        return new self(capped: true, grabs: $grabs, window: $windowSeconds);
    }

    /** The filter grabs without a cap. */
    public static function none(): self
    {
        return new self(capped: false, grabs: 0, window: 0);
    }

    /**
     * Say what happens for a cap and for none.
     *
     * @template TCapped of object
     * @template TUncapped of object
     *
     * @param  Closure(int, int): TCapped $capped   the grabs it allows and its window's length in seconds
     * @param  Closure(): TUncapped       $uncapped
     * @return TCapped|TUncapped
     */
    public function either(Closure $capped, Closure $uncapped): object
    {
        return $this->capped ? $capped($this->grabs, $this->window) : $uncapped();
    }
}
