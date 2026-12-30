<?php

declare(strict_types=1);

use Tests\Support\Tree;

/** What a household file would have to name to draw the clients a changed login was handed on to. */
const WHAT_DRAWS_WHERE_A_LOGIN_WENT = [
    '->consumers',
    'TheHoldersReached',
    'AHolderAsShown',
    'config.handed_on',
    'the-review',
];

it('draws no client a changed login was handed on to on any screen a member is shown', function (): void {
    $household = array_values(array_filter(
        Tree::filesUnder(Tree::at('app-modules/household'), '.php'),
        static fn(string $file): bool => ! str_contains($file, '/tests/'),
    ));

    expect($household)->not->toBe([]);

    foreach ($household as $file) {
        $said = (string) file_get_contents($file);

        foreach (WHAT_DRAWS_WHERE_A_LOGIN_WENT as $naming) {
            expect(str_contains($said, $naming))->toBeFalse(sprintf('%s names %s: the clients a login was handed on to are shown to the operator alone.', $file, $naming));
        }
    }
});
