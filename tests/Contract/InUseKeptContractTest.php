<?php

declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Modules\Connection\Internal\InUseKept;
use Modules\Connection\Internal\KeptSettings;
use Modules\Connection\Internal\Store\InUseInTheDatabase;
use Modules\Kernel\Api\Code;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\SealedPayload;
use Modules\Kernel\Api\SealedStack;
use Modules\Kernel\Api\Shape;
use Tests\Support\AKeptDatabase;
use Tests\Support\Fakes\InUseKeptInMemory;

// The InUseKept contract, run against the adapter and against the fake.
//
// Every test of the app saying it is in use runs over `InUseKeptInMemory`, so
// what the fake promises is what those tests are written against: one row a
// stack, a later one replacing the earlier, and a row a later build wrote said
// to be one this build cannot read, which a removal still forgets.

/** When a row in these tests was noted. */
const WHEN_THE_APP_IN_USE_WAS_NOTED = 1_790_000_000;

/** The stack the rows are kept for, as the store names it. */
function aStackTheAppInUseIsKeptFor(): SealedStack
{
    return SealedStack::of('a-keyed-hash-of-the-loft');
}

/** Another stack, whose row must never answer for the first's. */
function anotherStackTheAppInUseIsKeptFor(): SealedStack
{
    return SealedStack::of('a-keyed-hash-of-the-shed');
}

/** @return array<string, InUseKept> */
function everyInUseStoreHoldingNothing(): array
{
    return [
        'the adapter' => new InUseInTheDatabase(AKeptDatabase::migrated()),
        'the fake' => InUseKeptInMemory::empty(),
    ];
}

/** What the store found, as one word to compare. */
function whatTheInUseStoreFound(KeptSettings $kept): string
{
    $said = $kept->either(
        found: static fn(SealedPayload $payload, Shape $shape): Code => Code::of(sprintf('%s:%d', $payload->forTheStore(), $shape->value)),
        none: static fn(): Code => Code::of('none'),
    )->shown();

    return $said === 'none' && $kept->holdsSomething() ? 'unreadable' : $said;
}

/** Keep this for a stack, and say when it was noted down, or that it was not. */
function whenTheAppInUseWasNoted(InUseKept $store, SealedStack $stack, string $payload): string
{
    return $store->keep($stack, SealedPayload::of($payload), Shape::One, Instant::atEpochSeconds(WHEN_THE_APP_IN_USE_WAS_NOTED))->either(
        down: static fn(Instant $at): Code => Code::of(sprintf('down:%d', $at->epochSeconds() - WHEN_THE_APP_IN_USE_WAS_NOTED)),
        notKept: static fn(): Code => Code::of('not-kept'),
    )->shown();
}

