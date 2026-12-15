<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SigningOut;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatSigningOutCameTo;

/**
 * A stack that answers a sign-out as a test told it to, and remembers the sessions it was asked to end.
 */
final class AStackToSignOutOf implements SigningOut
{
    /** @var list<string> */
    private array $ended = [];

    private function __construct(private readonly WhatSigningOutCameTo $answer) {}

    /** A stack that answers every sign-out as `$came` says. */
    public static function answering(WhatSigningOutCameTo $came): self
    {
        return new self($came);
    }

    /** A stack that hears every sign-out. */
    public static function hearing(): self
    {
        return self::answering(WhatSigningOutCameTo::Heard);
    }

    /** A stack nothing reaches, so no sign-out is heard. */
    public static function unreachable(): self
    {
        return self::answering(WhatSigningOutCameTo::Unheard);
    }

    public function signOut(Stack $stack, Session $session): WhatSigningOutCameTo
    {
        $this->ended[] = $session->forTheHeader();

        return $this->answer;
    }

    /**
     * The sessions it was asked to end, in the order it was asked.
     *
     * @return list<string>
     */
    public function ended(): array
    {
        return $this->ended;
    }
}
