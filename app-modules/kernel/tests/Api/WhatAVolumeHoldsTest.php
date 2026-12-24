<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAVolumeHolds;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhatAVolumeHolds $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.room.holds.%s', $case->value));
})->with(array_filter(WhatAVolumeHolds::cases(), static fn(WhatAVolumeHolds $case): bool => $case !== WhatAVolumeHolds::Something));

it('says a word this app has no word for in the words every set shares', function (): void {
    expect(WhatAVolumeHolds::Something->saidOnTheScreen())->toBe(TheWordsForSomethingElse::SAID);
});
