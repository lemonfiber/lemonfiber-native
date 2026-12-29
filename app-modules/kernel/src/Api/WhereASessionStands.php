<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** A place somebody in the household is signed in, and a reset signs them out of. */
enum WhereASessionStands: string implements AWordFromTheStack
{
    /** The media server. */
    case MediaServer = 'media-server';

    /** lemonfiber itself. */
    case Lemonfiber = 'lemonfiber';

    /** The service the household asks for titles at. */
    case RequestService = 'request-service';

    /** A place this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
