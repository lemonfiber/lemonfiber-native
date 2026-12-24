<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The kinds of scope a key is minted with: every read, reads and actions, or one member's own.
 *
 * It decides what minting or revoking the key grants or ends, so a key of a
 * scope this app has no word for is shown and neither minted nor revoked here.
 */
#[DecidesAnAct]
enum HowAKeyIsScoped: string implements AWordFromTheStack
{
    case Reading = 'read';

    case Acting = 'act';

    case AMembersOwn = 'member';

    /** A scope the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
