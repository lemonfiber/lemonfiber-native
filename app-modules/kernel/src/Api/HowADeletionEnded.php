<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What the stack says became of the files a curator was asked to delete. */
enum HowADeletionEnded: string implements AWordFromTheStack
{
    /** None stands where they were. */
    case Gone = 'gone';

    /** Some still stand there. */
    case Kept = 'kept';

    /** Whether they are gone could not be read. */
    case Unread = 'unread';

    /** In a word this app has no word for, which is never read as gone. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for the sentence saying it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Gone => 'stacks.run_back.files.gone',
            self::Kept => 'stacks.run_back.files.kept',
            self::Unread => 'stacks.run_back.files.unread',
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
