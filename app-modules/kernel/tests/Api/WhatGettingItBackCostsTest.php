<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatGettingItBackCosts;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhatGettingItBackCosts $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.room.reclaim.%s', $case->value));
})->with(array_filter(WhatGettingItBackCosts::cases(), static fn(WhatGettingItBackCosts $case): bool => $case !== WhatGettingItBackCosts::Something));

it('says a word this app has no word for in the words every set shares', function (): void {
    expect(WhatGettingItBackCosts::Something->saidOnTheScreen())->toBe(TheWordsForSomethingElse::SAID);
});

it('costs nothing only where the line is one the stack offers back for nothing', function (WhatGettingItBackCosts $case, bool $free): void {
    expect($case->costsNothing())->toBe($free);
})->with([
    'nothing ever took it' => [WhatGettingItBackCosts::TheEasyWin, true],
    'the unpacked copy is in use' => [WhatGettingItBackCosts::AlreadyHaveIt, true],
    'by losing content' => [WhatGettingItBackCosts::ByLosingContent, false],
    'being written' => [WhatGettingItBackCosts::InProgress, false],
    'at the cost of ratio' => [WhatGettingItBackCosts::AtTheCostOfRatio, false],
    'rarely worth it' => [WhatGettingItBackCosts::Marginally, false],
    'left alone' => [WhatGettingItBackCosts::YouSaidNot, false],
]);
