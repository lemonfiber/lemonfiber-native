<?php

declare(strict_types=1);

use Tests\Support\Tree;

/** What a household file would have to name to draw what the proofs owed the services an act started came to. */
const WHAT_DRAWS_WHAT_THE_PROOFS_CAME_TO = [
    '->proofs()',
    'WhatTheProofsOwedCameTo',
    'TheServicesLeftRunning',
    'TheProofsOwedAsShown',
    'plugins.proved',
    'what-the-proofs-came-to',
    'a-proof',
];

it('draws no proof an act asked, no service it stopped again or left running, and no reason for either, on any screen a member is shown', function (): void {
    $household = array_values(array_filter(
        Tree::filesUnder(Tree::at('app-modules/household'), '.php'),
        static fn(string $file): bool => ! str_contains($file, '/tests/'),
    ));

    expect($household)->not->toBe([]);

    foreach ($household as $file) {
        $said = (string) file_get_contents($file);

        foreach (WHAT_DRAWS_WHAT_THE_PROOFS_CAME_TO as $naming) {
            expect($said)->not->toContain($naming, sprintf('%s names %s: what the proofs owed came to is shown to the operator alone.', $file, $naming));
        }
    }
});