it('finds nothing where it has kept nothing, and says nothing is there', function (): void {
    foreach (everyInUseStoreHoldingNothing() as $which => $store) {
        expect(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('none', $which)
            ->and($store->found(aStackTheAppInUseIsKeptFor())->holdsSomething())->toBeFalse($which);
    }
});

it('hands back what it kept for a stack, the later in place of the earlier, and nothing for another', function (): void {
    foreach (everyInUseStoreHoldingNothing() as $which => $store) {
        $noted = whenTheAppInUseWasNoted($store, aStackTheAppInUseIsKeptFor(), 'the-first');
        whenTheAppInUseWasNoted($store, aStackTheAppInUseIsKeptFor(), 'the-second');

        expect($noted)->toBe('down:0', $which)
            ->and(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('the-second:1', $which)
            ->and($store->found(aStackTheAppInUseIsKeptFor())->holdsSomething())->toBeTrue($which)
            ->and(whatTheInUseStoreFound($store->found(anotherStackTheAppInUseIsKeptFor())))->toBe('none', $which);
    }
});

it('forgets what it kept for one stack and nothing it kept for another, and then everything', function (): void {
    foreach (everyInUseStoreHoldingNothing() as $which => $store) {
        whenTheAppInUseWasNoted($store, aStackTheAppInUseIsKeptFor(), 'the-loft');
        whenTheAppInUseWasNoted($store, anotherStackTheAppInUseIsKeptFor(), 'the-shed');

        expect($store->forget(aStackTheAppInUseIsKeptFor())->howMany())->toBe(1, $which)
            ->and($store->forget(aStackTheAppInUseIsKeptFor())->howMany())->toBe(0, $which)
            ->and(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('none', $which)
            ->and(whatTheInUseStoreFound($store->found(anotherStackTheAppInUseIsKeptFor())))->toBe('the-shed:1', $which)
            ->and($store->forgetEverything()->howMany())->toBe(1, $which)
            ->and(whatTheInUseStoreFound($store->found(anotherStackTheAppInUseIsKeptFor())))->toBe('none', $which);
    }
});

/** A row for the first stack that a later build wrote, in the adapter's own table. */
function anInUseRowALaterBuildWroteIn(ConnectionInterface $database): void
{
    $database->table('connection_in_use_kept')->insert([
        'stack_hash' => aStackTheAppInUseIsKeptFor()->forTheStore(),
        'shape' => 99,
        'noted_at' => WHEN_THE_APP_IN_USE_WAS_NOTED,
        'payload' => 'written-by-a-later-build',
    ]);
}

it('answers a row a later build wrote as one it cannot read but holds, forgets it, and keeps a new one over it', function (): void {
    $database = AKeptDatabase::migrated();
    anInUseRowALaterBuildWroteIn($database);

    $stores = [
        'the adapter' => new InUseInTheDatabase($database),
        'the fake' => InUseKeptInMemory::empty()->holdsOneALaterBuildWrote(aStackTheAppInUseIsKeptFor()),
    ];

    foreach ($stores as $which => $store) {
        expect(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('unreadable', $which)
            ->and(whatTheInUseStoreFound($store->found(anotherStackTheAppInUseIsKeptFor())))->toBe('none', $which);

        whenTheAppInUseWasNoted($store, aStackTheAppInUseIsKeptFor(), 'written-by-this-build');

        expect(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('written-by-this-build:1', $which);
    }

    anInUseRowALaterBuildWroteIn($database = AKeptDatabase::migrated());

    expect(new InUseInTheDatabase($database)->forget(aStackTheAppInUseIsKeptFor())->howMany())->toBe(1)
        ->and(InUseKeptInMemory::empty()->holdsOneALaterBuildWrote(aStackTheAppInUseIsKeptFor())->forget(aStackTheAppInUseIsKeptFor())->howMany())->toBe(1);
});

it('keeps nothing, finds nothing and forgets nothing where it cannot be reached', function (): void {
    $stores = [
        'the adapter' => new InUseInTheDatabase(AKeptDatabase::empty()),
        'the fake' => InUseKeptInMemory::unreachable(),
    ];

    foreach ($stores as $which => $store) {
        expect(whenTheAppInUseWasNoted($store, aStackTheAppInUseIsKeptFor(), 'sealed'))->toBe('not-kept', $which)
            ->and(whatTheInUseStoreFound($store->found(aStackTheAppInUseIsKeptFor())))->toBe('none', $which)
            ->and($store->forget(aStackTheAppInUseIsKeptFor())->howMany())->toBe(0, $which)
            ->and($store->forgetEverything()->howMany())->toBe(0, $which);
    }
});

it('writes down in its own table when a stack\'s row was last kept', function (): void {
    $database = AKeptDatabase::migrated();
    $store = new InUseInTheDatabase($database);
    $store->keep(aStackTheAppInUseIsKeptFor(), SealedPayload::of('first'), Shape::One, Instant::atEpochSeconds(WHEN_THE_APP_IN_USE_WAS_NOTED));
    $store->keep(aStackTheAppInUseIsKeptFor(), SealedPayload::of('second'), Shape::One, Instant::atEpochSeconds(WHEN_THE_APP_IN_USE_WAS_NOTED + 60));

    expect($database->table('connection_in_use_kept')->where('stack_hash', aStackTheAppInUseIsKeptFor()->forTheStore())->value('noted_at'))->toBe(WHEN_THE_APP_IN_USE_WAS_NOTED + 60);
});
