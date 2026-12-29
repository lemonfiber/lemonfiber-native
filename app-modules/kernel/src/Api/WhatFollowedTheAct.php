<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What an act did beside itself: each of lemonfiber's own guards it moved, and each step after it that did not come through. */
final readonly class WhatFollowedTheAct
{
    private function __construct(private WhatBecameOfTheMovesInPlace $guards, private TheStepsUnsettled $unsettled) {}

    public static function nothing(): self
    {
        return new self(WhatBecameOfTheMovesInPlace::none(), TheStepsUnsettled::these());
    }

    public static function said(WhatBecameOfTheMovesInPlace $guards, TheStepsUnsettled $unsettled): self
    {
        return new self($guards, $unsettled);
    }

    /** Each of lemonfiber's own guards it moved, or would move, or could not. */
    public function guards(): WhatBecameOfTheMovesInPlace
    {
        return $this->guards;
    }

    /** Each step after it that did not come through. */
    public function unsettled(): TheStepsUnsettled
    {
        return $this->unsettled;
    }
}
