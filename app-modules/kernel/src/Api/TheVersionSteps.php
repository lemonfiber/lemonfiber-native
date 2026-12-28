<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_any;
use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each service of a plugin an update moves to another version, in the stack's order.
 *
 * @implements IteratorAggregate<int, AVersionStep>
 */
final readonly class TheVersionSteps implements IteratorAggregate
{
    /** @param list<AVersionStep> $steps */
    private function __construct(private array $steps) {}

    /** Each step, in order. */
    public static function these(AVersionStep ...$steps): self
    {
        return new self(array_values($steps));
    }

    /** Whether the stack will not take one of them, so the plugin stays as it is. */
    public function areRefused(): bool
    {
        return array_any($this->steps, static fn(AVersionStep $step): bool => $step->isRefused());
    }

    /** The services that nothing puts back once they move. */
    public function permanent(): Services
    {
        $permanent = [];

        foreach ($this->steps as $step) {
            if ($step->isPermanent()) {
                $permanent[] = $step->service();
            }
        }

        return Services::these(...$permanent);
    }

    /** @return Traversable<int, AVersionStep> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->steps);
    }
}
