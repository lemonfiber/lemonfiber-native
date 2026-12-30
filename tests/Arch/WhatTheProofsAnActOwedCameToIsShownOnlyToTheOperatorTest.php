<?php

declare(strict_types=1);

use Tests\Support\Tree;

/** What a household file would have to name to draw what a first start claimed, could not claim or could not stop again, or what the proofs owed came to. */
const WHAT_DRAWS_WHAT_THE_PROOFS_CAME_TO = [
    '->proofs()',
    '->claims()',
    '->unstopped()',
    '->notPutBack()',
    'WhatTheProofsOwedCameTo',
    'WhatClaimingCameTo',
    'ThePartsInFront',
    'APartInFront',
    'TheServicesLeftRunning',
    'TheProofsOwedAsShown',
    'plugins.proved',
    'stacks.reset.not_put_back',
    'what-the-proofs-came-to',
    'what-a-start-came-to',
    'what-a-start-left',
    'a-part-in-front',
    'services-left-running',
    'a-proof',
];

it('draws no proof an act asked, no part it claimed or could not claim, no service it stopped again or left running, and no reason for any, on any screen a member is shown', function (): void {
    $household = array_values(array_filter(
        Tree::filesUnder(Tree::at('app-modules/household'), '.php'),
        static fn(string $file): bool => ! str_contains($file, '/tests/'),
    ));

    expect($household)->not->toBe([]);

    foreach ($household as $file) {
        $said = (string) file_get_contents($file);

        foreach (WHAT_DRAWS_WHAT_THE_PROOFS_CAME_TO as $naming) {
            expect(str_contains($said, $naming))->toBeFalse(sprintf('%s names %s: what the proofs owed came to is shown to the operator alone.', $file, $naming));
        }
    }
});
