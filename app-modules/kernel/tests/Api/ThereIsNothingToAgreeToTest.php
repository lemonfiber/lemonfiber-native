<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ThereIsNothingToAgreeTo;
use Modules\Kernel\Api\WhatBecameOfTheChoice;

it('names what became of a choice that takes no yes by its word, and one this app has no word for by the shared word', function (): void {
    expect(ThereIsNothingToAgreeTo::chosen(WhatBecameOfTheChoice::Recorded)->getMessage())->toContain('`recorded`')
        ->and(ThereIsNothingToAgreeTo::chosen(WhatBecameOfTheChoice::Something)->getMessage())->toContain('`something`');
});
