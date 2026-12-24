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
        'app-modules/sdk/src/Api/Abilities.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/AlertsHeard.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/AreasLeftAlone.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/CredentialsKept.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Fillers.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Handoffs.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Handovers.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Holdings.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Hosts.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Households.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/HowTheLineIs.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/HowWhereAlertsGoRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Invitations.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/KeysListed.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Lines.php' => 'services',
        'app-modules/sdk/src/Api/Links.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Offers.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/PhoneKeyRegistered.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/PhoneKeysListed.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Problems.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Records.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Removals.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Reports.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Standings.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Stoppages.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Summaries.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/TheAnnouncesRead.php' => 'services',
        'app-modules/sdk/src/Api/TheCleanupRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/TheCrossSeedingRead.php' => 'services',
        'app-modules/sdk/src/Api/TheMetricsPipelineRead.php' => 'services',
        'app-modules/sdk/src/Api/ThePlaybackCountedRead.php' => 'services',
        'app-modules/sdk/src/Api/TheScheduleRead.php' => 'services',
        'app-modules/sdk/src/Api/TheSettledRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/TheSubtitlesRead.php' => 'services',
        'app-modules/sdk/src/Api/TheWalkOnOfferRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/Titles.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/Traces.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Uninstalls.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/Walkthroughs.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/WhatASearchCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatAnAskCameToRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatCanBeAskedForCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatFlaggingCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatForgettingCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatIsTold.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatLeaves.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/WhatLettingItGoComesTo.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/WhatPausingCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatTheCopyingSaid.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/WhatTheLineCameTo.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatTheQueueSaw.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/WhatTheStartCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheWatcherSaw.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheWiringCameTo.php' => 'services',
        'app-modules/sdk/src/Api/WhatTheyWatchedRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhatToWatchWith.php' => 'services',
        'app-modules/sdk/src/Api/WhereTheDoorIs.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Api/WhereTheRoomIs.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Api/WhereTheyLeftOff.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Api/WhereThisCopyIs.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/ACredentialRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/ASubtitledItemRead.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/Attributions.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/CertificateReplacementRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/Changelogs.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/Costs.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/Endings.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/HowAScoreIsExplained.php' => 'services',
        'app-modules/sdk/src/Internal/Scopes.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/SettingsRows.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/StoppedRows.php' => 'alerts, problems and titles',
        'app-modules/sdk/src/Internal/SubtitleProvidersRead.php' => 'services',
        'app-modules/sdk/src/Internal/TheDownloadsMoving.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/TheHoldersRead.php' => 'credentials, household and setup',
        'app-modules/sdk/src/Internal/TheMarksRead.php' => 'services',
        'app-modules/sdk/src/Internal/TheOfferOfRoom.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/TheReversal.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/WhatAMoveFallsBackTo.php' => 'changes, room and downloads',
        'app-modules/sdk/src/Internal/WhatAQualityAnswerCarries.php' => 'services',
        'app-modules/sdk/src/Internal/WhatEachFetchCameTo.php' => 'services',
        'app-modules/sdk/src/Internal/WhatEachSyncSays.php' => 'services',
        'app-modules/sdk/src/Internal/WhatTheReplaySaid.php' => 'services',
        'app-modules/sdk/src/Internal/WhatWasAskedFor.php' => 'alerts, problems and titles',
    ];
}
