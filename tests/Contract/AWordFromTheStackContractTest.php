<?php

declare(strict_types=1);

use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\Category;
use Modules\Kernel\Api\Conclusion;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowAnImageIsVouchedFor;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowDeliveryStands;
use Modules\Kernel\Api\HowItStands;
use Modules\Kernel\Api\HowItStopped;
use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\HowTheLineWasMeasured;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\KindOfAlertBackEnd;
use Modules\Kernel\Api\KindOfNotification;
use Modules\Kernel\Api\KindOfThingWaitedFor;
use Modules\Kernel\Api\Overall;
use Modules\Kernel\Api\Severity;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\Standing;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatACapDoes;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatADownloadClientSaid;
use Modules\Kernel\Api\WhatALimitCameTo;
use Modules\Kernel\Api\WhatAnAutomationRuns;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatAStepCameTo;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatPausingWasAsked;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhenARecipeRuns;
use Modules\Kernel\Api\WhereItsSourceStands;
use Modules\Kernel\Api\WhereTheLineStands;
use Modules\Kernel\Api\WhereTheMonthStands;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhichWayItWent;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\HowAClientAnswered;
use Modules\Sdk\Internal\HowALiftStood;
use Modules\Sdk\Internal\HowThePluginCatalogueStands;
use Modules\Sdk\Internal\TheWord;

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
