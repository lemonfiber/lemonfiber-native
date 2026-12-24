<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\WhereThisCopyStands;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhereThisCopyStands $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.itself.standing.%s', $case->value));
})->with(array_filter(WhereThisCopyStands::cases(), static fn(WhereThisCopyStands $case): bool => $case !== WhereThisCopyStands::Something));

it('says one it has no word for as one', function (): void {
    expect(WhereThisCopyStands::Something->saidOnTheScreen())->toBe('words.something_else');
});
