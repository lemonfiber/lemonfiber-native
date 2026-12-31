<?php

declare(strict_types=1);

namespace Tests\Support;

use function array_filter;
use function array_map;
use function array_merge;
use function array_values;

use Closure;
use Modules\Connection\Api\HowThePairingWent;
use Modules\Connection\Api\HowTheSignInWent;
use Modules\Connection\Api\WhereTheCodeGot;
use Modules\Household\Internal\Month;
use Modules\Kernel\Api\AgainstThePins;
use Modules\Kernel\Api\AHealingAct;
use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\Awaiting;
use Modules\Kernel\Api\Category;
use Modules\Kernel\Api\Conclusion;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HandingOver;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowADownloadComes;
use Modules\Kernel\Api\HowAFetchWent;
use Modules\Kernel\Api\HowAFoundTitleIsKnown;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowAMonitorStands;
use Modules\Kernel\Api\HowAProviderStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\HowAScoreStands;
use Modules\Kernel\Api\HowASearchWasTaken;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowDeliveryStands;
use Modules\Kernel\Api\HowFarAHolderWasReached;
use Modules\Kernel\Api\HowFarItGoesBack;
use Modules\Kernel\Api\HowFarTheRemovalReached;
use Modules\Kernel\Api\HowItEnded;
use Modules\Kernel\Api\HowItIsHosted;
use Modules\Kernel\Api\HowItsLastRunWent;
use Modules\Kernel\Api\HowItStands;
use Modules\Kernel\Api\HowItStopped;
use Modules\Kernel\Api\HowItWakes;
use Modules\Kernel\Api\HowItWasRead;
use Modules\Kernel\Api\HowLemonfiberWasInstalled;
use Modules\Kernel\Api\HowLongAgo;
use Modules\Kernel\Api\HowMuchIsShown;
use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\HowSeriousALineIs;
use Modules\Kernel\Api\HowSureTheTraceIs;
use Modules\Kernel\Api\HowTheCheckAfterAStartEnded;
use Modules\Kernel\Api\HowTheDoorWasChosen;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\HowTheImportLinked;
use Modules\Kernel\Api\HowTheLineWasMeasured;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\HowTheSyncWent;
use Modules\Kernel\Api\HowTheTunnelCameBack;
use Modules\Kernel\Api\HowToUndoIt;
use Modules\Kernel\Api\HowWellADeviceIsServed;
use Modules\Kernel\Api\KindOfAlertBackEnd;
use Modules\Kernel\Api\KindOfMonitor;
use Modules\Kernel\Api\KindOfNotification;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\LockAfter;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Permission;
use Modules\Kernel\Api\RateUnit;
use Modules\Kernel\Api\Severity;
use Modules\Kernel\Api\SizeUnit;
use Modules\Kernel\Api\Stage;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\Stream;
use Modules\Kernel\Api\Undoing;
use Modules\Kernel\Api\Waiting;
use Modules\Kernel\Api\WhatACapDoes;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Kernel\Api\WhatALimitCameTo;
use Modules\Kernel\Api\WhatALineIsAbout;
use Modules\Kernel\Api\WhatAMatchCameTo;
use Modules\Kernel\Api\WhatAnAutomationRuns;
use Modules\Kernel\Api\WhatAnInstallDoes;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatAStepCameTo;
use Modules\Kernel\Api\WhatAVolumeHolds;
use Modules\Kernel\Api\WhatBecameOfAnAct;
use Modules\Kernel\Api\WhatBecameOfAskingIt;
use Modules\Kernel\Api\WhatBecameOfIt;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatGettingItBackCosts;
use Modules\Kernel\Api\WhatGoingBackDoes;
use Modules\Kernel\Api\WhatHappenedToIt;
use Modules\Kernel\Api\WhatIsCopied;
use Modules\Kernel\Api\WhatIsLeftAlone;
use Modules\Kernel\Api\WhatItFaces;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatKeepsItRunning;
use Modules\Kernel\Api\WhatKindOfThingIsCovered;
use Modules\Kernel\Api\WhatLemonfiberAsksFor;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhatSortItIs;
use Modules\Kernel\Api\WhatTheLineRunDid;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatToDoNext;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhereADownloadStands;
use Modules\Kernel\Api\WhereAKeyStands;
use Modules\Kernel\Api\WhereAMemberStands;
use Modules\Kernel\Api\WhereAPhoneKeyLives;
use Modules\Kernel\Api\WhereAReplacementSettled;
use Modules\Kernel\Api\WhereASyncStands;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Kernel\Api\WhereItsSourceStands;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Kernel\Api\WhereTheAskingStands;
use Modules\Kernel\Api\WhereTheFinderStands;
use Modules\Kernel\Api\WhereTheFrontDoorStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheLineStands;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhereTheMonthStands;
use Modules\Kernel\Api\WhereTheRoomStands;
use Modules\Kernel\Api\WhereTheServiceUserComesFrom;
use Modules\Kernel\Api\WhereTheWalkthroughIs;
use Modules\Kernel\Api\WhereThisCopyStands;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhetherHealingActs;
use Modules\Kernel\Api\WhetherItGoesThroughTheTunnel;
use Modules\Kernel\Api\WhetherItHoldsASecret;
use Modules\Kernel\Api\WhetherItIsAllowed;
use Modules\Kernel\Api\WhetherItIsHeard;
use Modules\Kernel\Api\WhetherTheServerKeepsPlays;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhichLimit;
use Modules\Kernel\Api\WhichRate;
use Modules\Kernel\Api\WhichRemoval;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhichWayItLooks;
use Modules\Kernel\Api\WhoMadeACredential;
use Modules\Kernel\Api\WhoSetIt;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Kernel\Api\WhyAClientDidNotSay;
use Modules\Kernel\Api\WhyItIsWedged;
use Modules\Kernel\Api\WhyNoEndpoint;
use Modules\Kernel\Api\WhyNothingWasScanned;
use Modules\Kernel\Api\WhyNothingWasShared;
use Modules\Kernel\Api\WhyTheStacksAreHeldBack;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Modules\Operator\Internal\AFewOfTheCoresSettings;
use Modules\Operator\Internal\HowAnInvitedPhoneFindsTheHouse;
use Modules\Operator\Internal\HowLongALiftLasts;
use Modules\Operator\Internal\NotACountOfDays;
use Modules\Operator\Internal\WhatFindingTheHouseMet;
use Modules\Operator\Internal\WhatStoodInTheWayOfJoining;
use Modules\Operator\Internal\WhereTheFirstRunIs;
use Modules\Wayfinding\Api\TheHouseholdsTabs;
use Modules\Wayfinding\Api\TheTabs;
use Modules\Wayfinding\Api\WhoTheSettingsSpeakTo;
use Modules\Wayfinding\Internal\TheMenu;
use Modules\Wayfinding\Internal\WhereInTheMenu;
use UnitEnum;

