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
            'because' => 'Until when somebody\'s link is good, for `HouseholdEnvelope.members[].way_in`\'s reason.',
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
            'path' => 'InvitationEnvelope.decline',
            'because' => 'Where somebody can decline the invitation. The page the personal link opens declines it too, and that link is what is handed over.',
        ],
        [
            'path' => 'InvitationEnvelope.with_code',
            'because' => 'Whether a one-time code was asked for. The app asks for none, so the answer is always that it was not.',
        ],
    ];
}
