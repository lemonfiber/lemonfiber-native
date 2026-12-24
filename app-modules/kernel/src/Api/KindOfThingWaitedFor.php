<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Which thing a service held back waits for, in the stack's word for it.
 *
 * Any other word is something the stack names that this app has no word for.
 */
enum KindOfThingWaitedFor: string implements AWordFromTheStack
{
    /** A setting only the operator holds, or one holding a value outside its choices. */
    case Setting = 'setting';

    /** A secret nobody has entered. */
    case Secret = 'secret';

    /** The service it runs through, held back itself. */
    case Service = 'service';

    /** The service of its plugin it runs beside, held back itself. */
    case Beside = 'beside';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
