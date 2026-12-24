<?php

declare(strict_types=1);

namespace Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack;

/**
 * D10 — the readers that still refuse or drop a word they have no word for,
 * each with the area that sweeps it.
 *
 * The list only shrinks, and empties before the release that adds the rule
 * ships: `TheExemptionsOnlyShrinkTest` holds it to a ceiling, refuses a file
 * that is not there, and refuses a file that no longer reads a word outside
 * `TheWord`.
 */
final readonly class NotYetSwept
{
    /** @var array<string, string> by file, relative to the repository, the area that sweeps it */
    public const array IN = [
        'app-modules/sdk/src/Api/Holdings.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/TheCleanupRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Titles.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatASearchCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatAnAskCameToRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatCanBeAskedForCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatTheyWatchedRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhereTheyLeftOff.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/ASubtitledItemRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/WhatWasAskedFor.php' => 'alerts, problems and titles',
    ];
}
