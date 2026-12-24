<?php

declare(strict_types=1);

use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowAFetchWent;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowAMarkedServiceStands;
use Modules\Kernel\Api\HowAMonitorStands;
use Modules\Kernel\Api\HowAProviderStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\HowAScoreStands;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\HowDriftWasJudged;
use Modules\Kernel\Api\HowItsLastRunWent;
use Modules\Kernel\Api\HowSeriousAConnectionIs;
use Modules\Kernel\Api\HowSeriousALineIs;
use Modules\Kernel\Api\HowTheCheckAfterAStartEnded;
use Modules\Kernel\Api\HowTheSyncWent;
use Modules\Kernel\Api\HowTheTunnelCameBack;
use Modules\Kernel\Api\HowWellADeviceIsServed;
use Modules\Kernel\Api\KindOfMonitor;
use Modules\Kernel\Api\KindOfThingWaitedFor;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\Stream;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhatCameOfTheFlag;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Kernel\Api\WhereASyncStands;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Kernel\Api\WhereTheAskingStands;
use Modules\Kernel\Api\WhereTheFinderStands;
use Modules\Kernel\Api\WhereTheForgettingStands;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Kernel\Api\WhichLimit;
use Modules\Kernel\Api\WhichWayItLooks;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\HowACredentialWasTaken;
use Modules\Sdk\Internal\HowAnIndexerAnswered;
use Modules\Sdk\Internal\HowAReloadWent;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\WhatAReplayHolds;
use Modules\Sdk\Internal\WhyAMatchIsHeld;

// The AWordFromTheStack contract, run against every set an answer's word is
// read into.
//
// What each promises is that a word it was built without reads as its case
// `Something`, that `Something` is valued as every other set's, and that no
// word the stack sends is read as `Something` by accident.

/**
 * Every set an answer's word is read into, each with its cases, its `Something`, and how it reads a word.
 *
 * @return array<string, array{list<AWordFromTheStack>, AWordFromTheStack, Closure(string): ?AWordFromTheStack}>
 */
