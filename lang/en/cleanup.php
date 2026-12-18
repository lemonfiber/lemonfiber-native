<?php

declare(strict_types=1);

return [
    'title' => 'Library cleanup',
    'idle_days' => '{1} A title nobody has played for a day becomes a candidate|[0,*] A title nobody has played for :count days becomes a candidate',
    'refused' => 'The last plan asked for was refused',
    'names_nobody' => 'The evidence is the household’s playback as the stack counts it. It names nobody.',
    'state' => [
        'unconfigured' => 'Not set up: no media server reports what is played, or no curator files films or series',
        'idle' => 'Idle: no plan waits to be confirmed',
        'dry-run' => 'Rehearsed: a plan was drawn and nothing was removed',
        'awaiting-confirmation' => 'A plan waits for you to confirm it',
        'cleaning' => 'Removing the files of the plan you confirmed',
        'degraded' => 'Degraded: what was played, what was asked for or what the curators hold could not be read, so nothing is chosen',
        'held' => 'Held: plans are drawn and none is applied',
    ],
    'kind' => [
        'movies' => 'Film',
        'tv' => 'Series',
    ],
    'rule' => [
        'played-and-idle' => 'Chosen because it was played, nobody has played it since, no request for it is open and nobody who asked for it left it unfinished',
    ],
    'came_to' => [
        'removed' => 'Removed',
        'kept' => 'Kept',
        'already-gone' => 'Already gone',
    ],
    'plan' => [
        'title' => 'The plan',
        'none' => 'No plan is drawn.',
        'nothing_matches' => 'The last plan found nothing to remove.',
        'drawn' => 'Drawn :ago',
        'reclaims' => '{1} One file, giving back :figure :unit|[2,*] :count files, giving back :figure :unit',
    ],
    'candidate' => [
        'size' => ':figure :unit',
        'evidence' => 'Last played :ago · :finished',
        'none' => 'No file of this title was chosen.',
        'finished' => '{0} never finished|{1} finished once|[2,*] finished :count times',
    ],
    'applied' => [
        'title' => 'Last cleanup',
        'when' => 'Ran :ago',
        'none' => 'Nothing was removed yet.',
        'why' => 'Why: :why',
    ],
    'confirm' => [
        'removes' => '{1} Remove one file, giving back :figure :unit?|[2,*] Remove :count files, giving back :figure :unit?',
        'only_this_plan' => 'This covers the plan shown and no other. A plan drawn again is confirmed again.',
        'what_stays' => 'Each title stays listed and is no longer looked for, and every request for it stays answered.',
        'remove' => 'Remove them',
        'keep' => 'Keep them',
    ],
    'now' => [
        'running' => 'Asked of the stack',
        'no_outcome' => 'The stack did not say what came of it',
        'refused' => 'The stack refused',
        'held' => 'Cleanup is held, so no plan is applied.',
        'review' => 'Review and remove',
        'a_plan_removes_nothing' => 'A plan lists every candidate and removes nothing.',
        'plan' => 'Draw a plan',
        'the_proof_reads_the_sources' => 'The proof reads what was played, what was asked for and what the curators hold, and removes nothing.',
        'prove' => 'Prove it',
    ],
];
