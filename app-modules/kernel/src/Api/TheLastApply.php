<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * What the last apply of a cleanup plan came to, or none where nothing was applied yet.
 */
final readonly class TheLastApply
{
    private function __construct(private ?Instant $at, private ?ACleanupPlanId $plan, private TheFilesCleaned $files) {}

    public static function at(Instant $at, ACleanupPlanId $plan, TheFilesCleaned $files): self
    {
        return new self($at, $plan, $files);
    }

    /** Nothing was applied yet. */
    public static function none(): self
    {
        return new self(null, null, TheFilesCleaned::these());
    }

    /**
     * Say what happens where a plan was applied and where none was.
     *
     * @template TApplied of object
     * @template TNone of object
     *
     * @param  Closure(Instant, ACleanupPlanId, TheFilesCleaned): TApplied $applied when, the plan's id, and each file
     * @param  Closure(): TNone                                    $none
     * @return TApplied|TNone
     */
    public function either(Closure $applied, Closure $none): object
    {
        return $this->at instanceof Instant && $this->plan instanceof ACleanupPlanId ? $applied($this->at, $this->plan, $this->files) : $none();
    }
}
