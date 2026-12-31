<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\TheFilesHeld;
use Modules\Kernel\Api\UndoSaysNothing;

use function sprintf;

use Tests\Support\TheWordCarriedOut;

function whatIsHeldOfATitle(TheFilesHeld $files): string
{
    return $files->either(
        counted: static fn(int $count): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%d files', $count)),
        uncounted: static fn(string $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('not known: %s', $why)),
    )->said;
}

it('tells no file apart from a number nobody could read, and refuses a count below nothing', function (): void {
    expect(whatIsHeldOfATitle(TheFilesHeld::counted(0, AnAmountOfRoom::unread())))->toBe('0 files')
        ->and(whatIsHeldOfATitle(TheFilesHeld::uncounted(' it did not answer ')))->toBe('not known: it did not answer')
        ->and(static fn(): TheFilesHeld => TheFilesHeld::counted(-1, AnAmountOfRoom::unread()))->toThrow(UndoSaysNothing::class, 'files');
});
