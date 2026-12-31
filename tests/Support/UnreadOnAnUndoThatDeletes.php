<?php

declare(strict_types=1);

namespace Tests\Support;

/** The paths this app does not read on the files an undo deletes, and why, on every envelope that names them. */
final readonly class UnreadOnAnUndoThatDeletes
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'HistoryEnvelope.changes[].deleted.reference',
            'because' => 'The curator\'s own reference for a deletion. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'HistoryEnvelope.changes[].deleted.unit.medium',
            'because' => 'Whether a deletion is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
        [
            'path' => 'UndoEnvelope.deletes[].reference',
            'because' => 'The curator\'s own reference for a title that goes. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'UndoEnvelope.deletes[].unit.medium',
            'because' => 'Whether a title that goes is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
        [
            'path' => 'PluginsEnvelope.install.reversed.deletes[].reference',
            'because' => 'The curator\'s own reference for a title that goes. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'PluginsEnvelope.install.reversed.deletes[].unit.medium',
            'because' => 'Whether a title that goes is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
        [
            'path' => 'PluginsEnvelope.removal.went_back.deletes[].reference',
            'because' => 'The curator\'s own reference for a title that goes. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'PluginsEnvelope.removal.went_back.deletes[].unit.medium',
            'because' => 'Whether a title that goes is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.reversed.deletes[].reference',
            'because' => 'The curator\'s own reference for a title that goes. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.reversed.deletes[].unit.medium',
            'because' => 'Whether a title that goes is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
        [
            'path' => 'PluginsEnvelope.update.went_back.deletes[].reference',
            'because' => 'The curator\'s own reference for a title that goes. It is named by its title, and `N11-R12` asks for nothing done to it from here.',
        ],
        [
            'path' => 'PluginsEnvelope.update.went_back.deletes[].unit.medium',
            'because' => 'Whether a title that goes is music or a book. Its `unit` says it: an album, a book, or everything by somebody.',
        ],
    ];
}
