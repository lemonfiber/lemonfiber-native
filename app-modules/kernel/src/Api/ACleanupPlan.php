<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * The cleanup plan last drawn and not yet applied, or none: its id, when it was drawn, the space it reclaims and each title it holds candidates of.
 */
final readonly class ACleanupPlan
{
    private function __construct(private ?ACleanupPlanId $id, private ?Instant $drawn, private int $reclaims, private TheTitlesToCleanUp $titles) {}

    public static function drawn(ACleanupPlanId $id, Instant $drawn, int $reclaims, TheTitlesToCleanUp $titles): self
    {
        return new self($id, $drawn, $reclaims, $titles);
    }

    /** No plan waits to be applied. */
    public static function none(): self
    {
        return new self(null, null, 0, TheTitlesToCleanUp::these());
    }

    /**
     * Say what happens where a plan is drawn and where none is.
     *
     * @template TDrawn of object
     * @template TNone of object
     *
     * @param  Closure(ACleanupPlanId, Instant, int, TheTitlesToCleanUp): TDrawn $drawn its id, when it was drawn, the bytes it reclaims and its titles
     * @param  Closure(): TNone                                         $none
     * @return TDrawn|TNone
     */
    public function either(Closure $drawn, Closure $none): object
    {
        return $this->id instanceof ACleanupPlanId && $this->drawn instanceof Instant ? $drawn($this->id, $this->drawn, $this->reclaims, $this->titles) : $none();
    }
}
