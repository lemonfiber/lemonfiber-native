<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One invitation, as the stack answered it, flattened for the template.
 *
 * `rehearsed` is the first thing a template reads: a rehearsal is drawn as
 * what inviting them would come to, and never as an account that exists.
 * `mayBeSent` is true only on a rehearsal that found something to send, so
 * the yes is never offered for somebody who has already joined, nor for a
 * rehearsal naming what it would write in a word this app has no word for.
 */
final readonly class AnInvitationAsShown
{
    /**
     * @param bool                      $rehearsed     whether this only described the invitation
     * @param bool                      $mayBeSent     whether this is a rehearsal the operator may now agree to
     * @param string                    $notOffered    the catalogue key said in place of the yes where a word of the rehearsal is one this app has no word for, or empty
     * @param string                    $standingSaid  the catalogue key for what the stack found
     * @param string                    $askingSaid    the catalogue key for whether the request service knows them yet
     * @param AnInvitationToHandAsShown $toHand        the name, the address, its caution, the hours and whether to hand it over
     * @param WhatWasGrantedAsShown     $granted       what it writes on the account
     * @param list<string>              $withdrawn     the invitations taken back on the way past, or that would be
     * @param string                    $withdrawnSaid the catalogue key for what those are: taken back, or that would be
     * @param list<string>              $suspended     the lapsed resets switched off on the way past and kept, or that would be
     * @param string                    $suspendedSaid the catalogue key for what those are: switched off, or that would be
     * @param AWayInAsShown|null            $wayIn     what they get in with, or nothing where nothing is handed over
     * @param WhereTheyWereSignedOutAsShown $signedOut where a reset signs them out, or would
     * @param ALineToSay|null $elsewhere where they accept it outside the stack, or nothing where they choose a password here
     * @param bool $wasSharedBefore whether the media server was shared with them already, and not by lemonfiber
     */
    public function __construct(
        public bool $rehearsed,
        public bool $mayBeSent,
        public string $notOffered,
        public string $standingSaid,
        public string $askingSaid,
        public AnInvitationToHandAsShown $toHand,
        public WhatWasGrantedAsShown $granted,
        public array $withdrawn,
        public string $withdrawnSaid,
        public array $suspended,
        public string $suspendedSaid,
        public ?AWayInAsShown $wayIn,
        public WhereTheyWereSignedOutAsShown $signedOut,
        public ?ALineToSay $elsewhere = null,
        public bool $wasSharedBefore = false,
    ) {}
}
