<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The paths this app does not read on what an act that started services for the first time came to, and why.
 *
 * Its claims are connections and its proofs are proofs, each read by the
 * reader of its kind, so what that reader leaves unread is left unread here
 * for the same reason. Part of {@see WhatThisAppDoesNotRead::rows()}.
 */
final readonly class UnreadOnWhatAFirstStartCameTo
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'LifecycleEnvelope.down[].service',
            'because' => 'What the stack files a service that did not stay up under. The screen names it by its `name`, and `N2-R56` asks for nothing done to it from there.',
        ],
        [
            'path' => 'LifecycleEnvelope.claimed[].state.path',
            'because' => 'As `SeedEnvelope.wirings[].state.path`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'LifecycleEnvelope.claimed[].state.service',
            'because' => 'As `SeedEnvelope.wirings[].state.service`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'LifecycleEnvelope.proved[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'LifecycleEnvelope.proved[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'LifecycleEnvelope.proved[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'LifecycleEnvelope.proved[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'ResetEnvelope.not_put_back[].state.path',
            'because' => 'As `SeedEnvelope.wirings[].state.path`: a connection a reset could not put back is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'ResetEnvelope.not_put_back[].state.service',
            'because' => 'As `SeedEnvelope.wirings[].state.service`: a connection a reset could not put back is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'SettingsEnvelope.change.claimed[].state.path',
            'because' => 'As `SeedEnvelope.wirings[].state.path`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'SettingsEnvelope.change.claimed[].state.service',
            'because' => 'As `SeedEnvelope.wirings[].state.service`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.claimed[].state.path',
            'because' => 'As `SeedEnvelope.wirings[].state.path`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.claimed[].state.service',
            'because' => 'As `SeedEnvelope.wirings[].state.service`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'UpdateEnvelope.claimed[].state.path',
            'because' => 'As `SeedEnvelope.wirings[].state.path`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'UpdateEnvelope.claimed[].state.service',
            'because' => 'As `SeedEnvelope.wirings[].state.service`: a claim a first start asked is read by the reader of a wiring run\'s connection.',
        ],
        [
            'path' => 'UpdateEnvelope.proved[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'UpdateEnvelope.proved[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'UpdateEnvelope.proved[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'UpdateEnvelope.proved[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
    ];
}
