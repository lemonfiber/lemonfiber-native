<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * The id a stack drew a cleanup plan under, which applying that plan, and no other, takes.
 *
 * A type rather than a string because applying sends it back: a plan id and a
 * job's name are both strings on the same surface, and passing one where the
 * other belongs would ask the stack to apply something nobody confirmed.
 */
final readonly class ACleanupPlanId
{
    private function __construct(private string $id) {}

    public static function drawnAs(string $id): self
    {
        return new self(trim($id));
    }

    /** The id, as the stack drew it. */
    public function shown(): string
    {
        return $this->id;
    }
}
