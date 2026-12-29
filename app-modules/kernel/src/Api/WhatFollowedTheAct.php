<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What an act did beside itself: each of lemonfiber's own guards it moved, each step after it that did not come through, and each service that did not stop or start as it was to. */
final readonly class WhatFollowedTheAct
{
    private function __construct(private WhatBecameOfTheMovesInPlace $guards, private TheStepsUnsettled $unsettled, private TheServicesNotMoved $notMoved) {}

    public static function nothing(): self
    {
        return new self(WhatBecameOfTheMovesInPlace::none(), TheStepsUnsettled::these(), TheServicesNotMoved::these());
    }

    public static function said(WhatBecameOfTheMovesInPlace $guards, TheStepsUnsettled $unsettled): self
    {
        return new self($guards, $unsettled, TheServicesNotMoved::these());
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

    /** The same, with each service that did not stop or start as it was to. */
    public function without(TheServicesNotMoved $services): self
    {
        return new self($this->guards, $this->unsettled, $services);
    }

    /** Each service that did not stop or start as it was to, or did not become healthy. */
    public function notMoved(): TheServicesNotMoved
    {
        return $this->notMoved;
    }
}
