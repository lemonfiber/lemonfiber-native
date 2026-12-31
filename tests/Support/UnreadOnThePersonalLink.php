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
            'path' => 'HouseholdEnvelope.members[].taken_out',
            'because' => 'What taking a member out does to their account, as a value. Before somebody is taken out the stack says it among the findings, which are read.',
        ],
        [
            'path' => 'InvitationEnvelope.with_code',
            'because' => 'Whether a one-time code was asked for. The app asked for it or did not, and the code itself is read where one was given.',
        ],
    ];
}
