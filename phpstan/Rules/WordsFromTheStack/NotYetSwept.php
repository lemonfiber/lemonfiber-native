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
        'app-modules/sdk/src/Api/AlertsHeard.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Fillers.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Holdings.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/HowTheLineIs.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/HowWhereAlertsGoRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Lines.php' => 'services',
        'app-modules/sdk/src/Api/Problems.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Reports.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Summaries.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/TheAnnouncesRead.php' => 'services',
        'app-modules/sdk/src/Api/TheCleanupRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/TheCrossSeedingRead.php' => 'services',
        'app-modules/sdk/src/Api/TheMetricsPipelineRead.php' => 'services',
        'app-modules/sdk/src/Api/ThePlaybackCountedRead.php' => 'services',
        'app-modules/sdk/src/Api/TheScheduleRead.php' => 'services',
        'app-modules/sdk/src/Api/TheSubtitlesRead.php' => 'services',
        'app-modules/sdk/src/Api/Titles.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatASearchCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatAnAskCameToRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatCanBeAskedForCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatFlaggingCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatForgettingCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatIsTold.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatPausingCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatTheLineCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatTheStartCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheWatcherSaw.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheWiringCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheyWatchedRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatToWatchWith.php' => 'services',
        'app-modules/sdk/src/Api/WhereTheyLeftOff.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/ACredentialRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/ASubtitledItemRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/HowAScoreIsExplained.php' => 'services',
        'app-modules/sdk/src/Internal/StoppedRows.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/SubtitleProvidersRead.php' => 'services',
        'app-modules/sdk/src/Internal/TheMarksRead.php' => 'services',
        'app-modules/sdk/src/Internal/WhatAQualityAnswerCarries.php' => 'services',
        'app-modules/sdk/src/Internal/WhatEachFetchCameTo.php' => 'services',
        'app-modules/sdk/src/Internal/WhatEachSyncSays.php' => 'services',
        'app-modules/sdk/src/Internal/WhatTheReplaySaid.php' => 'services',
        'app-modules/sdk/src/Internal/WhatWasAskedFor.php' => 'alerts, problems and titles',
    ];
}
