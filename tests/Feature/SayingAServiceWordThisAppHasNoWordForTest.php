<?php

declare(strict_types=1);

use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowAFetchWent;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowAMonitorStands;
use Modules\Kernel\Api\HowAProviderStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\HowAScoreStands;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowItsLastRunWent;
use Modules\Kernel\Api\HowSeriousALineIs;
use Modules\Kernel\Api\HowTheCheckAfterAStartEnded;
use Modules\Kernel\Api\HowTheSyncWent;
use Modules\Kernel\Api\HowTheTunnelCameBack;
use Modules\Kernel\Api\HowWellADeviceIsServed;
use Modules\Kernel\Api\KindOfMonitor;
use Modules\Kernel\Api\Stream;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhatBecameOfAskingIt;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhereASyncStands;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Kernel\Api\WhereTheAskingStands;
use Modules\Kernel\Api\WhereTheFinderStands;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Kernel\Api\WhichLimit;
use Modules\Kernel\Api\WhichWayItLooks;

// D10 — a word the stack says about its services that this app has no word
// for is drawn with the shared wording, never as a key built from the word,
// and answers each question about it with the answer that claims least.

it('says a word it has no word for with the shared wording wherever the set names a key', function (string $said): void {
    expect($said)->toBe(TheWordsForSomethingElse::SAID);
})->with([
    'a channel' => [HowAChannelStands::Something->saidOnTheScreen()],
    'a fetch' => [HowAFetchWent::Something->saidOnTheScreen()],
    'a link' => [HowALinkFormed::Something->saidOnTheScreen()],
    'a monitor' => [HowAMonitorStands::Something->saidOnTheScreen()],
    'a provider' => [HowAProviderStands::Something->saidOnTheScreen()],
    'a replay' => [HowAReplayWent::Something->saidOnTheScreen()],
    'a score' => [HowAScoreStands::Something->saidOnTheScreen()],
    'a search' => [HowASearchWasTaken::Something->saidOnTheScreen()],
    'a last run' => [HowItsLastRunWent::Something->saidOnTheScreen()],
    'a line\'s level' => [HowSeriousALineIs::Something->saidOnTheScreen()],
    'the check after a start' => [HowTheCheckAfterAStartEnded::Something->saidOnTheScreen()],
    'a sync written' => [HowTheSyncWent::Something->saidOnTheScreen()],
    'the tunnel' => [HowTheTunnelCameBack::Something->saidOnTheScreen()],
    'a device served' => [HowWellADeviceIsServed::Something->saidOnTheScreen()],
    'a monitor\'s kind' => [KindOfMonitor::Something->saidOnTheScreen()],
    'a stream' => [Stream::Something->saidOnTheScreen()],
    'a match' => [WhatAMatchCameTo::Something->saidOnTheScreen()],
    'a choice' => [WhatBecameOfTheChoice::Something->saidOnTheScreen()],
    'a sync' => [WhereASyncStands::Something->saidOnTheScreen()],
    'cross-seeding' => [WhereCrossSeedingStands::Something->saidOnTheScreen()],
    'playback counting' => [WherePlaybackCountingStands::Something->saidOnTheScreen()],
    'the announces' => [WhereTheAnnouncesStand::Something->saidOnTheScreen()],
    'a subtitle finder' => [WhereTheFinderStands::Something->saidOnTheScreen()],
    'the metrics' => [WhereTheMetricsStand::Something->saidOnTheScreen()],
    'the metrics\' remedy' => [WhereTheMetricsStand::Something->remedyOnTheScreen()],
    'a target' => [WhetherATargetAnswers::Something->saidOnTheScreen()],
    'what the server keeps' => [WhetherTheServerKeepsPlays::Something->saidOnTheScreen()],
    'a limit' => [WhichLimit::Something->saidOnTheScreen()],
    'a monitor\'s path' => [WhichWayItLooks::Something->saidOnTheScreen()],
    'asking a service' => [WhatBecameOfAskingIt::asked(WhereTheAskingStands::Something)->saidOnTheScreen()],
]);

it('answers each question about a word it has no word for with the answer that claims least', function (): void {
    expect(HowAScoreStands::Something->wasScored())->toBeFalse()
        ->and(HowAScoreStands::Something->wasMatched())->toBeFalse()
        ->and(HowSeriousALineIs::Something->isAnError())->toBeFalse()
        ->and(HowSeriousALineIs::Something->isAWarning())->toBeFalse()
        ->and(Stream::Something->worthNoticing())->toBeFalse()
        ->and(HowAMonitorStands::Something->disagreesWith(HowAServiceRuns::Running))->toBeFalse();
});
