<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\HowLemonfiberWasInstalled;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (HowLemonfiberWasInstalled $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.itself.installed.%s', $case->value));
})->with(array_filter(HowLemonfiberWasInstalled::cases(), static fn(HowLemonfiberWasInstalled $case): bool => $case !== HowLemonfiberWasInstalled::Something));

it('says one it has no word for as one', function (): void {
    expect(HowLemonfiberWasInstalled::Something->saidOnTheScreen())->toBe('words.something_else');
});
