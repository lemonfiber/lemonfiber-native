<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_filter;
use function expect;
use function it;

use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhereADownloadStands;

use function sprintf;

it('names a catalogue key for each case, from its wire word', function (WhereADownloadStands $case): void {
    expect($case->saidOnTheScreen())->toBe(sprintf('stacks.room.standing.%s', $case->value));
})->with(array_filter(WhereADownloadStands::cases(), static fn(WhereADownloadStands $case): bool => $case !== WhereADownloadStands::Something));

it('says a word this app has no word for in the words every set shares', function (): void {
    expect(WhereADownloadStands::Something->saidOnTheScreen())->toBe(TheWordsForSomethingElse::SAID);
});
