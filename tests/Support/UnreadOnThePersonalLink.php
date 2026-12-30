<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The paths this app does not read on the personal link somebody gets in by, and on how each person gets in, and why.
 *
 * Part of {@see WhatThisAppDoesNotRead::rows()}.
 */
final readonly class UnreadOnThePersonalLink
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'HouseholdEnvelope.members[].chosen',
            'because' => 'When and where somebody chose their password. The household list says of each person that they joined, were invited, or are switched off, which is `standing`.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].code_used',
            'because' => 'When somebody signed in with a one-time code. The app asks for none, so no list of its own says one was used.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].invited_at',
            'because' => 'When somebody was invited or reset. The household list says that they were, off `standing`.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].link_until',
            'because' => 'Until when somebody\'s link is good, for `InvitationEnvelope.link`\'s reason.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].locked',
            'because' => 'The lock the media server put on an account for wrong passwords. No screen of the app draws one.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].way_in',
            'because' => 'How somebody gets in, as a value. No screen of the app draws it.',
        ],
        [
            'path' => 'HouseholdEnvelope.members[].way_said',
            'because' => 'The same in the stack\'s words, for `HouseholdEnvelope.members[].way_in`\'s reason.',
        ],
        [
            'path' => 'InvitationEnvelope.code',
            'because' => 'The one-time code. It is answered only to an act that asked for one, and the app asks for none.',
        ],
        [
            'path' => 'InvitationEnvelope.with_code',
            'because' => 'Whether a one-time code was asked for. The app asks for none, so the answer is always that it was not.',
        ],
        [
            'path' => 'InvitationEnvelope.encrypted',
            'because' => 'Whether what is typed on the personal link\'s page is encrypted, for `InvitationEnvelope.link`\'s reason.',
        ],
        [
            'path' => 'InvitationEnvelope.link',
            'because' => 'The personal link. The invitation the app hands over carries the media server\'s address and the join link.',
        ],
        [
            'path' => 'InvitationEnvelope.link_until',
            'because' => 'Until when the personal link is good, for `InvitationEnvelope.link`\'s reason.',
        ],
        [
            'path' => 'InvitationEnvelope.signed_out',
            'because' => 'Where a reset signed somebody out and where not. The screen says of a reset that the password is taken off, which is `standing`.',
        ],
    ];
}
