<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function expect;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\WhatCanBeAskedFor;
use Modules\Sdk\Api\SearchIsUnreadable;
use Modules\Sdk\Api\WhatCanBeAskedForCameTo;

it('refuses a unit that is not a word, naming where it was', function (): void {
    // `askable-kinds` is stood in for and not judged: the unit is one no stack sends, which is the refusal under test.
    expect(static fn(): WhatCanBeAskedFor => WhatCanBeAskedForCameTo::in(new Envelope(1, 'askable-kinds', ['member' => 'Robin', 'kinds' => [['kind' => 'music', 'units' => [7]]]])))
        ->toThrow(SearchIsUnreadable::class, 'no readable `kinds.0.units`');
});
