<?php

declare(strict_types=1);

use Tests\Support\Tree;

/** What a household file would have to name to draw the proofs a plugin owes. */
const WHAT_DRAWS_THE_PROOFS_A_PLUGIN_OWES = [
    '->owes()',
    'ProofOwed',
    'ProofsOwed',
    'plugins.owed',
    'plugins.installed_it_owing',
    'plugins.updated_it_owing',
    'the-plugin',
];

it('draws no proof a plugin owes on any screen a member is shown', function (): void {
    $household = array_values(array_filter(
        Tree::filesUnder(Tree::at('app-modules/household'), '.php'),
        static fn(string $file): bool => ! str_contains($file, '/tests/'),
    ));

    expect($household)->not->toBe([]);

    foreach ($household as $file) {
        $said = (string) file_get_contents($file);

        foreach (WHAT_DRAWS_THE_PROOFS_A_PLUGIN_OWES as $naming) {
            expect(str_contains($said, $naming))->toBeFalse(sprintf('%s names %s: the proofs a plugin owes are shown to the operator alone.', $file, $naming));
        }
    }
});
