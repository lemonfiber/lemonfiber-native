<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\TheWordsForSomethingElse;

it('names each kind by its word in a key, and one this app has no word for by the shared word', function (): void {
    expect(array_map(static fn(KindOfTitle $kind): string => $kind->namedInAKey(), KindOfTitle::cases()))
        ->toBe(['movies', 'tv', 'music', 'books', 'comics', 'audiobooks', 'podcasts', TheWordsForSomethingElse::WORD]);
});
