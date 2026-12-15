<?php

declare(strict_types=1);

return [
    'title' => 'Playback statistics',
    'hosted' => 'This machine runs the recorder',
    'not_hosted' => 'This machine does not run the recorder yet, so nothing new is heard',
    'state' => [
        'unconfigured' => 'Not set up: no media server answers what is played on it',
        'verifying' => 'Not yet proven: its proof has not held',
        'ingesting' => 'Recording: what is played is recorded and read back',
        'backfilled' => 'Complete: the backfill reached the newest play the server reports',
        'forward-only' => 'Recording from now on: the server keeps no record of earlier plays',
        'degraded' => 'Degraded: the media server does not answer',
    ],
    'stale' => 'These are the last known figures: the media server does not answer',
    'last_heard' => 'Last heard :ago',
    'never_heard' => 'Nothing has been heard yet',
    'names_nobody' => 'These are totals for the whole house. They name no member and no title: what one member watched is theirs alone.',
    'reporting' => [
        'kept' => 'The media server keeps a record of earlier plays',
        'not-kept' => 'The media server keeps no record of earlier plays, so nothing older than the recorder\'s first wake is held',
        'unasked' => 'The media server has not been asked whether it keeps a record of earlier plays',
    ],
    'backfill' => [
        'title' => 'Backfill',
        'horizon' => 'The server\'s record begins :ago',
        'done' => 'The backfill is complete',
        'asked' => 'The backfill was asked for and is still filling in',
        'not_asked' => 'No backfill has been asked for: history begins where the recorder first listened',
        'reached' => 'Filled in up to :ago',
    ],
    'days' => [
        'title' => 'Days kept',
        'kept_for' => 'Up to :days days are kept.',
        'none' => 'No day has been recorded yet',
        'plays' => '{0} no plays|{1} one play|[2,*] :count plays',
        'minutes' => '{0} under a minute watched|{1} a minute watched|[2,*] :count minutes watched',
    ],
    'now' => [
        'running' => 'Asking the media server',
        'no_outcome' => 'It ended with nothing to show',
        'refused' => 'The stack refused it',
        'backfill' => 'Fill earlier plays',
        'backfill_reads_the_server' => 'The backfill reads what the media server reports was played before the recorder listened. It changes nothing on the server.',
        'prove' => 'Run the proof',
        'the_proof_reads_one_play_back' => 'The proof reads the play recorded last back from the media server.',
    ],
    'settings' => [
        'title' => 'History and keeping',
        'member_history' => 'Whether each member\'s own viewing history is kept, and how many days playback statistics are kept.',
        'while_off' => 'While members\' viewing history is off, no member\'s history is kept or shown, not even to themselves. Turning it off also forgets every member\'s history kept so far, for good; the totals for the whole house stay.',
        'none' => 'The stack lists neither setting',
    ],
];
