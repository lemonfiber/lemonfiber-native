<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * One service whose own files lie in what lemonfiber keeps, and so go with it, with where they are.
 *
 * @implements IteratorAggregate<int, string>
 */
final readonly class AServicesOwnFiles implements IteratorAggregate
{
    /** @param list<string> $at */
    private function __construct(private ServiceId $service, private array $at) {}

    public static function of(ServiceId $service, string ...$at): self
    {
        return new self($service, array_values($at));
    }

    public function service(): ServiceId
    {
        return $this->service;
    }

    /** @return Traversable<int, string> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->at);
    }
}
