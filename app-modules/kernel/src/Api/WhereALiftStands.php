<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * Where a temporary lift of the limits stands against the clock: none, in force with this long left, run out this long ago, or a standing this app has no word for.
 */
final readonly class WhereALiftStands
{
    private function __construct(private ?int $leftFor, private ?int $ranOutAgo, private string $says, private bool $named = true) {}

    /** No lift was asked for. */
    public static function none(): self
    {
        return new self(null, null, '');
    }

    /** A standing the stack names in a word this app has no word for, and what it amounts to in the stack's words. */
    public static function somethingElse(string $says): self
    {
        return new self(null, null, trim($says), named: false);
    }

    /** In force, with this many seconds left, and what it amounts to in the stack's words. */
    public static function inForce(int $seconds, string $says): self
    {
        return new self(self::counted($seconds), null, trim($says));
    }

    /** It ran out this many seconds ago, and what that amounts to in the stack's words. */
    public static function expired(int $seconds, string $says): self
    {
        return new self(null, self::counted($seconds), trim($says));
    }

    /** What the lift amounts to in the stack's words, empty where it gave none. */
    public function says(): string
    {
        return $this->says;
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TNone of object
     * @template TInForce of object
     * @template TExpired of object
     * @template TSomethingElse of object
     *
     * @param Closure(): TNone              $none
     * @param Closure(int): TInForce       $inForce
     * @param Closure(int): TExpired       $expired
     * @param Closure(): TSomethingElse     $somethingElse
     *
     * @return TNone|TInForce|TExpired|TSomethingElse
     */
    public function either(Closure $none, Closure $inForce, Closure $expired, Closure $somethingElse): object
    {
        return match (true) {
            ! $this->named => $somethingElse(),
            $this->leftFor !== null => $inForce($this->leftFor),
            $this->ranOutAgo !== null => $expired($this->ranOutAgo),
            default => $none(),
        };
    }

    private static function counted(int $seconds): int
    {
        if ($seconds < 0) {
            throw LineSaysNothing::negative('respite.seconds', $seconds);
        }

        return $seconds;
    }
}
