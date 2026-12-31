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
    private function __construct(private HowSomebodyGetsIn $way, private string $said, private string $locked, private array $moments, private string $host = '', private bool $hasAccepted = false) {}

    /** In that way, in the stack's sentence, with those moments; a blank sentence is refused. */
    public static function said(HowSomebodyGetsIn $way, string $said, AMomentOfTheirWayIn ...$moments): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('way_said');
        }

        return new self($way, $said, '', array_values($moments));
    }

    /** With the account they have at that host, accepted or not yet; a blank host is refused. */
    public static function withAnAccountAt(string $host, bool $hasAccepted, AMomentOfTheirWayIn ...$moments): self
    {
        if (trim($host) === '') {
            throw InvitationSaysNothing::about('own_account');
        }

        return new self(HowSomebodyGetsIn::NotKnown, '', '', array_values($moments), $host, $hasAccepted);
    }

    /** The stack said nothing of it. */
    public static function unsaid(): self
    {
        return new self(HowSomebodyGetsIn::NotKnown, '', '', []);
    }

    /** Getting in that way, with their account locked or left off, in the stack's sentence; a blank one is refused. */
    public static function lockedOut(self $getsIn, string $said, AMomentOfTheirWayIn ...$moments): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('locked');
        }

        return new self($getsIn->way, $getsIn->said, $said, [...$getsIn->moments, ...array_values($moments)], $getsIn->host, $getsIn->hasAccepted);
    }

    public function way(): HowSomebodyGetsIn
    {
        return $this->way;
    }

    /** The host outside the stack that holds their account, or empty where none does. */
    public function host(): string
    {
        return $this->host;
    }

    /** Whether they accepted what was shared with the account they have at that host. */
    public function hasAccepted(): bool
    {
        return $this->hasAccepted;
    }

    /** Whether anything is known of it: the stack's sentence, or where their account is held. */
    public function isSaid(): bool
    {
        return $this->said !== '' || $this->host !== '';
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
