<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatACapDoes;

it('says each way the cap goes as a choice by its own key, and one it has no word for in the shared words', function (): void {
    expect(array_map(static fn(WhatACapDoes $does): string => $does->saidAsAChoice(), WhatACapDoes::cases()))->toBe([
        'stacks.line_change.exceeded.pause',
        'stacks.line_change.exceeded.throttle',
        'stacks.line_change.exceeded.continue',
        TheWordsForSomethingElse::SAID,
    ]);
});
