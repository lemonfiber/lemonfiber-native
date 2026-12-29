<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\Ability;
use Modules\Kernel\Api\Capabilities;
use Modules\Kernel\Api\HowOftenAScreenLooks;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\WhetherItIsOffered;

/**
 * What one stack said it can do, when, and to which session.
 *
 * Asking ends one of two ways, and each answers a path differently: the stack
 * declared what it serves, or it could not be asked. Held with the moment it was asked and the session it was
 * asked with, because what an account may ask for is part of the answer, and
 * an answer is an opinion once it is old.
 */
final readonly class WhatAStackDeclared
{
    private function __construct(
        private ?Capabilities $said,
        private Session $askedWith,
        private Instant $at,
    ) {}

    /** The stack said what it serves. */
    public static function declared(Capabilities $declared, Session $askedWith, Instant $at): self
    {
        return new self($declared, $askedWith, $at);
    }

    /** The stack could not be asked, or what it said could not be read. */
    public static function unasked(Session $askedWith, Instant $at): self
    {
        return new self(null, $askedWith, $at);
    }

    /**
     * What a request at this path is, on this stack.
     *
     * One that could not be asked offers everything, and asking reports why it
     * could not.
     */
    public function at(Ability $path): WhetherItIsOffered
    {
        return $this->said instanceof Capabilities ? $this->said->whetherItOffers($path) : WhetherItIsOffered::NotKnown;
    }

    /** Which of the session's own acts the stack said are not working; none where it declared nothing. */
    public function notWorking(): TheActsNotWorking
    {
        return $this->said instanceof Capabilities ? $this->said->actsNotWorking() : TheActsNotWorking::none();
    }

    /** Whether this is what the stack says to this session: another session is another account, and its answer is its own. */
    public function isFor(Session $session): bool
    {
        return $this->askedWith->is($session);
    }

    /**
     * Whether a screen opening now asks the stack again.
     *
     * An answer is held as long as a screen showing what changes slowly would
     * hold one, so a screen opened after a break asks the stack again. A stack
     * that could not be asked is asked again as soon as a broken stream would
     * be opened again, because it is a machine that just failed to answer.
     */
    public function isOlderThanABreakAt(Instant $now): bool
    {
        $lasts = $this->said instanceof Capabilities
            ? HowOftenAScreenLooks::WhileOpen
            : HowOftenAScreenLooks::AfterABreak;

        return $now->epochSeconds() - $this->at->epochSeconds() >= $lasts->seconds();
    }
}