/**
 * Every enum that derives catalogue keys, and the keys each case derives, for the rule that holds each key to a line the catalogue holds.
 */
final readonly class TheKeysEnumsDerive
{
    /**
     * Every enum that derives catalogue keys, and the keys each case derives.
     *
     * @return array<string, list<string>> the enum's name => every key it builds
     */
    public static function all(): array
    {
        return [
            HowTheSignInWent::class => self::aPairPerCase(
                HowTheSignInWent::cases(),
                static fn(HowTheSignInWent $went): array => [$went->said(), $went->remedy()],
            ),
            // `NotYet` is skipped: what a screen says before anything has happened
            // is what that screen is *for*, and the two pairing roads are for
            // different things — so each screen spells its own opening pair and
            // this enum answers only once there is an outcome.
            HowThePairingWent::class => self::aPairPerCase(
                array_values(array_filter(
                    HowThePairingWent::cases(),
                    static fn(HowThePairingWent $went): bool => ! $went->isNotYet(),
                )),
                static fn(HowThePairingWent $went): array => [$went->said(), $went->remedy()],
            ),
            // What the screen on each road is for, which no outcome can name.
            HowItWasRead::class => self::aPairPerCase(
                HowItWasRead::cases(),
                static fn(HowItWasRead $road): array => [$road->askedFor(), $road->howToStart()],
            ),
            WhyNothingWasScanned::class => self::aPairPerCase(
                WhyNothingWasScanned::cases(),
                static fn(WhyNothingWasScanned $why): array => [$why->saidOnTheScreen(), $why->remedy()],
            ),
            KindOfObstacle::class => self::aPairPerCase(
                KindOfObstacle::cases(),
                static fn(KindOfObstacle $why): array => [$why->said(), $why->remedy()],
            ),
            WhyTheStacksAreHeldBack::class => self::aPairPerCase(
                WhyTheStacksAreHeldBack::cases(),
                static fn(WhyTheStacksAreHeldBack $why): array => [$why->said(), $why->remedy()],
            ),
            WhereTheCodeGot::class => self::aPairPerCase(
                WhereTheCodeGot::cases(),
                static fn(WhereTheCodeGot $got): array => [$got->saidUnderTheField()],
            ),
            Awaiting::class => self::aPairPerCase(
                Awaiting::cases(),
                static fn(Awaiting $awaiting): array => [$awaiting->saidOnTheScreen()],
            ),
            WhatAChangePuts::class => self::aPairPerCase(
                WhatAChangePuts::cases(),
                static fn(WhatAChangePuts $puts): array => [$puts->saidOnTheScreen()],
            ),
            APlaceholderForm::class => self::aPairPerCase(
                APlaceholderForm::cases(),
                static fn(APlaceholderForm $form): array => [$form->saidOnTheScreen()],
            ),
            APrivilegedShape::class => self::aPairPerCase(
                APrivilegedShape::cases(),
                static fn(APrivilegedShape $shape): array => [$shape->neededFor()],
            ),
            // `NotSaid` is skipped: it is a plugin the stack said nothing of, and
            // a screen draws nothing for it.
            WhereItsSourceStands::class => self::aPairPerCase(
                [WhereItsSourceStands::Reachable, WhereItsSourceStands::Unreachable, WhereItsSourceStands::Unasked],
                static fn(WhereItsSourceStands $standing): array => [$standing->saidOnTheScreen()],
            ),
            WhatAProofSays::class => self::aPairPerCase(
                WhatAProofSays::cases(),
                static fn(WhatAProofSays $says): array => [$says->saidOnTheScreen()],
            ),
            Cost::class => self::aPairPerCase(
                Cost::cases(),
                static fn(Cost $cost): array => [$cost->saidOnTheScreen()],
            ),
            WhatIsLeftAlone::class => self::aPairPerCase(
                WhatIsLeftAlone::cases(),
                static fn(WhatIsLeftAlone $kind): array => [$kind->saidOnTheScreen()],
            ),
            Stance::class => self::aPairPerCase(
                Stance::cases(),
                static fn(Stance $stance): array => [$stance->saidOnTheScreen()],
            ),
            AgainstThePins::class => self::aPairPerCase(
                AgainstThePins::cases(),
                static fn(AgainstThePins $pins): array => [$pins->saidOnTheScreen()],
            ),
            HowAScoreStands::class => self::aPairPerCase(
                HowAScoreStands::cases(),
                static fn(HowAScoreStands $standing): array => [$standing->saidOnTheScreen()],
            ),
            Month::class => self::aPairPerCase(
                Month::cases(),
                static fn(Month $month): array => [$month->saidOnTheScreen()],
            ),
            Medium::class => self::aPairPerCase(
                Medium::cases(),
                static fn(Medium $medium): array => [$medium->saidOnTheScreen(), $medium->shelvedUnder()],
            ),
            HowItEnded::class => self::aPairPerCase(
                HowItEnded::cases(),
                static fn(HowItEnded $ending): array => [$ending->saidOnTheScreen()],
            ),
            HowToUndoIt::class => self::aPairPerCase(
                HowToUndoIt::cases(),
                static fn(HowToUndoIt $undo): array => [$undo->saidOnTheScreen()],
            ),
            Conclusion::class => self::aPairPerCase(
                Conclusion::cases(),
                static fn(Conclusion $conclusion): array => [$conclusion->saidOnTheScreen()],
            ),
            Severity::class => self::aPairPerCase(
                Severity::cases(),
                static fn(Severity $severity): array => [$severity->saidOnTheScreen()],
            ),
            HowTheCheckAfterAStartEnded::class => self::aPairPerCase(
                HowTheCheckAfterAStartEnded::cases(),
                static fn(HowTheCheckAfterAStartEnded $ended): array => [$ended->saidOnTheScreen()],
            ),
            HowTheTunnelCameBack::class => self::aPairPerCase(
                HowTheTunnelCameBack::cases(),
                static fn(HowTheTunnelCameBack $came): array => [$came->saidOnTheScreen()],
            ),
            KindOfMonitor::class => self::aPairPerCase(
                KindOfMonitor::cases(),
                static fn(KindOfMonitor $kind): array => [$kind->saidOnTheScreen()],
            ),
            HowAMonitorStands::class => self::aPairPerCase(
                HowAMonitorStands::cases(),
                static fn(HowAMonitorStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            WhichWayItLooks::class => self::aPairPerCase(
                WhichWayItLooks::cases(),
                static fn(WhichWayItLooks $path): array => [$path->saidOnTheScreen()],
            ),
            WhatKindOfThingIsCovered::class => self::aPairPerCase(
                WhatKindOfThingIsCovered::cases(),
                static fn(WhatKindOfThingIsCovered $kind): array => [$kind->saidOnTheScreen()],
            ),
            WhereTheServiceUserComesFrom::class => self::aPairPerCase(
                WhereTheServiceUserComesFrom::cases(),
                static fn(WhereTheServiceUserComesFrom $from): array => [$from->saidOnTheScreen()],
            ),
            HowItsLastRunWent::class => self::aPairPerCase(
                HowItsLastRunWent::cases(),
                static fn(HowItsLastRunWent $health): array => [$health->saidOnTheScreen()],
            ),
            WhatAnAutomationRuns::class => self::aPairPerCase(
                WhatAnAutomationRuns::cases(),
                static fn(WhatAnAutomationRuns $kind): array => [$kind->saidOnTheScreen()],
            ),
            WhereTheFinderStands::class => self::aPairPerCase(
                WhereTheFinderStands::cases(),
                static fn(WhereTheFinderStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            HowAProviderStands::class => self::aPairPerCase(
                HowAProviderStands::cases(),
                static fn(HowAProviderStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            HowAFetchWent::class => self::aPairPerCase(
                HowAFetchWent::cases(),
                static fn(HowAFetchWent $went): array => [$went->saidOnTheScreen()],
            ),
            WhatTheProofSays::class => self::aPairPerCase(
                WhatTheProofSays::cases(),
                static fn(WhatTheProofSays $proof): array => [$proof->saidOnTheScreen()],
            ),
            WhereASyncStands::class => self::aPairPerCase(
                WhereASyncStands::cases(),
                static fn(WhereASyncStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            WhichLimit::class => self::aPairPerCase(
                WhichLimit::cases(),
                static fn(WhichLimit $limit): array => [$limit->saidOnTheScreen()],
            ),
            HowTheSyncWent::class => self::aPairPerCase(
                HowTheSyncWent::cases(),
                static fn(HowTheSyncWent $went): array => [$went->saidOnTheScreen()],
            ),
            WhetherHealingActs::class => self::aPairPerCase(
                WhetherHealingActs::cases(),
                static fn(WhetherHealingActs $healing): array => [$healing->saidOnTheScreen()],
            ),
            WhyItIsWedged::class => self::aPairPerCase(
                WhyItIsWedged::cases(),
                static fn(WhyItIsWedged $class): array => [$class->saidOnTheScreen()],
            ),
            AHealingAct::class => self::aPairPerCase(
                AHealingAct::cases(),
                static fn(AHealingAct $act): array => [$act->saidOnTheScreen()],
            ),
            WhatBecameOfAnAct::class => self::aPairPerCase(
                WhatBecameOfAnAct::cases(),
                static fn(WhatBecameOfAnAct $outcome): array => [$outcome->saidOnTheScreen()],
            ),
            HowDeliveryStands::class => self::aPairPerCase(
                HowDeliveryStands::cases(),
                static fn(HowDeliveryStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            KindOfAlertBackEnd::class => self::aPairPerCase(
                KindOfAlertBackEnd::cases(),
                static fn(KindOfAlertBackEnd $kind): array => [$kind->saidOnTheScreen()],
            ),
            WhyNoEndpoint::class => self::aPairPerCase(
                WhyNoEndpoint::cases(),
                static fn(WhyNoEndpoint $why): array => [$why->saidOnTheScreen()],
            ),
            KindOfNotification::class => self::aPairPerCase(
                KindOfNotification::cases(),
                static fn(KindOfNotification $kind): array => [$kind->saidOnTheScreen()],
            ),
            HowLongAgo::class => self::aPairPerCase(
                HowLongAgo::cases(),
                static fn(HowLongAgo $unit): array => [$unit->saidOnTheScreen(), $unit->heldOnTheScreen(), $unit->comingOnTheScreen()],
            ),
            HowItStopped::class => self::aPairPerCase(
                HowItStopped::cases(),
                static fn(HowItStopped $how): array => [$how->saidOnTheScreen()],
            ),
            HowItStands::class => self::aPairPerCase(
                HowItStands::cases(),
                static fn(HowItStands $standing): array => [$standing->saidOnTheScreen(), $standing->saidInAWord()],
            ),
            Category::class => self::aPairPerCase(
                Category::cases(),
                static fn(Category $category): array => [$category->saidOnTheScreen()],
            ),
            WhatAStepCameTo::class => self::aPairPerCase(
                WhatAStepCameTo::cases(),
                static fn(WhatAStepCameTo $came): array => [$came->saidOnTheScreen()],
            ),
            WhatToDoWithIt::class => self::aPairPerCase(
                WhatToDoWithIt::cases(),
                static fn(WhatToDoWithIt $doing): array => [$doing->saidOnTheScreen()],
            ),
            HowAServiceRuns::class => self::aPairPerCase(
                HowAServiceRuns::cases(),
                static fn(HowAServiceRuns $runs): array => [$runs->saidOnTheScreen()],
            ),
            HowMuchItMatters::class => self::aPairPerCase(
                HowMuchItMatters::cases(),
                static fn(HowMuchItMatters $matters): array => [$matters->saidOnTheScreen()],
            ),
            HowTheStackIsRunning::class => self::aPairPerCase(
                HowTheStackIsRunning::cases(),
                static fn(HowTheStackIsRunning $running): array => [$running->saidOnTheScreen()],
            ),
            SizeUnit::class => self::aPairPerCase(
                SizeUnit::cases(),
                static fn(SizeUnit $unit): array => [$unit->saidOnTheScreen()],
            ),
            RateUnit::class => self::aPairPerCase(
                RateUnit::cases(),
                static fn(RateUnit $unit): array => [$unit->saidOnTheScreen()],
            ),
            Stage::class => self::aPairPerCase(
                Stage::cases(),
                static fn(Stage $stage): array => [$stage->saidOnTheScreen()],
            ),
            HowMuchIsShown::class => self::aPairPerCase(
                HowMuchIsShown::cases(),
                static fn(HowMuchIsShown $shown): array => [$shown->saidOnTheScreen()],
            ),
            Stream::class => self::aPairPerCase(
                Stream::cases(),
                static fn(Stream $stream): array => [$stream->saidOnTheScreen()],
            ),
            HowSeriousALineIs::class => self::aPairPerCase(
                HowSeriousALineIs::cases(),
                static fn(HowSeriousALineIs $level): array => [$level->saidOnTheScreen()],
            ),
            WhatBecameOfIt::class => self::aPairPerCase(
                WhatBecameOfIt::cases(),
                static fn(WhatBecameOfIt $became): array => [$became->saidOnTheScreen()],
            ),
            Undoing::class => self::aPairPerCase(
                Undoing::cases(),
                static fn(Undoing $undoing): array => [$undoing->saidOnTheScreen()],
            ),
            Waiting::class => self::aPairPerCase(
                Waiting::cases(),
                static fn(Waiting $standing): array => [$standing->saidOnTheScreen()],
            ),
            HowItIsHosted::class => self::aPairPerCase(
                HowItIsHosted::cases(),
                static fn(HowItIsHosted $standing): array => [$standing->saidOnTheScreen()],
            ),
            HowItWakes::class => self::aPairPerCase(
                HowItWakes::cases(),
                static fn(HowItWakes $state): array => [$state->saidOnTheScreen()],
            ),
            WhatKeepsItRunning::class => self::aPairPerCase(
                WhatKeepsItRunning::cases(),
                static fn(WhatKeepsItRunning $manager): array => [$manager->saidOnTheScreen()],
            ),
            WhatAnInstallDoes::class => self::aPairPerCase(
                WhatAnInstallDoes::cases(),
                static fn(WhatAnInstallDoes $does): array => [$does->offeredOnTheScreen(), $does->askedOnTheScreen(), $does->meansOnTheScreen()],
            ),
            HandingOver::class => self::aPairPerCase(
                HandingOver::cases(),
                static fn(HandingOver $doing): array => [$doing->askedOnTheScreen(), $doing->meansOnTheScreen()],
            ),
            HowFarItGoesBack::class => self::aPairPerCase(
                HowFarItGoesBack::cases(),
                static fn(HowFarItGoesBack $reversal): array => [$reversal->saidOnTheScreen()],
            ),
            WhatLemonfiberAsksFor::class => self::aPairPerCase(
                WhatLemonfiberAsksFor::cases(),
                static fn(WhatLemonfiberAsksFor $asks): array => [$asks->saidOnTheScreen()],
            ),
            WhetherItIsAllowed::class => self::aPairPerCase(
                WhetherItIsAllowed::cases(),
                static fn(WhetherItIsAllowed $allowed): array => [$allowed->saidOnTheScreen()],
            ),
            WhetherItIsHeard::class => self::aPairPerCase(
                WhetherItIsHeard::cases(),
                static fn(WhetherItIsHeard $heard): array => [$heard->saidOnTheScreen()],
            ),
            WhereTheLineStands::class => self::aPairPerCase(
                WhereTheLineStands::cases(),
                static fn(WhereTheLineStands $stands): array => [$stands->saidOnTheScreen()],
            ),
            HowTheLineWasMeasured::class => self::aPairPerCase(
                HowTheLineWasMeasured::cases(),
                static fn(HowTheLineWasMeasured $measured): array => [$measured->saidOnTheScreen()],
            ),
            WhatACapDoes::class => self::aPairPerCase(
                WhatACapDoes::cases(),
                static fn(WhatACapDoes $does): array => [$does->saidOnTheScreen()],
            ),
            WhereTheMonthStands::class => self::aPairPerCase(
                WhereTheMonthStands::cases(),
                static fn(WhereTheMonthStands $month): array => [$month->saidOnTheScreen()],
            ),
            WhatALimitCameTo::class => self::aPairPerCase(
                WhatALimitCameTo::cases(),
                static fn(WhatALimitCameTo $verdict): array => [$verdict->saidOnTheScreen()],
            ),
            WhichRate::class => self::aPairPerCase(
                WhichRate::cases(),
                static fn(WhichRate $rate): array => [$rate->saidOnTheScreen()],
            ),
            HowTheHouseholdAsks::class => self::aPairPerCase(
                HowTheHouseholdAsks::cases(),
                static fn(HowTheHouseholdAsks $policy): array => [$policy->saidOnTheScreen()],
            ),
            WhatTheLineRunDid::class => self::aPairPerCase(
                WhatTheLineRunDid::cases(),
                static fn(WhatTheLineRunDid $did): array => [$did->saidOnTheScreen()],
            ),
            HowLongALiftLasts::class => self::aPairPerCase(
                HowLongALiftLasts::cases(),
                static fn(HowLongALiftLasts $length): array => [$length->saidOnTheScreen()],
            ),
            WhetherItGoesThroughTheTunnel::class => self::aPairPerCase(
                WhetherItGoesThroughTheTunnel::cases(),
                static fn(WhetherItGoesThroughTheTunnel $tunnel): array => [$tunnel->saidOnTheScreen()],
            ),
            WhetherItHoldsASecret::class => self::aPairPerCase(
                WhetherItHoldsASecret::cases(),
                static fn(WhetherItHoldsASecret $secret): array => [$secret->saidOnTheScreen()],
            ),
            WhyAClientDidNotSay::class => self::aPairPerCase(
                WhyAClientDidNotSay::cases(),
                static fn(WhyAClientDidNotSay $case): array => [$case->saidOnTheScreen()],
            ),
            HowADownloadComes::class => self::aPairPerCase(
                HowADownloadComes::cases(),
                static fn(HowADownloadComes $case): array => [$case->saidOnTheScreen()],
            ),
            WhatItWouldNeed::class => self::aPairPerCase(
                WhatItWouldNeed::cases(),
                static fn(WhatItWouldNeed $case): array => [$case->saidOnTheScreen()],
            ),
            HowSureTheTraceIs::class => self::aPairPerCase(
                HowSureTheTraceIs::cases(),
                static fn(HowSureTheTraceIs $case): array => [$case->saidOnTheScreen()],
            ),
            HowAFoundTitleIsKnown::class => self::aPairPerCase(
                HowAFoundTitleIsKnown::cases(),
                static fn(HowAFoundTitleIsKnown $case): array => [$case->saidToTheMember()],
            ),
            WhatHappenedToIt::class => self::aPairPerCase(
                WhatHappenedToIt::cases(),
                static fn(WhatHappenedToIt $case): array => [$case->saidOnTheScreen()],
            ),
            WhereTheWalkthroughIs::class => self::aPairPerCase(
                WhereTheWalkthroughIs::cases(),
                static fn(WhereTheWalkthroughIs $case): array => [$case->saidOnTheScreen()],
            ),
            WhichWalk::class => self::aPairPerCase(
                WhichWalk::cases(),
                static fn(WhichWalk $case): array => [$case->saidOnTheScreen()],
            ),
            HowTheImportLinked::class => self::aPairPerCase(
                HowTheImportLinked::cases(),
                static fn(HowTheImportLinked $case): array => [$case->saidOnTheScreen()],
            ),
            WhatToDoNext::class => self::aPairPerCase(
                WhatToDoNext::cases(),
                static fn(WhatToDoNext $case): array => [$case->saidOnTheScreen()],
            ),
            WhyTheWalkthroughStopped::class => self::aPairPerCase(
                WhyTheWalkthroughStopped::cases(),
                static fn(WhyTheWalkthroughStopped $case): array => [$case->saidOnTheScreen()],
            ),
            HowLemonfiberWasInstalled::class => self::aPairPerCase(
                HowLemonfiberWasInstalled::cases(),
                static fn(HowLemonfiberWasInstalled $case): array => [$case->saidOnTheScreen()],
            ),
            WhatAKeyIsFor::class => self::aPairPerCase(
                WhatAKeyIsFor::cases(),
                static fn(WhatAKeyIsFor $case): array => [$case->saidOnTheScreen()],
            ),
            WhereAKeyStands::class => self::aPairPerCase(
                WhereAKeyStands::cases(),
                static fn(WhereAKeyStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhereAPhoneKeyLives::class => self::aPairPerCase(
                WhereAPhoneKeyLives::cases(),
                static fn(WhereAPhoneKeyLives $case): array => [$case->saidOnTheScreen()],
            ),
            WhereAMemberStands::class => self::aPairPerCase(
                WhereAMemberStands::cases(),
                static fn(WhereAMemberStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhereACredentialStands::class => self::aPairPerCase(
                WhereACredentialStands::cases(),
                static fn(WhereACredentialStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhereAReplacementSettled::class => self::aPairPerCase(
                WhereAReplacementSettled::cases(),
                static fn(WhereAReplacementSettled $case): array => [$case->saidOnTheScreen()],
            ),
            HowFarAHolderWasReached::class => self::aPairPerCase(
                HowFarAHolderWasReached::cases(),
                static fn(HowFarAHolderWasReached $case): array => [$case->saidOnTheScreen()],
            ),
            WhoMadeACredential::class => self::aPairPerCase(
                WhoMadeACredential::cases(),
                static fn(WhoMadeACredential $case): array => [$case->saidOnTheScreen()],
            ),
            HowWellADeviceIsServed::class => self::aPairPerCase(
                HowWellADeviceIsServed::cases(),
                static fn(HowWellADeviceIsServed $case): array => [$case->saidOnTheScreen()],
            ),
            WhatBecameOfTheChoice::class => self::aPairPerCase(
                WhatBecameOfTheChoice::cases(),
                static fn(WhatBecameOfTheChoice $case): array => [$case->saidOnTheScreen()],
            ),
            // A class rather than an enum, because a failure carries the service's
            // own words beside its state; every arm it can take is asked for here.
            WhatBecameOfAskingIt::class => [
                WhatBecameOfAskingIt::notAsked()->saidOnTheScreen(),
                WhatBecameOfAskingIt::asked(WhereTheAskingStands::Started)->saidOnTheScreen(),
                WhatBecameOfAskingIt::asked(WhereTheAskingStands::NotStarted)->saidOnTheScreen(),
                WhatBecameOfAskingIt::failed('The service refused')->saidOnTheScreen(),
            ],
            WhereTheFrontDoorStands::class => self::aPairPerCase(
                WhereTheFrontDoorStands::cases(),
                static fn(WhereTheFrontDoorStands $case): array => [$case->saidOnTheScreen()],
            ),
            HowFarTheRemovalReached::class => self::aPairPerCase(
                HowFarTheRemovalReached::cases(),
                static fn(HowFarTheRemovalReached $case): array => [$case->saidOnTheScreen()],
            ),
            WhichRemoval::class => self::aPairPerCase(
                WhichRemoval::cases(),
                static fn(WhichRemoval $case): array => [$case->saidOnTheScreen(), $case->agreedToAs()],
            ),
            WhatSortItIs::class => self::aPairPerCase(
                WhatSortItIs::cases(),
                static fn(WhatSortItIs $case): array => [$case->saidOnTheScreen()],
            ),
            WhereTheInvitationStands::class => self::aPairPerCase(
                WhereTheInvitationStands::cases(),
                static fn(WhereTheInvitationStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhetherTheyCanAsk::class => self::aPairPerCase(
                WhetherTheyCanAsk::cases(),
                static fn(WhetherTheyCanAsk $case): array => [$case->saidOnTheScreen()],
            ),
            WhatBecomesOfUnrated::class => self::aPairPerCase(
                WhatBecomesOfUnrated::cases(),
                static fn(WhatBecomesOfUnrated $case): array => [$case->saidOnTheScreen()],
            ),
            WhatItFaces::class => self::aPairPerCase(
                WhatItFaces::cases(),
                static fn(WhatItFaces $case): array => [$case->saidOnTheScreen()],
            ),
            HowTheDoorWasChosen::class => self::aPairPerCase(
                HowTheDoorWasChosen::cases(),
                static fn(HowTheDoorWasChosen $case): array => [$case->saidOnTheScreen()],
            ),
            WhatIsCopied::class => self::aPairPerCase(
                WhatIsCopied::cases(),
                static fn(WhatIsCopied $case): array => [$case->saidOnTheScreen()],
            ),
            WhereThisCopyStands::class => self::aPairPerCase(
                WhereThisCopyStands::cases(),
                static fn(WhereThisCopyStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhereTheRoomStands::class => self::aPairPerCase(
                WhereTheRoomStands::cases(),
                static fn(WhereTheRoomStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhatAVolumeHolds::class => self::aPairPerCase(
                WhatAVolumeHolds::cases(),
                static fn(WhatAVolumeHolds $case): array => [$case->saidOnTheScreen()],
            ),
            WhatALineIsAbout::class => self::aPairPerCase(
                WhatALineIsAbout::cases(),
                static fn(WhatALineIsAbout $case): array => [$case->saidOnTheScreen()],
            ),
            WhatGettingItBackCosts::class => self::aPairPerCase(
                WhatGettingItBackCosts::cases(),
                static fn(WhatGettingItBackCosts $case): array => [$case->saidOnTheScreen()],
            ),
            WhereADownloadStands::class => self::aPairPerCase(
                WhereADownloadStands::cases(),
                static fn(WhereADownloadStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhatGoingBackDoes::class => self::aPairPerCase(
                WhatGoingBackDoes::cases(),
                static fn(WhatGoingBackDoes $case): array => [$case->saidOnTheScreen()],
            ),
            // Both found by the scan below rather than by hand, which is what the
            // scan is for. `Permission` is also asked by
            // `PermissionsAreExplainedTest`, which checks more than the lines
            // existing — the duplicate costs a few assertions and removes the
            // special case that let the other two through.
            Permission::class => self::aPairPerCase(
                Permission::cases(),
                static fn(Permission $permission): array => [$permission->reason(), $permission->alternative()],
            ),
            WhyNothingWasShared::class => self::aPairPerCase(
                WhyNothingWasShared::cases(),
                static fn(WhyNothingWasShared $why): array => [$why->saidOnTheScreen(), $why->remedy()],
            ),
            // The first run, which is the one sequence whose steps are copy and
            // nothing else — a step with no sentence behind it is a blank frame
            // between two that read, and the sequence is what it breaks.
            TheMenu::class => self::aPairPerCase(
                TheMenu::cases(),
                static fn(TheMenu $item): array => [$item->said()],
            ),
            NotACountOfDays::class => self::aPairPerCase(
                NotACountOfDays::cases(),
                static fn(NotACountOfDays $choice): array => [$choice->said()],
            ),
            LockAfter::class => self::aPairPerCase(
                LockAfter::cases(),
                static fn(LockAfter $after): array => [$after->said()],
            ),
            TheHouseholdsTabs::class => self::aPairPerCase(
                TheHouseholdsTabs::cases(),
                static fn(TheHouseholdsTabs $tab): array => [$tab->said()],
            ),
            TheTabs::class => self::aPairPerCase(
                TheTabs::cases(),
                static fn(TheTabs $tab): array => [$tab->said()],
            ),
            WhoTheSettingsSpeakTo::class => self::aPairPerCase(
                WhoTheSettingsSpeakTo::cases(),
                static fn(WhoTheSettingsSpeakTo $whose): array => [$whose->kept(), $whose->keepFor(), $whose->keptExplained(), $whose->theStacks(), $whose->theirOrder(), $whose->clearing()],
            ),
            WhereInTheMenu::class => self::aPairPerCase(
                WhereInTheMenu::cases(),
                static fn(WhereInTheMenu $group): array => [$group->said()],
            ),
            HowAnInvitedPhoneFindsTheHouse::class => self::aPairPerCase(
                HowAnInvitedPhoneFindsTheHouse::cases(),
                static fn(HowAnInvitedPhoneFindsTheHouse $finds): array => [$finds->said(), $finds->explained()],
            ),
            WhatFindingTheHouseMet::class => self::aPairPerCase(
                WhatFindingTheHouseMet::cases(),
                static fn(WhatFindingTheHouseMet $met): array => [$met->said(), $met->remedy()],
            ),
            WhatStoodInTheWayOfJoining::class => self::aPairPerCase(
                WhatStoodInTheWayOfJoining::cases(),
                static fn(WhatStoodInTheWayOfJoining $stood): array => [$stood->said(), $stood->remedy()],
            ),
            WhereTheFirstRunIs::class => self::aPairPerCase(
                WhereTheFirstRunIs::cases(),
                static fn(WhereTheFirstRunIs $at): array => [$at->said(), $at->explained()],
            ),
            WhoSetIt::class => self::aPairPerCase(
                WhoSetIt::cases(),
                static fn(WhoSetIt $who): array => [$who->ofASetting(), $who->ofACheck(), $who->ofAService()],
            ),
            HowAChannelStands::class => self::aPairPerCase(
                HowAChannelStands::cases(),
                static fn(HowAChannelStands $case): array => [$case->saidOnTheScreen()],
            ),
            HowALinkFormed::class => self::aPairPerCase(
                HowALinkFormed::cases(),
                static fn(HowALinkFormed $case): array => [$case->saidOnTheScreen()],
            ),
            HowAReplayWent::class => self::aPairPerCase(
                HowAReplayWent::cases(),
                static fn(HowAReplayWent $case): array => [$case->saidOnTheScreen()],
            ),
            HowASearchWasTaken::class => self::aPairPerCase(
                HowASearchWasTaken::cases(),
                static fn(HowASearchWasTaken $case): array => [$case->saidOnTheScreen()],
            ),
            WhatAMatchCameTo::class => self::aPairPerCase(
                WhatAMatchCameTo::cases(),
                static fn(WhatAMatchCameTo $case): array => [$case->saidOnTheScreen()],
            ),
            WhereCrossSeedingStands::class => self::aPairPerCase(
                WhereCrossSeedingStands::cases(),
                static fn(WhereCrossSeedingStands $case): array => [$case->saidOnTheScreen()],
            ),
            AFewOfTheCoresSettings::class => self::aPairPerCase(
                AFewOfTheCoresSettings::cases(),
                static fn(AFewOfTheCoresSettings $few): array => [$few->heading(), ...$few->introduced(), $few->none()],
            ),
            WherePlaybackCountingStands::class => self::aPairPerCase(
                WherePlaybackCountingStands::cases(),
                static fn(WherePlaybackCountingStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhereTheMetricsStand::class => self::aPairPerCase(
                WhereTheMetricsStand::cases(),
                static fn(WhereTheMetricsStand $case): array => [$case->saidOnTheScreen(), $case->remedyOnTheScreen()],
            ),
            WhetherATargetAnswers::class => self::aPairPerCase(
                WhetherATargetAnswers::cases(),
                static fn(WhetherATargetAnswers $case): array => [$case->saidOnTheScreen()],
            ),
            WhetherTheServerKeepsPlays::class => self::aPairPerCase(
                WhetherTheServerKeepsPlays::cases(),
                static fn(WhetherTheServerKeepsPlays $case): array => [$case->saidOnTheScreen()],
            ),
            WhereCleanupStands::class => self::aPairPerCase(
                WhereCleanupStands::cases(),
                static fn(WhereCleanupStands $case): array => [$case->saidOnTheScreen()],
            ),
            WhyACandidateWasChosen::class => self::aPairPerCase(
                WhyACandidateWasChosen::cases(),
                static fn(WhyACandidateWasChosen $case): array => [$case->saidOnTheScreen()],
            ),
            WhatRemovingAFileCameTo::class => self::aPairPerCase(
                WhatRemovingAFileCameTo::cases(),
                static fn(WhatRemovingAFileCameTo $case): array => [$case->saidOnTheScreen()],
            ),
            WhereTheAnnouncesStand::class => self::aPairPerCase(
                WhereTheAnnouncesStand::cases(),
                static fn(WhereTheAnnouncesStand $case): array => [$case->saidOnTheScreen()],
            ),
        ];
    }

    /**
     * Every key a set of cases builds, flattened.
     *
     * One helper rather than eight loops, which the complexity gate asked for and
     * which reads better anyway: what differs per enum is *which* keys a case
     * builds, and that is now the only thing written per entry above.
     *
     * @template TCase of UnitEnum
     *
     * @param list<TCase>                $cases
     * @param Closure(TCase): list<string> $keys
     *
     * @return list<string>
     */
    private static function aPairPerCase(array $cases, Closure $keys): array
    {
        return array_merge(...array_map($keys, $cases));
    }
}
