<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\HowADeletionEnded;
use Modules\Kernel\Api\TheWordsForSomethingElse;

it('says gone for the word gone alone', function (): void {
    expect(array_map(static fn(HowADeletionEnded $how): string => $how->saidOnTheScreen(), HowADeletionEnded::cases()))
        ->toBe(['stacks.run_back.files.gone', 'stacks.run_back.files.kept', 'stacks.run_back.files.unread', TheWordsForSomethingElse::SAID]);
});
