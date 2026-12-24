<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatALineIsAbout;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhatALineIsAbout $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.room.about.%s', $case->value));
})->with(array_filter(WhatALineIsAbout::cases(), static fn(WhatALineIsAbout $case): bool => $case !== WhatALineIsAbout::Something));

it('says a word this app has no word for in the words every set shares', function (): void {
    expect(WhatALineIsAbout::Something->saidOnTheScreen())->toBe(TheWordsForSomethingElse::SAID);
});
