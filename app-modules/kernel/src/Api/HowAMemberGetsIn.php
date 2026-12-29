<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

use function trim;

/**
 * How one member gets in: the stack's word and sentence for it, the stack's sentence about a lock, and each moment on record.
 *
 * @implements IteratorAggregate<int, AMomentOfTheirWayIn>
 */
final readonly class HowAMemberGetsIn implements IteratorAggregate
{
    /** @param list<AMomentOfTheirWayIn> $moments */
    private function __construct(private HowSomebodyGetsIn $way, private string $said, private string $locked, private array $moments) {}

    /** In that way, in the stack's sentence, with those moments; a blank sentence is refused. */
    public static function said(HowSomebodyGetsIn $way, string $said, AMomentOfTheirWayIn ...$moments): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('way_said');
        }

        return new self($way, $said, '', array_values($moments));
    }

    /** The stack said nothing of it. */
    public static function unsaid(): self
    {
        return new self(HowSomebodyGetsIn::NotKnown, '', '', []);
    }

    /** The same, with their account locked or left off, in the stack's sentence; a blank one is refused. */
    public function lockedOut(string $said, AMomentOfTheirWayIn ...$moments): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('locked');
        }

        return new self($this->way, $this->said, $said, [...$this->moments, ...array_values($moments)]);
    }

    public function way(): HowSomebodyGetsIn
    {
        return $this->way;
    }

    /** The stack's sentence for it, or empty where it said nothing. */
    public function inTheStacksWords(): string
    {
        return $this->said;
    }

    /** The stack's sentence about the lock on their account, or empty where there is none. */
    public function aboutTheLock(): string
    {
        return $this->locked;
    }

    /** @return Traversable<int, AMomentOfTheirWayIn> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->moments);
    }
}
