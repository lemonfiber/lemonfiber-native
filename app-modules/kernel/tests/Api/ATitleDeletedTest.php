<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\ATitleDeleted;
use Modules\Kernel\Api\HowADeletionEnded;
use Modules\Kernel\Api\TheFilesHeld;
use Modules\Kernel\Api\TheTitlesDeleted;
use Modules\Kernel\Api\UndoSaysNothing;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\WhatBecameOfTheFiles;

it('holds a title by its name, what it is, who holds it and what stood for it, and says it was not asked for until it was', function (): void {
    $held = TheFilesHeld::counted(3, AnAmountOfRoom::unread());
    $title = ATitleDeleted::held('Blue Train', UnitOfTitle::Album, 'lidarr', $held);
    $gone = WhatBecameOfTheFiles::ended(HowADeletionEnded::Gone);
    $became = static fn(ATitleDeleted $one): object => $one->became(asked: static fn(WhatBecameOfTheFiles $files): WhatBecameOfTheFiles => $files, notAsked: static fn(): TheFilesHeld => $held);

    expect([$title->title(), $title->unit(), $title->curator(), $title->files()])->toBe(['Blue Train', UnitOfTitle::Album, 'lidarr', $held])
        ->and($became($title))->toBe($held)
        ->and($became($title->becoming($gone)))->toBe($gone)
        ->and([...TheTitlesDeleted::of($title)])->toBe([$title]);
});

it('refuses a title or a curator that says nothing', function (string $title, string $curator): void {
    expect(static fn(): ATitleDeleted => ATitleDeleted::held($title, UnitOfTitle::Album, $curator, TheFilesHeld::uncounted('')))->toThrow(UndoSaysNothing::class);
})->with([[' ', 'lidarr'], ['Blue Train', ' ']]);
