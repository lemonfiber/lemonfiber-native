<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * The last cross-seed pass, or the one running, or that none has run.
 */
final readonly class TheLastPass
{
    private function __construct(private ?ACrossSeedPass $pass) {}

    public static function ran(ACrossSeedPass $pass): self
    {
        return new self($pass);
    }

    /** No pass has run. */
    public static function none(): self
    {
        return new self(null);
    }

    /**
     * Say what happens for a pass and for none.
     *
     * @template TRan of object
     * @template TNone of object
     *
     * @param  Closure(ACrossSeedPass): TRan $ran
     * @param  Closure(): TNone              $none
     * @return TRan|TNone
     */
    public function either(Closure $ran, Closure $none): object
    {
        return $this->pass instanceof ACrossSeedPass ? $ran($this->pass) : $none();
    }
}