function everySetOfWordsFromTheStack(): array
{
    return [
        'KindOfThingWaitedFor' => [KindOfThingWaitedFor::cases(), KindOfThingWaitedFor::Something, static fn(string $said): ?AWordFromTheStack => KindOfThingWaitedFor::tryFrom($said)],
        'APrivilegedShape' => [APrivilegedShape::cases(), APrivilegedShape::Something, static fn(string $said): ?AWordFromTheStack => APrivilegedShape::tryFrom($said)],
        'HowAChannelStands' => [HowAChannelStands::cases(), HowAChannelStands::Something, static fn(string $said): ?AWordFromTheStack => HowAChannelStands::tryFrom($said)],
        'HowAFetchWent' => [HowAFetchWent::cases(), HowAFetchWent::Something, static fn(string $said): ?AWordFromTheStack => HowAFetchWent::tryFrom($said)],
        'HowALinkFormed' => [HowALinkFormed::cases(), HowALinkFormed::Something, static fn(string $said): ?AWordFromTheStack => HowALinkFormed::tryFrom($said)],
        'HowAMarkedServiceStands' => [HowAMarkedServiceStands::cases(), HowAMarkedServiceStands::Something, static fn(string $said): ?AWordFromTheStack => HowAMarkedServiceStands::tryFrom($said)],
        'HowAMonitorStands' => [HowAMonitorStands::cases(), HowAMonitorStands::Something, static fn(string $said): ?AWordFromTheStack => HowAMonitorStands::tryFrom($said)],
        'HowAProviderStands' => [HowAProviderStands::cases(), HowAProviderStands::Something, static fn(string $said): ?AWordFromTheStack => HowAProviderStands::tryFrom($said)],
        'HowAReloadWent' => [HowAReloadWent::cases(), HowAReloadWent::Something, static fn(string $said): ?AWordFromTheStack => HowAReloadWent::tryFrom($said)],
        'HowAReplayWent' => [HowAReplayWent::cases(), HowAReplayWent::Something, static fn(string $said): ?AWordFromTheStack => HowAReplayWent::tryFrom($said)],
        'HowAScoreStands' => [HowAScoreStands::cases(), HowAScoreStands::Something, static fn(string $said): ?AWordFromTheStack => HowAScoreStands::tryFrom($said)],
        'HowASearchWasTaken' => [HowASearchWasTaken::cases(), HowASearchWasTaken::Something, static fn(string $said): ?AWordFromTheStack => HowASearchWasTaken::tryFrom($said)],
        'HowAnIndexerAnswered' => [HowAnIndexerAnswered::cases(), HowAnIndexerAnswered::Something, static fn(string $said): ?AWordFromTheStack => HowAnIndexerAnswered::tryFrom($said)],
        'HowDriftWasJudged' => [HowDriftWasJudged::cases(), HowDriftWasJudged::Something, static fn(string $said): ?AWordFromTheStack => HowDriftWasJudged::tryFrom($said)],
        'HowItsLastRunWent' => [HowItsLastRunWent::cases(), HowItsLastRunWent::Something, static fn(string $said): ?AWordFromTheStack => HowItsLastRunWent::tryFrom($said)],
        'HowSeriousAConnectionIs' => [HowSeriousAConnectionIs::cases(), HowSeriousAConnectionIs::Something, static fn(string $said): ?AWordFromTheStack => HowSeriousAConnectionIs::tryFrom($said)],
        'HowSeriousALineIs' => [HowSeriousALineIs::cases(), HowSeriousALineIs::Something, static fn(string $said): ?AWordFromTheStack => HowSeriousALineIs::tryFrom($said)],
        'HowTheCheckAfterAStartEnded' => [HowTheCheckAfterAStartEnded::cases(), HowTheCheckAfterAStartEnded::Something, static fn(string $said): ?AWordFromTheStack => HowTheCheckAfterAStartEnded::tryFrom($said)],
        'HowTheSyncWent' => [HowTheSyncWent::cases(), HowTheSyncWent::Something, static fn(string $said): ?AWordFromTheStack => HowTheSyncWent::tryFrom($said)],
        'HowTheTunnelCameBack' => [HowTheTunnelCameBack::cases(), HowTheTunnelCameBack::Something, static fn(string $said): ?AWordFromTheStack => HowTheTunnelCameBack::tryFrom($said)],
        'HowWellADeviceIsServed' => [HowWellADeviceIsServed::cases(), HowWellADeviceIsServed::Something, static fn(string $said): ?AWordFromTheStack => HowWellADeviceIsServed::tryFrom($said)],
        'KindOfMonitor' => [KindOfMonitor::cases(), KindOfMonitor::Something, static fn(string $said): ?AWordFromTheStack => KindOfMonitor::tryFrom($said)],
        'Stream' => [Stream::cases(), Stream::Something, static fn(string $said): ?AWordFromTheStack => Stream::tryFrom($said)],
        'WhatAMatchCameTo' => [WhatAMatchCameTo::cases(), WhatAMatchCameTo::Something, static fn(string $said): ?AWordFromTheStack => WhatAMatchCameTo::tryFrom($said)],
        'WhatAReplayHolds' => [WhatAReplayHolds::cases(), WhatAReplayHolds::Something, static fn(string $said): ?AWordFromTheStack => WhatAReplayHolds::tryFrom($said)],
        'WhatBecameOfTheChoice' => [WhatBecameOfTheChoice::cases(), WhatBecameOfTheChoice::Something, static fn(string $said): ?AWordFromTheStack => WhatBecameOfTheChoice::tryFrom($said)],
        'WhatCameOfTheFlag' => [WhatCameOfTheFlag::cases(), WhatCameOfTheFlag::Something, static fn(string $said): ?AWordFromTheStack => WhatCameOfTheFlag::tryFrom($said)],
        'WhereAConnectionStands' => [WhereAConnectionStands::cases(), WhereAConnectionStands::Something, static fn(string $said): ?AWordFromTheStack => WhereAConnectionStands::tryFrom($said)],
        'WhereASyncStands' => [WhereASyncStands::cases(), WhereASyncStands::Something, static fn(string $said): ?AWordFromTheStack => WhereASyncStands::tryFrom($said)],
        'WhereCrossSeedingStands' => [WhereCrossSeedingStands::cases(), WhereCrossSeedingStands::Something, static fn(string $said): ?AWordFromTheStack => WhereCrossSeedingStands::tryFrom($said)],
        'WherePlaybackCountingStands' => [WherePlaybackCountingStands::cases(), WherePlaybackCountingStands::Something, static fn(string $said): ?AWordFromTheStack => WherePlaybackCountingStands::tryFrom($said)],
        'WhereTheAnnouncesStand' => [WhereTheAnnouncesStand::cases(), WhereTheAnnouncesStand::Something, static fn(string $said): ?AWordFromTheStack => WhereTheAnnouncesStand::tryFrom($said)],
        'WhereTheAskingStands' => [WhereTheAskingStands::cases(), WhereTheAskingStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheAskingStands::tryFrom($said)],
        'WhereTheFinderStands' => [WhereTheFinderStands::cases(), WhereTheFinderStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheFinderStands::tryFrom($said)],
        'WhereTheForgettingStands' => [WhereTheForgettingStands::cases(), WhereTheForgettingStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheForgettingStands::tryFrom($said)],
        'WhereTheMetricsStand' => [WhereTheMetricsStand::cases(), WhereTheMetricsStand::Something, static fn(string $said): ?AWordFromTheStack => WhereTheMetricsStand::tryFrom($said)],
        'WhetherATargetAnswers' => [WhetherATargetAnswers::cases(), WhetherATargetAnswers::Something, static fn(string $said): ?AWordFromTheStack => WhetherATargetAnswers::tryFrom($said)],
        'WhetherTheServerKeepsPlays' => [WhetherTheServerKeepsPlays::cases(), WhetherTheServerKeepsPlays::Something, static fn(string $said): ?AWordFromTheStack => WhetherTheServerKeepsPlays::tryFrom($said)],
        'WhichLimit' => [WhichLimit::cases(), WhichLimit::Something, static fn(string $said): ?AWordFromTheStack => WhichLimit::tryFrom($said)],
        'WhichWayItLooks' => [WhichWayItLooks::cases(), WhichWayItLooks::Something, static fn(string $said): ?AWordFromTheStack => WhichWayItLooks::tryFrom($said)],
        'WhyAMatchIsHeld' => [WhyAMatchIsHeld::cases(), WhyAMatchIsHeld::Something, static fn(string $said): ?AWordFromTheStack => WhyAMatchIsHeld::tryFrom($said)],
        'HowACredentialWasTaken' => [HowACredentialWasTaken::cases(), HowACredentialWasTaken::Something, static fn(string $said): ?AWordFromTheStack => HowACredentialWasTaken::tryFrom($said)],
        'WhyTheWorkEnded' => [WhyTheWorkEnded::cases(), WhyTheWorkEnded::Something, static fn(string $said): ?AWordFromTheStack => WhyTheWorkEnded::tryFrom($said)],
        'Cost' => [Cost::cases(), Cost::Something, static fn(string $said): ?AWordFromTheStack => Cost::tryFrom($said)],
        'Stance' => [Stance::cases(), Stance::Something, static fn(string $said): ?AWordFromTheStack => Stance::tryFrom($said)],
    ];
}

it('reads a word the set was built without as its Something', function (array $cases, AWordFromTheStack $something, Closure $reads): void {
    /** @var Closure(string): ?AWordFromTheStack $reads */
    expect(TheWord::in($reads('a-word-from-a-newer-stack'), $something))->toBe($something);
})->with(everySetOfWordsFromTheStack());

it('reads each word it names as its own case, and only Something as Something', function (array $cases, AWordFromTheStack $something, Closure $reads): void {
    /** @var list<AWordFromTheStack> $cases */
    /** @var Closure(string): ?AWordFromTheStack $reads */
    $named = [];
    $read = [];

    foreach ($cases as $case) {
        if ($case !== $something) {
            $named[] = $case;
            $read[] = TheWord::in($reads((string) $case->value), $something);
        }
    }

    expect($named)->not->toBe([])
        ->and($read)->toBe($named)
        ->and(array_map(static fn(AWordFromTheStack $case): int|string => $case->value, $named))->not->toContain(TheWordsForSomethingElse::WORD)
        ->and($something->value)->toBe(TheWordsForSomethingElse::WORD);
})->with(everySetOfWordsFromTheStack());
