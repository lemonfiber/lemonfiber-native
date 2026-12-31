<?php

declare(strict_types=1);

namespace Tests\Support;

/** What the contract carries for a goal of the app that no reader takes up yet, each naming the requirement that asks for it. */
final readonly class UnreadUntilItsGoalIsBuilt
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'ConfigEnvelope.review.findings.active_unread',
            'because' => 'Each download client a change would stop that did not say what it is downloading. `N2-R42` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'HistoryEnvelope.changes[].deleted',
            'because' => 'What became of the files an undo had a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'HistoryEnvelope.changes[].deletes_files',
            'because' => 'Whether putting a change back deletes files. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'InFlightEnvelope.unread',
            'because' => 'Each download client that did not say what it is downloading. `N2-R42` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'LifecycleEnvelope.down',
            'because' => 'Each service a start brought up that did not stay up. `N2-R56` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'StatusEnvelope.low',
            'because' => 'Each disk that is low. `N2-R56` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'UndoEnvelope.deletes',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'UndoEnvelope.offer',
            'because' => 'The name a yes to deleting files gives back. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'UninstallEnvelope.manifest.coming_unread',
            'because' => 'Each download client that did not say what it is downloading. `N13-R14` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'UpdateEnvelope.in_flight_unread',
            'because' => 'Each download client that did not say what it is downloading, before an update. `N2-R42` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'UpdateEnvelope.interrupted_unread',
            'because' => 'Each download client an update stopped that had not said what it was downloading. `N2-R42` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.install.reversed.deletes',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.install.reversed.offer',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.removal.went_back.deletes',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.removal.went_back.offer',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.reversed.deletes',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.reversed.offer',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.update.went_back.deletes',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
        [
            'path' => 'PluginsEnvelope.update.went_back.offer',
            'because' => 'What putting a run back would have a curator delete. `N11-R12` asks for it, and no reader takes it up yet.',
        ],
    ];
}
