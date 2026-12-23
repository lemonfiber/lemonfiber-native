<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhereTheRoomStands;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhereTheRoomStands $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.room.level.%s', $case->value));
})->with(array_filter(WhereTheRoomStands::cases(), static fn(WhereTheRoomStands $case): bool => $case !== WhereTheRoomStands::Something));

it('says a word this app has no word for in the words every set shares', function (): void {
    expect(WhereTheRoomStands::Something->saidOnTheScreen())->toBe(TheWordsForSomethingElse::SAID);
});
