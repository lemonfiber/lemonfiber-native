<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal\Presenters;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Operator\Internal\Presenters\HowAKindOfTitleReads;

it('says each kind by the key its pattern names, and one this app has no word for in the shared words', function (): void {
    $reads = new HowAKindOfTitleReads('cleanup.kind.%s');

    expect(array_map($reads->of(...), KindOfTitle::cases()))
        ->toBe(['cleanup.kind.movies', 'cleanup.kind.tv', 'cleanup.kind.music', 'cleanup.kind.books', 'cleanup.kind.comics', 'cleanup.kind.audiobooks', 'cleanup.kind.podcasts', TheWordsForSomethingElse::SAID]);
});
