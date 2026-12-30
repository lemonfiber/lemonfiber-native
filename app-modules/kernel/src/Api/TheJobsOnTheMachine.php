<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use Closure;

/** Each job the machine keeps running for lemonfiber, or that the stack could not read them. */
final readonly class TheJobsOnTheMachine
{
    /** @param list<AJobOnTheMachine>|null $jobs */
    private function __construct(private ?array $jobs) {}

    /** These, in the stack's order, which may be none. */
    public static function these(AJobOnTheMachine ...$jobs): self
    {
        return new self(array_values($jobs));
    }

    public static function unread(): self
    {
        return new self(null);
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TRead of object
     * @template TUnread of object
     *
     * @param Closure(AJobOnTheMachine...): TRead $read
     * @param Closure(): TUnread                  $unread
     *
     * @return TRead|TUnread
     */
    public function either(Closure $read, Closure $unread): object
    {
        return $this->jobs === null ? $unread() : $read(...$this->jobs);
    }
}
