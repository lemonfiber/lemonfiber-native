<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\ATitleDeleted;
use Modules\Kernel\Api\HowADeletionEnded;
use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\TheFilesHeld;
use Modules\Kernel\Api\TheTitlesDeleted;
use Modules\Kernel\Api\WhatBecameOfTheFiles;
use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\ATitleDeletedAsShown;
use Modules\Operator\Internal\ViewModels\FilesAsShown;

/** Each title whose files putting a run back deletes, as the template draws it. */
final readonly class HowTheTitlesDeletedRead
{
    /** @return list<ATitleDeletedAsShown> */
    public function these(TheTitlesDeleted $titles): array
    {
        $shown = [];

        foreach ($titles as $title) {
            $shown[] = $title->became(
                asked: fn(WhatBecameOfTheFiles $became): ATitleDeletedAsShown => $this->title($title, $this->became($became)),
                notAsked: fn(): ATitleDeletedAsShown => $this->title($title, null),
            );
        }

        return $shown;
    }

    private function title(ATitleDeleted $title, ?FilesAsShown $became): ATitleDeletedAsShown
    {
        return new ATitleDeletedAsShown(
            title: $title->title(),
            unitSaid: $title->unit()->saidToTheMember(),
            curator: $title->curator(),
            held: $this->files($title->files(), 'stacks.run_back.files.held'),
            became: $became,
        );
    }

    /** What became of them: gone only where the stack says so. */
    private function became(WhatBecameOfTheFiles $became): FilesAsShown
    {
        $said = $became->how()->saidOnTheScreen();

        return match ($became->how()) {
            HowADeletionEnded::Gone, HowADeletionEnded::Something => new FilesAsShown($said),
            HowADeletionEnded::Kept => $this->files($became->standing(), $said),
            HowADeletionEnded::Unread => $became->standing()->either(
                counted: static fn(): FilesAsShown => new FilesAsShown($said),
                uncounted: static fn(string $why): FilesAsShown => new FilesAsShown($said, why: $why),
            ),
        };
    }

    /** A number of files under this sentence, or that the number is not known. */
    private function files(TheFilesHeld $files, string $said): FilesAsShown
    {
        return $files->either(
            counted: static fn(int $count, AnAmountOfRoom $size): FilesAsShown => $size->either(
                known: static function (int $bytes) use ($said, $count): FilesAsShown {
                    $big = HowBig::of($bytes);

                    return new FilesAsShown($said, $count, new ASizeAsShown($big->said, $big->filling));
                },
                unread: static fn(): FilesAsShown => new FilesAsShown($said, $count),
            ),
            uncounted: static fn(string $why): FilesAsShown => new FilesAsShown($why === '' ? 'stacks.run_back.files.uncounted' : 'stacks.run_back.files.uncounted_why', why: $why),
        );
    }
}
