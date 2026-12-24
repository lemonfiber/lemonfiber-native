<?php

declare(strict_types=1);

use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\KindOfRequest;
use Modules\Kernel\Api\KindOfThingWaitedFor;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\Waiting;
use Modules\Kernel\Api\WhatAnAskBecame;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhereAFoundTitleStands;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\HowFarAPlayCame;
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
