<?php

declare(strict_types=1);

use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\Availability;
use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowAKeyIsScoped;
use Modules\Kernel\Api\HowFarAHolderWasReached;
use Modules\Kernel\Api\HowFarSetupGot;
use Modules\Kernel\Api\HowItIsHosted;
use Modules\Kernel\Api\HowItSettled;
use Modules\Kernel\Api\HowItWasReached;
use Modules\Kernel\Api\HowLemonfiberWasInstalled;
use Modules\Kernel\Api\HowTheDoorWasChosen;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\HowTheImportLinked;
use Modules\Kernel\Api\KindOfThingWaitedFor;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WalkthroughStep;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatItFaces;
use Modules\Kernel\Api\WhatKeepsItRunning;
use Modules\Kernel\Api\WhatTheHandoffNeedsNext;
use Modules\Kernel\Api\WhatToDoNext;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhereAKeyStands;
use Modules\Kernel\Api\WhereAMemberStands;
use Modules\Kernel\Api\WhereAPhoneKeyLives;
use Modules\Kernel\Api\WhereAReplacementSettled;
use Modules\Kernel\Api\WhereTheFrontDoorStands;
use Modules\Kernel\Api\WhereTheHandoffStands;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheServiceUserComesFrom;
use Modules\Kernel\Api\WhereTheWalkthroughIs;
use Modules\Kernel\Api\WhereThisCopyStands;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhichScope;
use Modules\Kernel\Api\WhichWalk;
use Modules\Kernel\Api\WhoMadeACredential;
use Modules\Kernel\Api\WhoSetIt;
use Modules\Kernel\Api\WhoSettledIt;
use Modules\Kernel\Api\WhyTheWalkthroughStopped;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\WhichOwner;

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
        'AMembersAct' => [AMembersAct::cases(), AMembersAct::Something, static fn(string $said): ?AWordFromTheStack => AMembersAct::tryFrom($said)],
        'Availability' => [Availability::cases(), Availability::Something, static fn(string $said): ?AWordFromTheStack => Availability::tryFrom($said)],
        'HowAKeyIsScoped' => [HowAKeyIsScoped::cases(), HowAKeyIsScoped::Something, static fn(string $said): ?AWordFromTheStack => HowAKeyIsScoped::tryFrom($said)],
        'HowFarAHolderWasReached' => [HowFarAHolderWasReached::cases(), HowFarAHolderWasReached::Something, static fn(string $said): ?AWordFromTheStack => HowFarAHolderWasReached::tryFrom($said)],
        'HowFarSetupGot' => [HowFarSetupGot::cases(), HowFarSetupGot::Something, static fn(string $said): ?AWordFromTheStack => HowFarSetupGot::tryFrom($said)],
        'HowItIsHosted' => [HowItIsHosted::cases(), HowItIsHosted::Something, static fn(string $said): ?AWordFromTheStack => HowItIsHosted::tryFrom($said)],
        'HowItSettled' => [HowItSettled::cases(), HowItSettled::Something, static fn(string $said): ?AWordFromTheStack => HowItSettled::tryFrom($said)],
        'HowItWasReached' => [HowItWasReached::cases(), HowItWasReached::Something, static fn(string $said): ?AWordFromTheStack => HowItWasReached::tryFrom($said)],
        'HowLemonfiberWasInstalled' => [HowLemonfiberWasInstalled::cases(), HowLemonfiberWasInstalled::Something, static fn(string $said): ?AWordFromTheStack => HowLemonfiberWasInstalled::tryFrom($said)],
        'HowTheDoorWasChosen' => [HowTheDoorWasChosen::cases(), HowTheDoorWasChosen::Something, static fn(string $said): ?AWordFromTheStack => HowTheDoorWasChosen::tryFrom($said)],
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
