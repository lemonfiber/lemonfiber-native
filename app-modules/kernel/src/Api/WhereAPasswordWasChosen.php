<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Where somebody chose their password. */
enum WhereAPasswordWasChosen: string implements AWordFromTheStack
{
    /** On the page their personal link opened. */
    case Page = 'page';

    /** In the app. */
    case App = 'app';

    /** At the media server. */
    case MediaServer = 'media-server';

    /** Somewhere this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
