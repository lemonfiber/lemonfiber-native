<?php

declare(strict_types=1);

use Modules\Kernel\Api\HowTheImportLinked;
use Modules\Kernel\Api\WalkthroughStep;
use Modules\Kernel\Api\WhatToDoNext;
use Modules\Kernel\Api\WhereTheWalkthroughIs;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Tests\Support\TheGeneratedEnvelopes;
use Tests\Support\TheWireUnions;

it('every step a walkthrough can narrate or stop at has a case', function (): void {
    $words = TheWireUnions::unionIn(TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), 'step');

    expect($words)->not->toBe([], 'no step union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(WalkthroughStep::cases()))->toBe($words);
});

it('everywhere a walkthrough can end up has a case', function (): void {
    $words = TheWireUnions::unionIn(TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), 'state');

    expect($words)->not->toBe([], 'no state union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(WhereTheWalkthroughIs::cases()))->toBe($words);
});

it('every walk a stack can be offered has a case', function (): void {
    $words = TheWireUnions::unionIn(TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), 'shape');

    expect($words)->not->toBe([], 'no shape union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(WhichWalk::cases()))->toBe($words);
});

it('everything an import can have done with the file has a case', function (): void {
    $words = TheWireUnions::unionIn(TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), 'link');

    expect($words)->not->toBe([], 'no link union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(HowTheImportLinked::cases()))->toBe($words);
});

it('every reason a walkthrough can stop for has a case', function (): void {
    $words = TheWireUnions::unionIn(TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), 'reason');

    expect($words)->not->toBe([], 'no reason union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(WhyTheWalkthroughStopped::cases()))->toBe($words);
});

it('everything a walkthrough can hand over to has a case', function (): void {
    // A list of the union rather than the union itself, which `unionIn` does
    // not read, so the list is matched here.
    preg_match_all("/\\bnext: list<((?:'[a-z_-]+'\\|)+'[a-z_-]+')>/", TheGeneratedEnvelopes::theGeneratedEnvelope('WalkthroughEnvelope'), $found);
    preg_match_all("/'([a-z_-]+)'/", $found[1] === [] ? '' : $found[1][0], $literals);
    $words = $literals[1];
    sort($words);

    expect($words)->not->toBe([], 'no next union was found in the generated envelope');
    expect(TheWireUnions::valuesOf(WhatToDoNext::cases()))->toBe($words);
});
