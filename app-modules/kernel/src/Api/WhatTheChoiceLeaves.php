<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What a choice of filler would leave: each capability left unfilled with the service that would lose it, what the part it stops holds that does not carry over, and who signs in where.
 *
 * Each is what the operator weighs before the yes, and the stack works all of it
 * out before anything is written.
 */
final readonly class WhatTheChoiceLeaves
{
    private function __construct(private WhatNothingFills $unfilled, private WhatStaysBehind $behind, private string $signingIn) {}

    /** These capabilities left unfilled, these things left behind, and what it means for who signs in, in the stack's words, where it means anything. */
    public static function of(WhatNothingFills $unfilled, WhatStaysBehind $behind, string $signingIn = ''): self
    {
        return new self($unfilled, $behind, trim($signingIn));
    }

    /** Each capability left unfilled, with the service that would lose it. */
    public function unfilled(): WhatNothingFills
    {
        return $this->unfilled;
    }

    /** What the part the choice stops holds that its replacement is not carried. */
    public function behind(): WhatStaysBehind
    {
        return $this->behind;
    }

    /** What it means for inviting and for who signs in now, in the stack's words, or empty where it changes nothing there. */
    public function signingIn(): string
    {
        return $this->signingIn;
    }
}
