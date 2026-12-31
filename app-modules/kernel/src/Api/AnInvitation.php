<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * One invitation, as the stack answered it: made, or only described.
 *
 * A rehearsal says the whole answer without writing any of it — the name is
 * the one asked for, the address is the stack's, and what has run out has just
 * been read — so the one thing separating it from an account that exists is
 * which constructor made it. Each is its own named constructor rather than a
 * flag, so a reader never has to remember which way round a boolean was.
 *
 * What it grants is added rather than defaulted: an offer that set nothing
 * about access writes nothing, which is not the same as one that set no
 * restrictions, and {@see self::granted()} says which arm it is on.
 */
final readonly class AnInvitation
{
    private function __construct(
        private AnInvitationToHand $toHand,
        private WhereTheInvitationStands $standing,
        private WhetherTheyCanAsk $linked,
        private WhoWasTakenBack $withdrawn,
        private WhoWasSwitchedOff $suspended,
        private bool $rehearsed,
        private ?WhatWasGranted $granted = null,
        private ?AWayIn $wayIn = null,
        private ?WhereTheyWereSignedOut $signedOut = null,
        private ?WhereTheyAccept $accepting = null,
    ) {}

    /** What inviting them would come to, with nothing made, taken back or switched off. */
    public static function rehearsed(
        AnInvitationToHand $toHand,
        WhereTheInvitationStands $standing,
        WhetherTheyCanAsk $linked,
        WhoWasTakenBack $withdrawn,
        WhoWasSwitchedOff $suspended,
    ): self {
        return new self($toHand, $standing, $linked, $withdrawn, $suspended, rehearsed: true);
    }

    /** What inviting them came to, carried out. */
    public static function carriedOut(
        AnInvitationToHand $toHand,
        WhereTheInvitationStands $standing,
        WhetherTheyCanAsk $linked,
        WhoWasTakenBack $withdrawn,
        WhoWasSwitchedOff $suspended,
    ): self {
        return new self($toHand, $standing, $linked, $withdrawn, $suspended, rehearsed: false);
    }

    /** The same answer, with what it wrote, or would write, on the account. */
    public function granting(WhatWasGranted $granted): self
    {
        return new self($this->toHand, $this->standing, $this->linked, $this->withdrawn, $this->suspended, $this->rehearsed, $granted, $this->wayIn, $this->signedOut, $this->accepting);
    }

    /** The same, with what it hands them to get in with. */
    public function lettingInBy(AWayIn $wayIn): self
    {
        return new self($this->toHand, $this->standing, $this->linked, $this->withdrawn, $this->suspended, $this->rehearsed, $this->granted, $wayIn, $this->signedOut, $this->accepting);
    }

    /** The same, with each place it signs them out of. */
    public function signingOut(WhereTheyWereSignedOut $signedOut): self
    {
        return new self($this->toHand, $this->standing, $this->linked, $this->withdrawn, $this->suspended, $this->rehearsed, $this->granted, $this->wayIn, $signedOut, $this->accepting);
    }

    /** The same, accepted there. */
    public function acceptedAt(WhereTheyAccept $accepting): self
    {
        return new self($this->toHand, $this->standing, $this->linked, $this->withdrawn, $this->suspended, $this->rehearsed, $this->granted, $this->wayIn, $this->signedOut, $accepting);
    }

    /** Where they accept it, which is here unless the stack named a host. */
    public function accepting(): WhereTheyAccept
    {
        return $this->accepting ?? WhereTheyAccept::here();
    }

    /** What it hands them to get in with, or nothing. */
    public function wayIn(): AWayIn
    {
        return $this->wayIn ?? AWayIn::none();
    }

    /** Where it signed them out, or on a rehearsal would; none where it signs them out nowhere. */
    public function signedOut(): WhereTheyWereSignedOut
    {
        return $this->signedOut ?? WhereTheyWereSignedOut::of();
    }

    /** The name, the address and how long it stands. */
    public function toHand(): AnInvitationToHand
    {
        return $this->toHand;
    }

    /** What the stack found where this was going. */
    public function standing(): WhereTheInvitationStands
    {
        return $this->standing;
    }

    /** Whether the request service knows about them yet. */
    public function linked(): WhetherTheyCanAsk
    {
        return $this->linked;
    }

    /** Invitations nobody claimed in time, taken back on the way past, or that would be. */
    public function withdrawn(): WhoWasTakenBack
    {
        return $this->withdrawn;
    }

    /** Resets that lapsed, switched off on the way past and kept, or that would be. */
    public function suspended(): WhoWasSwitchedOff
    {
        return $this->suspended;
    }

    /** Whether sending what a rehearsal described may be offered: not where a word of it is one this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->linked)
            && (! $this->granted instanceof WhatWasGranted || $this->granted->isOffered());
    }

    /** Whether this only described the invitation, making nothing. */
    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }

    /**
     * What it wrote on the account, or that it wrote nothing about access at all.
     *
     * @template TGranted of object
     * @template TNothing of object
     *
     * @param Closure(WhatWasGranted): TGranted $these
     * @param Closure(): TNothing               $nothing
     *
     * @return TGranted|TNothing
     */
    public function granted(Closure $these, Closure $nothing): object
    {
        return $this->granted instanceof WhatWasGranted ? $these($this->granted) : $nothing();
    }
}
