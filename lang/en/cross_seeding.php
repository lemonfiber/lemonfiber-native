<?php

declare(strict_types=1);

return [
    'title' => 'Cross-seeding',
    'tool' => 'Run by :tool',
    'state' => [
        'unproven' => 'Not yet proven: its proof has not held',
        'ready' => 'Ready: proven, with nothing else to say',
        'searching' => 'Searching: a pass is running',
        'seeding' => 'Seeding: the last pass added a match, from the files on disk',
        'degraded' => 'Degraded: an indexer failed the last pass',
        'no-match' => 'No match: the last pass added nothing',
    ],
    'client' => [
        'taken' => 'The torrent client takes the tool\'s credential',
        'halted' => 'Additions are halted: the torrent client refuses the tool\'s credential',
    ],
    'indexers' => 'Indexers',
    'no_indexers' => 'The tool names no indexer',
    'credential' => [
        'taken' => 'Takes the tool\'s credential',
        'refused' => ':name refuses the tool\'s credential',
    ],
    'pass' => [
        'title' => 'Last pass',
        'none' => 'No pass has run',
        'dry_run' => 'A dry run: it added nothing',
        'adding' => 'A pass that adds what it matches',
        'started' => 'Started :ago',
        'ended' => 'Ended :ago',
        'running' => 'Still running',
        'indexer_answered' => 'Answered every search',
        'indexer_failed' => ':indexer failed this pass; the others went on',
    ],
    'decision' => [
        'added' => 'Added (:count)',
        'would-add' => 'Would be added by a pass that adds',
        'near-miss' => 'Near-misses: the layout differs, so not matches',
        'partial' => 'Partial: only part of the data matches, so not matches',
        'skipped' => 'Skipped',
        'refused' => 'Refused: not on one filesystem',
    ],
    'link' => [
        'hardlink' => 'Hardlinked at :link',
        'symlink' => 'Symlinked at :link, as a hardlink was not possible',
    ],
    'match' => [
        'on' => 'On :tracker. :detail',
        'would-add' => 'Nothing was added',
        'near-miss' => ':difference',
        'partial' => 'Missing :missing',
        'skipped' => ':why',
        'refused' => 'From :source, the link at :link',
        'none' => 'The last pass matched nothing',
    ],
    'searched' => [
        'started' => 'A pass started',
        'busy' => 'A pass was already running, so none started',
        'unanswered' => 'The tool did not start a pass',
    ],
    'now' => [
        'look' => 'Look only',
        'add' => 'Search and add',
        'prove' => 'Run the proof',
        'searching_has_no_bound' => 'A pass asks every indexer. The stack does not say beforehand what that disturbs or for how long, so nothing is guessed here.',
        'adding_reuses_the_files' => 'A pass that adds links each match to the files already on disk. Nothing is downloaded or copied.',
        'the_proof_is_one_search' => 'The proof checks each credential and runs one test search for an item already here.',
        'running' => 'Running the proof',
        'no_outcome' => 'The stack no longer says what came of it',
        'refused' => 'The stack refused it',
    ],
];
