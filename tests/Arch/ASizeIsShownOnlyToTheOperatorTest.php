<?php

declare(strict_types=1);

use Tests\Support\Tree;

/** What a household file would have to name to draw a size. */
const WHAT_DRAWS_A_SIZE = [
    'HowBig',
    'SizeUnit',
    'BinaryPrefix',
    'ASizeAsShown',
    "'sizes.",
    'household.size_',
];

it('draws no size on any screen a member is shown', function (): void {
    $household = array_values(array_filter(
        Tree::filesUnder(Tree::at('app-modules/household'), '.php'),
        static fn(string $file): bool => ! str_contains($file, '/tests/'),
    ));

    expect($household)->not->toBe([]);

    foreach ($household as $file) {
        $said = (string) file_get_contents($file);

        foreach (WHAT_DRAWS_A_SIZE as $naming) {
            expect(str_contains($said, $naming))->toBeFalse(sprintf('%s names %s: a size is shown to the operator alone; a member is told what is left of their allowance, in titles.', $file, $naming));
        }
    }
});
