<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** How one member gets in, as the operator reads it. */
final readonly class HowTheyGetInAsShown
{
    /**
     * @param string                    $said    the stack's sentence for it, or empty where it said nothing
     * @param string                    $locked  the stack's sentence about a lock on their account, or empty
     * @param list<AMomentToSayAsShown> $moments each moment on record, in the stack's order
     * @param ALineToSay|null           $elsewhere where their account is held outside the stack, and whether they accepted, or nothing where it is held here
     */
    public function __construct(public string $said, public string $locked, public array $moments, public ?ALineToSay $elsewhere = null) {}
}
