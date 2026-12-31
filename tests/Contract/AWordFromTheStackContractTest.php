<?php

declare(strict_types=1);

use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\AHealingAct;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\Availability;
use Modules\Kernel\Api\Awaiting;
use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\Category;
use Modules\Kernel\Api\Conclusion;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowADeletionEnded;
use Modules\Kernel\Api\HowAFetchWent;
use Modules\Kernel\Api\HowAKeyIsScoped;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowALockStands;
use Modules\Kernel\Api\HowAMarkedServiceStands;
use Modules\Kernel\Api\HowAMonitorStands;
use Modules\Kernel\Api\HowAnImageIsVouchedFor;
use Modules\Kernel\Api\HowAProviderStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\HowAScoreStands;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\HowAServiceFell;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\HowAVolumeWasRead;
use Modules\Kernel\Api\HowDeliveryStands;
use Modules\Kernel\Api\HowDriftWasJudged;
use Modules\Kernel\Api\HowFarAHolderWasReached;
use Modules\Kernel\Api\HowFarItGoesBack;
use Modules\Kernel\Api\HowFarSetupGot;
use Modules\Kernel\Api\HowFarTheRemovalReached;
use Modules\Kernel\Api\HowItEnded;
use Modules\Kernel\Api\HowItIsHosted;
use Modules\Kernel\Api\HowItSettled;
use Modules\Kernel\Api\HowItsLastRunWent;
use Modules\Kernel\Api\HowItStands;
use Modules\Kernel\Api\HowItStopped;
use Modules\Kernel\Api\HowItWakes;
use Modules\Kernel\Api\HowItWasReached;
use Modules\Kernel\Api\HowLemonfiberWasInstalled;
use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\HowSeriousAConnectionIs;
use Modules\Kernel\Api\HowSeriousALineIs;
use Modules\Kernel\Api\HowSomebodyGetsIn;
use Modules\Kernel\Api\HowSureTheTraceIs;
use Modules\Kernel\Api\HowTheCheckAfterAStartEnded;
use Modules\Kernel\Api\HowTheDoorWasChosen;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\HowTheImportLinked;
use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\HowTheLineWasMeasured;
use Modules\Kernel\Api\HowTheNotesStand;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\HowTheSyncWent;
use Modules\Kernel\Api\HowTheTunnelCameBack;
use Modules\Kernel\Api\HowToUndoIt;
use Modules\Kernel\Api\HowWellADeviceIsServed;
use Modules\Kernel\Api\KindOfAlertBackEnd;
use Modules\Kernel\Api\KindOfMonitor;
use Modules\Kernel\Api\KindOfNotification;
use Modules\Kernel\Api\KindOfRequest;
use Modules\Kernel\Api\KindOfThingWaitedFor;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Overall;
use Modules\Kernel\Api\Severity;
use Modules\Kernel\Api\Stage;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\Standing;
use Modules\Kernel\Api\Stream;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\Waiting;
use Modules\Kernel\Api\WalkthroughStep;
use Modules\Kernel\Api\WhatACapDoes;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatADownloadClientSaid;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Kernel\Api\WhatALimitCameTo;
use Modules\Kernel\Api\WhatALineIsAbout;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhatAnAskBecame;
use Modules\Kernel\Api\WhatAnAutomationRuns;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatAStepCameTo;
use Modules\Kernel\Api\WhatAVolumeHolds;
use Modules\Kernel\Api\WhatBecameOfAnAct;
use Modules\Kernel\Api\WhatBecameOfIt;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatCameOfTheFlag;
use Modules\Kernel\Api\WhatGettingItBackCosts;
use Modules\Kernel\Api\WhatGoingBackDoes;
use Modules\Kernel\Api\WhatHappenedToIt;
use Modules\Kernel\Api\WhatIsCopied;
use Modules\Kernel\Api\WhatIsLeftAlone;
use Modules\Kernel\Api\WhatItFaces;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatKeepsItRunning;
use Modules\Kernel\Api\WhatLemonfiberAsksFor;
use Modules\Kernel\Api\WhatPausingWasAsked;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhatSortItIs;
use Modules\Kernel\Api\WhatTheHandoffNeedsNext;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatToDoNext;
use Modules\Kernel\Api\WhenARecipeRuns;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhereADefaultComesFrom;
use Modules\Kernel\Api\WhereADownloadStands;
use Modules\Kernel\Api\WhereAFoundTitleStands;
use Modules\Kernel\Api\WhereAKeyStands;
use Modules\Kernel\Api\WhereAMemberStands;
use Modules\Kernel\Api\WhereAPasswordWasChosen;
use Modules\Kernel\Api\WhereAPhoneKeyLives;
use Modules\Kernel\Api\WhereAReplacementSettled;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhereASyncStands;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Kernel\Api\WhereItsSourceStands;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Kernel\Api\WhereTheAskingStands;
use Modules\Kernel\Api\WhereTheFinderStands;
use Modules\Kernel\Api\WhereTheForgettingStands;
use Modules\Kernel\Api\WhereTheFrontDoorStands;
use Modules\Kernel\Api\WhereTheHandoffStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheLineStands;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhereTheMonthStands;
use Modules\Kernel\Api\WhereTheRoomStands;
use Modules\Kernel\Api\WhereTheServiceUserComesFrom;
use Modules\Kernel\Api\WhereTheUninstallStands;
use Modules\Kernel\Api\WhereTheWalkthroughIs;
use Modules\Kernel\Api\WhereThisCopyStands;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhetherHealingActs;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhichLimit;
use Modules\Kernel\Api\WhichRemoval;
use Modules\Kernel\Api\WhichScope;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhichWayItLooks;
use Modules\Kernel\Api\WhichWayItWent;
use Modules\Kernel\Api\WhoMadeACredential;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Kernel\Api\WhoSetIt;
use Modules\Kernel\Api\WhoSettledIt;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Kernel\Api\WhyAClientDidNotSay;
use Modules\Kernel\Api\WhyItIsWedged;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\HowAClientAnswered;
use Modules\Sdk\Internal\HowACopyIsGoing;
use Modules\Sdk\Internal\HowACredentialWasTaken;
use Modules\Sdk\Internal\HowADisturbanceIsBound;
use Modules\Sdk\Internal\HowALiftStood;
use Modules\Sdk\Internal\HowAnIndexerAnswered;
use Modules\Sdk\Internal\HowAPanelCameBack;
use Modules\Sdk\Internal\HowAReloadWent;
use Modules\Sdk\Internal\HowFarAPlayCame;
use Modules\Sdk\Internal\HowThePluginCatalogueStands;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\WhatAReplayHolds;
use Modules\Sdk\Internal\WhichOwner;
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
        'KindOfTitle' => [KindOfTitle::cases(), KindOfTitle::Something, static fn(string $said): ?AWordFromTheStack => KindOfTitle::tryFrom($said)],
        'UnitOfTitle' => [UnitOfTitle::cases(), UnitOfTitle::Something, static fn(string $said): ?AWordFromTheStack => UnitOfTitle::tryFrom($said)],
        'Waiting' => [Waiting::cases(), Waiting::Something, static fn(string $said): ?AWordFromTheStack => Waiting::tryFrom($said)],
        'Medium' => [Medium::cases(), Medium::Something, static fn(string $said): ?AWordFromTheStack => Medium::tryFrom($said)],
        'WhereAFoundTitleStands' => [WhereAFoundTitleStands::cases(), WhereAFoundTitleStands::Something, static fn(string $said): ?AWordFromTheStack => WhereAFoundTitleStands::tryFrom($said)],
        'WhatAnAskBecame' => [WhatAnAskBecame::cases(), WhatAnAskBecame::Something, static fn(string $said): ?AWordFromTheStack => WhatAnAskBecame::tryFrom($said)],
        'KindOfRequest' => [KindOfRequest::cases(), KindOfRequest::Something, static fn(string $said): ?AWordFromTheStack => KindOfRequest::tryFrom($said)],
        'HowTheirHistoryIsKept' => [HowTheirHistoryIsKept::cases(), HowTheirHistoryIsKept::Something, static fn(string $said): ?AWordFromTheStack => HowTheirHistoryIsKept::tryFrom($said)],
        'WhereCleanupStands' => [WhereCleanupStands::cases(), WhereCleanupStands::Something, static fn(string $said): ?AWordFromTheStack => WhereCleanupStands::tryFrom($said)],
        'WhyACandidateWasChosen' => [WhyACandidateWasChosen::cases(), WhyACandidateWasChosen::Something, static fn(string $said): ?AWordFromTheStack => WhyACandidateWasChosen::tryFrom($said)],
        'WhatRemovingAFileCameTo' => [WhatRemovingAFileCameTo::cases(), WhatRemovingAFileCameTo::Something, static fn(string $said): ?AWordFromTheStack => WhatRemovingAFileCameTo::tryFrom($said)],
        'HowFarAPlayCame' => [HowFarAPlayCame::cases(), HowFarAPlayCame::Something, static fn(string $said): ?AWordFromTheStack => HowFarAPlayCame::tryFrom($said)],
        'AMembersAct' => [AMembersAct::cases(), AMembersAct::Something, static fn(string $said): ?AWordFromTheStack => AMembersAct::tryFrom($said)],
        'Availability' => [Availability::cases(), Availability::Something, static fn(string $said): ?AWordFromTheStack => Availability::tryFrom($said)],
        'HowAKeyIsScoped' => [HowAKeyIsScoped::cases(), HowAKeyIsScoped::Something, static fn(string $said): ?AWordFromTheStack => HowAKeyIsScoped::tryFrom($said)],
        'HowFarAHolderWasReached' => [HowFarAHolderWasReached::cases(), HowFarAHolderWasReached::Something, static fn(string $said): ?AWordFromTheStack => HowFarAHolderWasReached::tryFrom($said)],
        'HowFarSetupGot' => [HowFarSetupGot::cases(), HowFarSetupGot::Something, static fn(string $said): ?AWordFromTheStack => HowFarSetupGot::tryFrom($said)],
        'HowItWakes' => [HowItWakes::cases(), HowItWakes::Something, static fn(string $said): ?AWordFromTheStack => HowItWakes::tryFrom($said)],
        'HowItIsHosted' => [HowItIsHosted::cases(), HowItIsHosted::Something, static fn(string $said): ?AWordFromTheStack => HowItIsHosted::tryFrom($said)],
        'HowItSettled' => [HowItSettled::cases(), HowItSettled::Something, static fn(string $said): ?AWordFromTheStack => HowItSettled::tryFrom($said)],
        'HowItWasReached' => [HowItWasReached::cases(), HowItWasReached::Something, static fn(string $said): ?AWordFromTheStack => HowItWasReached::tryFrom($said)],
        'HowLemonfiberWasInstalled' => [HowLemonfiberWasInstalled::cases(), HowLemonfiberWasInstalled::Something, static fn(string $said): ?AWordFromTheStack => HowLemonfiberWasInstalled::tryFrom($said)],
        'HowTheDoorWasChosen' => [HowTheDoorWasChosen::cases(), HowTheDoorWasChosen::Something, static fn(string $said): ?AWordFromTheStack => HowTheDoorWasChosen::tryFrom($said)],
        'HowALockStands' => [HowALockStands::cases(), HowALockStands::Something, static fn(string $said): ?AWordFromTheStack => HowALockStands::tryFrom($said)],
        'HowASignOutWent' => [HowASignOutWent::cases(), HowASignOutWent::Something, static fn(string $said): ?AWordFromTheStack => HowASignOutWent::tryFrom($said)],
        'HowSomebodyGetsIn' => [HowSomebodyGetsIn::cases(), HowSomebodyGetsIn::Something, static fn(string $said): ?AWordFromTheStack => HowSomebodyGetsIn::tryFrom($said)],
        'WhereAPasswordWasChosen' => [WhereAPasswordWasChosen::cases(), WhereAPasswordWasChosen::Something, static fn(string $said): ?AWordFromTheStack => WhereAPasswordWasChosen::tryFrom($said)],
        'WhereASessionStands' => [WhereASessionStands::cases(), WhereASessionStands::Something, static fn(string $said): ?AWordFromTheStack => WhereASessionStands::tryFrom($said)],
        'WhyAClientDidNotSay' => [WhyAClientDidNotSay::cases(), WhyAClientDidNotSay::Something, static fn(string $said): ?AWordFromTheStack => WhyAClientDidNotSay::tryFrom($said)],
        'HowTheHouseholdAsks' => [HowTheHouseholdAsks::cases(), HowTheHouseholdAsks::Something, static fn(string $said): ?AWordFromTheStack => HowTheHouseholdAsks::tryFrom($said)],
        'HowTheImportLinked' => [HowTheImportLinked::cases(), HowTheImportLinked::Something, static fn(string $said): ?AWordFromTheStack => HowTheImportLinked::tryFrom($said)],
        'WalkthroughStep' => [WalkthroughStep::cases(), WalkthroughStep::Something, static fn(string $said): ?AWordFromTheStack => WalkthroughStep::tryFrom($said)],
        'WhatAKeyIsFor' => [WhatAKeyIsFor::cases(), WhatAKeyIsFor::Something, static fn(string $said): ?AWordFromTheStack => WhatAKeyIsFor::tryFrom($said)],
        'WhatBecomesOfUnrated' => [WhatBecomesOfUnrated::cases(), WhatBecomesOfUnrated::Something, static fn(string $said): ?AWordFromTheStack => WhatBecomesOfUnrated::tryFrom($said)],
        'WhatItFaces' => [WhatItFaces::cases(), WhatItFaces::Something, static fn(string $said): ?AWordFromTheStack => WhatItFaces::tryFrom($said)],
        'WhatKeepsItRunning' => [WhatKeepsItRunning::cases(), WhatKeepsItRunning::Something, static fn(string $said): ?AWordFromTheStack => WhatKeepsItRunning::tryFrom($said)],
        'WhatTheHandoffNeedsNext' => [WhatTheHandoffNeedsNext::cases(), WhatTheHandoffNeedsNext::Something, static fn(string $said): ?AWordFromTheStack => WhatTheHandoffNeedsNext::tryFrom($said)],
        'WhatToDoNext' => [WhatToDoNext::cases(), WhatToDoNext::Something, static fn(string $said): ?AWordFromTheStack => WhatToDoNext::tryFrom($said)],
        'WhereACredentialStands' => [WhereACredentialStands::cases(), WhereACredentialStands::Something, static fn(string $said): ?AWordFromTheStack => WhereACredentialStands::tryFrom($said)],
        'WhereAKeyStands' => [WhereAKeyStands::cases(), WhereAKeyStands::Something, static fn(string $said): ?AWordFromTheStack => WhereAKeyStands::tryFrom($said)],
        'WhereAMemberStands' => [WhereAMemberStands::cases(), WhereAMemberStands::Something, static fn(string $said): ?AWordFromTheStack => WhereAMemberStands::tryFrom($said)],
        'WhereAPhoneKeyLives' => [WhereAPhoneKeyLives::cases(), WhereAPhoneKeyLives::Something, static fn(string $said): ?AWordFromTheStack => WhereAPhoneKeyLives::tryFrom($said)],
        'WhereAReplacementSettled' => [WhereAReplacementSettled::cases(), WhereAReplacementSettled::Something, static fn(string $said): ?AWordFromTheStack => WhereAReplacementSettled::tryFrom($said)],
        'WhereTheFrontDoorStands' => [WhereTheFrontDoorStands::cases(), WhereTheFrontDoorStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheFrontDoorStands::tryFrom($said)],
        'WhereTheHandoffStands' => [WhereTheHandoffStands::cases(), WhereTheHandoffStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheHandoffStands::tryFrom($said)],
        'WhereTheInvitationStands' => [WhereTheInvitationStands::cases(), WhereTheInvitationStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheInvitationStands::tryFrom($said)],
        'WhereTheServiceUserComesFrom' => [WhereTheServiceUserComesFrom::cases(), WhereTheServiceUserComesFrom::Something, static fn(string $said): ?AWordFromTheStack => WhereTheServiceUserComesFrom::tryFrom($said)],
        'WhereTheWalkthroughIs' => [WhereTheWalkthroughIs::cases(), WhereTheWalkthroughIs::Something, static fn(string $said): ?AWordFromTheStack => WhereTheWalkthroughIs::tryFrom($said)],
        'WhereThisCopyStands' => [WhereThisCopyStands::cases(), WhereThisCopyStands::Something, static fn(string $said): ?AWordFromTheStack => WhereThisCopyStands::tryFrom($said)],
        'WhetherTheyCanAsk' => [WhetherTheyCanAsk::cases(), WhetherTheyCanAsk::Something, static fn(string $said): ?AWordFromTheStack => WhetherTheyCanAsk::tryFrom($said)],
        'WhichOwner' => [WhichOwner::cases(), WhichOwner::Something, static fn(string $said): ?AWordFromTheStack => WhichOwner::tryFrom($said)],
        'WhichScope' => [WhichScope::cases(), WhichScope::Something, static fn(string $said): ?AWordFromTheStack => WhichScope::tryFrom($said)],
        'WhichWalk' => [WhichWalk::cases(), WhichWalk::Something, static fn(string $said): ?AWordFromTheStack => WhichWalk::tryFrom($said)],
        'WhoMadeACredential' => [WhoMadeACredential::cases(), WhoMadeACredential::Something, static fn(string $said): ?AWordFromTheStack => WhoMadeACredential::tryFrom($said)],
        'WhoSetIt' => [WhoSetIt::cases(), WhoSetIt::Something, static fn(string $said): ?AWordFromTheStack => WhoSetIt::tryFrom($said)],
        'WhoSettledIt' => [WhoSettledIt::cases(), WhoSettledIt::Something, static fn(string $said): ?AWordFromTheStack => WhoSettledIt::tryFrom($said)],
        'WhyTheWalkthroughStopped' => [WhyTheWalkthroughStopped::cases(), WhyTheWalkthroughStopped::Something, static fn(string $said): ?AWordFromTheStack => WhyTheWalkthroughStopped::tryFrom($said)],
        'Category' => [Category::cases(), Category::Something, static fn(string $said): ?AWordFromTheStack => Category::tryFrom($said)],
        'Conclusion' => [Conclusion::cases(), Conclusion::Something, static fn(string $said): ?AWordFromTheStack => Conclusion::tryFrom($said)],
        'HowDeliveryStands' => [HowDeliveryStands::cases(), HowDeliveryStands::Something, static fn(string $said): ?AWordFromTheStack => HowDeliveryStands::tryFrom($said)],
        'HowItStands' => [HowItStands::cases(), HowItStands::Something, static fn(string $said): ?AWordFromTheStack => HowItStands::tryFrom($said)],
        'HowItStopped' => [HowItStopped::cases(), HowItStopped::Something, static fn(string $said): ?AWordFromTheStack => HowItStopped::tryFrom($said)],
        'KindOfAlertBackEnd' => [KindOfAlertBackEnd::cases(), KindOfAlertBackEnd::Something, static fn(string $said): ?AWordFromTheStack => KindOfAlertBackEnd::tryFrom($said)],
        'KindOfNotification' => [KindOfNotification::cases(), KindOfNotification::Something, static fn(string $said): ?AWordFromTheStack => KindOfNotification::tryFrom($said)],
        'Overall' => [Overall::cases(), Overall::Something, static fn(string $said): ?AWordFromTheStack => Overall::tryFrom($said)],
        'Severity' => [Severity::cases(), Severity::Something, static fn(string $said): ?AWordFromTheStack => Severity::tryFrom($said)],
        'Standing' => [Standing::cases(), Standing::Something, static fn(string $said): ?AWordFromTheStack => Standing::tryFrom($said)],
        'WhichWayItWent' => [WhichWayItWent::cases(), WhichWayItWent::Something, static fn(string $said): ?AWordFromTheStack => WhichWayItWent::tryFrom($said)],
        'HowAClientAnswered' => [HowAClientAnswered::cases(), HowAClientAnswered::Something, static fn(string $said): ?AWordFromTheStack => HowAClientAnswered::tryFrom($said)],
        'HowALiftStood' => [HowALiftStood::cases(), HowALiftStood::Something, static fn(string $said): ?AWordFromTheStack => HowALiftStood::tryFrom($said)],
        'HowTheLineWasMeasured' => [HowTheLineWasMeasured::cases(), HowTheLineWasMeasured::Something, static fn(string $said): ?AWordFromTheStack => HowTheLineWasMeasured::tryFrom($said)],
        'WhatACapDoes' => [WhatACapDoes::cases(), WhatACapDoes::Something, static fn(string $said): ?AWordFromTheStack => WhatACapDoes::tryFrom($said)],
        'WhatADownloadClientSaid' => [WhatADownloadClientSaid::cases(), WhatADownloadClientSaid::Something, static fn(string $said): ?AWordFromTheStack => WhatADownloadClientSaid::tryFrom($said)],
        'WhatALimitCameTo' => [WhatALimitCameTo::cases(), WhatALimitCameTo::Something, static fn(string $said): ?AWordFromTheStack => WhatALimitCameTo::tryFrom($said)],
        'WhatPausingWasAsked' => [WhatPausingWasAsked::cases(), WhatPausingWasAsked::Something, static fn(string $said): ?AWordFromTheStack => WhatPausingWasAsked::tryFrom($said)],
        'WhereTheLineStands' => [WhereTheLineStands::cases(), WhereTheLineStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheLineStands::tryFrom($said)],
        'WhereTheMonthStands' => [WhereTheMonthStands::cases(), WhereTheMonthStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheMonthStands::tryFrom($said)],
        'APlaceholderForm' => [APlaceholderForm::cases(), APlaceholderForm::Something, static fn(string $said): ?AWordFromTheStack => APlaceholderForm::tryFrom($said)],
        'HowAServiceRuns' => [HowAServiceRuns::cases(), HowAServiceRuns::Something, static fn(string $said): ?AWordFromTheStack => HowAServiceRuns::tryFrom($said)],
        'HowAnImageIsVouchedFor' => [HowAnImageIsVouchedFor::cases(), HowAnImageIsVouchedFor::Something, static fn(string $said): ?AWordFromTheStack => HowAnImageIsVouchedFor::tryFrom($said)],
        'HowMuchItMatters' => [HowMuchItMatters::cases(), HowMuchItMatters::Something, static fn(string $said): ?AWordFromTheStack => HowMuchItMatters::tryFrom($said)],
        'HowThePluginCatalogueStands' => [HowThePluginCatalogueStands::cases(), HowThePluginCatalogueStands::Something, static fn(string $said): ?AWordFromTheStack => HowThePluginCatalogueStands::tryFrom($said)],
        'HowTheStackIsRunning' => [HowTheStackIsRunning::cases(), HowTheStackIsRunning::Something, static fn(string $said): ?AWordFromTheStack => HowTheStackIsRunning::tryFrom($said)],
        'WhatAChangePuts' => [WhatAChangePuts::cases(), WhatAChangePuts::Something, static fn(string $said): ?AWordFromTheStack => WhatAChangePuts::tryFrom($said)],
        'WhatAProofSays' => [WhatAProofSays::cases(), WhatAProofSays::Something, static fn(string $said): ?AWordFromTheStack => WhatAProofSays::tryFrom($said)],
        'WhatAStepCameTo' => [WhatAStepCameTo::cases(), WhatAStepCameTo::Something, static fn(string $said): ?AWordFromTheStack => WhatAStepCameTo::tryFrom($said)],
        'WhatAnAutomationRuns' => [WhatAnAutomationRuns::cases(), WhatAnAutomationRuns::Something, static fn(string $said): ?AWordFromTheStack => WhatAnAutomationRuns::tryFrom($said)],
        'WhatItWouldNeed' => [WhatItWouldNeed::cases(), WhatItWouldNeed::Something, static fn(string $said): ?AWordFromTheStack => WhatItWouldNeed::tryFrom($said)],
        'WhatTheProofSays' => [WhatTheProofSays::cases(), WhatTheProofSays::Something, static fn(string $said): ?AWordFromTheStack => WhatTheProofSays::tryFrom($said)],
        'WhenARecipeRuns' => [WhenARecipeRuns::cases(), WhenARecipeRuns::Something, static fn(string $said): ?AWordFromTheStack => WhenARecipeRuns::tryFrom($said)],
        'WhereItsSourceStands' => [WhereItsSourceStands::cases(), WhereItsSourceStands::Something, static fn(string $said): ?AWordFromTheStack => WhereItsSourceStands::tryFrom($said)],
        'WhetherAGrantCrosses' => [WhetherAGrantCrosses::cases(), WhetherAGrantCrosses::Something, static fn(string $said): ?AWordFromTheStack => WhetherAGrantCrosses::tryFrom($said)],
        'WhoseCredentialItIs' => [WhoseCredentialItIs::cases(), WhoseCredentialItIs::Something, static fn(string $said): ?AWordFromTheStack => WhoseCredentialItIs::tryFrom($said)],
        'WhyTheWorkEnded' => [WhyTheWorkEnded::cases(), WhyTheWorkEnded::Something, static fn(string $said): ?AWordFromTheStack => WhyTheWorkEnded::tryFrom($said)],
        'Cost' => [Cost::cases(), Cost::Something, static fn(string $said): ?AWordFromTheStack => Cost::tryFrom($said)],
        'Stance' => [Stance::cases(), Stance::Something, static fn(string $said): ?AWordFromTheStack => Stance::tryFrom($said)],
        'AHealingAct' => [AHealingAct::cases(), AHealingAct::Something, static fn(string $said): ?AWordFromTheStack => AHealingAct::tryFrom($said)],
        'AgainstThePins' => [AgainstThePins::cases(), AgainstThePins::Something, static fn(string $said): ?AWordFromTheStack => AgainstThePins::tryFrom($said)],
        'Awaiting' => [Awaiting::cases(), Awaiting::Something, static fn(string $said): ?AWordFromTheStack => Awaiting::tryFrom($said)],
        'HowACopyIsGoing' => [HowACopyIsGoing::cases(), HowACopyIsGoing::Something, static fn(string $said): ?AWordFromTheStack => HowACopyIsGoing::tryFrom($said)],
        'HowADisturbanceIsBound' => [HowADisturbanceIsBound::cases(), HowADisturbanceIsBound::Something, static fn(string $said): ?AWordFromTheStack => HowADisturbanceIsBound::tryFrom($said)],
        'HowAPanelCameBack' => [HowAPanelCameBack::cases(), HowAPanelCameBack::Something, static fn(string $said): ?AWordFromTheStack => HowAPanelCameBack::tryFrom($said)],
        'HowADeletionEnded' => [HowADeletionEnded::cases(), HowADeletionEnded::Something, static fn(string $said): ?AWordFromTheStack => HowADeletionEnded::tryFrom($said)],
        'HowAServiceFell' => [HowAServiceFell::cases(), HowAServiceFell::Something, static fn(string $said): ?AWordFromTheStack => HowAServiceFell::tryFrom($said)],
        'HowAVolumeWasRead' => [HowAVolumeWasRead::cases(), HowAVolumeWasRead::Something, static fn(string $said): ?AWordFromTheStack => HowAVolumeWasRead::tryFrom($said)],
        'HowFarItGoesBack' => [HowFarItGoesBack::cases(), HowFarItGoesBack::Something, static fn(string $said): ?AWordFromTheStack => HowFarItGoesBack::tryFrom($said)],
        'HowFarTheRemovalReached' => [HowFarTheRemovalReached::cases(), HowFarTheRemovalReached::Something, static fn(string $said): ?AWordFromTheStack => HowFarTheRemovalReached::tryFrom($said)],
        'HowItEnded' => [HowItEnded::cases(), HowItEnded::Something, static fn(string $said): ?AWordFromTheStack => HowItEnded::tryFrom($said)],
        'HowSureTheTraceIs' => [HowSureTheTraceIs::cases(), HowSureTheTraceIs::Something, static fn(string $said): ?AWordFromTheStack => HowSureTheTraceIs::tryFrom($said)],
        'HowTheNotesStand' => [HowTheNotesStand::cases(), HowTheNotesStand::Something, static fn(string $said): ?AWordFromTheStack => HowTheNotesStand::tryFrom($said)],
        'HowToUndoIt' => [HowToUndoIt::cases(), HowToUndoIt::Something, static fn(string $said): ?AWordFromTheStack => HowToUndoIt::tryFrom($said)],
        'Stage' => [Stage::cases(), Stage::Something, static fn(string $said): ?AWordFromTheStack => Stage::tryFrom($said)],
        'WhatALineIsAbout' => [WhatALineIsAbout::cases(), WhatALineIsAbout::Something, static fn(string $said): ?AWordFromTheStack => WhatALineIsAbout::tryFrom($said)],
        'WhatAVolumeHolds' => [WhatAVolumeHolds::cases(), WhatAVolumeHolds::Something, static fn(string $said): ?AWordFromTheStack => WhatAVolumeHolds::tryFrom($said)],
        'WhatBecameOfAnAct' => [WhatBecameOfAnAct::cases(), WhatBecameOfAnAct::Something, static fn(string $said): ?AWordFromTheStack => WhatBecameOfAnAct::tryFrom($said)],
        'WhatBecameOfIt' => [WhatBecameOfIt::cases(), WhatBecameOfIt::Something, static fn(string $said): ?AWordFromTheStack => WhatBecameOfIt::tryFrom($said)],
        'WhatGettingItBackCosts' => [WhatGettingItBackCosts::cases(), WhatGettingItBackCosts::Something, static fn(string $said): ?AWordFromTheStack => WhatGettingItBackCosts::tryFrom($said)],
        'WhatGoingBackDoes' => [WhatGoingBackDoes::cases(), WhatGoingBackDoes::Something, static fn(string $said): ?AWordFromTheStack => WhatGoingBackDoes::tryFrom($said)],
        'WhatHappenedToIt' => [WhatHappenedToIt::cases(), WhatHappenedToIt::Something, static fn(string $said): ?AWordFromTheStack => WhatHappenedToIt::tryFrom($said)],
        'WhatIsCopied' => [WhatIsCopied::cases(), WhatIsCopied::Something, static fn(string $said): ?AWordFromTheStack => WhatIsCopied::tryFrom($said)],
        'WhatIsLeftAlone' => [WhatIsLeftAlone::cases(), WhatIsLeftAlone::Something, static fn(string $said): ?AWordFromTheStack => WhatIsLeftAlone::tryFrom($said)],
        'WhatLemonfiberAsksFor' => [WhatLemonfiberAsksFor::cases(), WhatLemonfiberAsksFor::Something, static fn(string $said): ?AWordFromTheStack => WhatLemonfiberAsksFor::tryFrom($said)],
        'WhatSortItIs' => [WhatSortItIs::cases(), WhatSortItIs::Something, static fn(string $said): ?AWordFromTheStack => WhatSortItIs::tryFrom($said)],
        'WhereADefaultComesFrom' => [WhereADefaultComesFrom::cases(), WhereADefaultComesFrom::Something, static fn(string $said): ?AWordFromTheStack => WhereADefaultComesFrom::tryFrom($said)],
        'WhereADownloadStands' => [WhereADownloadStands::cases(), WhereADownloadStands::Something, static fn(string $said): ?AWordFromTheStack => WhereADownloadStands::tryFrom($said)],
        'WhereTheRoomStands' => [WhereTheRoomStands::cases(), WhereTheRoomStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheRoomStands::tryFrom($said)],
        'WhereTheUninstallStands' => [WhereTheUninstallStands::cases(), WhereTheUninstallStands::Something, static fn(string $said): ?AWordFromTheStack => WhereTheUninstallStands::tryFrom($said)],
        'WhetherHealingActs' => [WhetherHealingActs::cases(), WhetherHealingActs::Something, static fn(string $said): ?AWordFromTheStack => WhetherHealingActs::tryFrom($said)],
        'WhichRemoval' => [WhichRemoval::cases(), WhichRemoval::Something, static fn(string $said): ?AWordFromTheStack => WhichRemoval::tryFrom($said)],
        'WhyItIsWedged' => [WhyItIsWedged::cases(), WhyItIsWedged::Something, static fn(string $said): ?AWordFromTheStack => WhyItIsWedged::tryFrom($said)],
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
