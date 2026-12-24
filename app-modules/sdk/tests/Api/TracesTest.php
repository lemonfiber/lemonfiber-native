<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_diff_key;
use function expect;
use function implode;
use function it;
use function iterator_to_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\ASeriesCounted;
use Modules\Kernel\Api\TheTraceSaysNothing;
use Modules\Kernel\Api\WhatTheTraceFound;
use Modules\Kernel\Api\WhereItGotTo;
use Modules\Sdk\Api\TraceIsUnreadable;
use Modules\Sdk\Api\Traces;

use function sprintf;

use Tests\Support\TheWordCarriedOut;
use Tests\Support\TracesToFollow;
use Tests\Support\WhatTheContractAccepts;
use Tests\Support\WhatTheTimestampNamed;

/**
 * A `trace` envelope holding whatever the case under test is about.
 *
 * @return Envelope<mixed>
 */
function traceSaying(mixed $data): Envelope
{
    return new Envelope(1, 'trace', $data);
}

/**
 * The series a stack sends, as data.
 *
 * @return array<string, mixed>
 */
function aTracedSeries(): array
{
    return TracesToFollow::theSeriesAsAStackSendsIt();
}

/**
 * Whether it was followed, how sure, how far, and how much is here, as one line.
 *
 * @param array<string, mixed> $data
 */
function theTraceRead(array $data): string
{
    return Traces::in(traceSaying($data))->either(
        nothingAskedFor: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing asked for'),
        followed: static fn(WhatTheTraceFound $found): TheWordCarriedOut => new TheWordCarriedOut(sprintf(
            '%s|%s|%s|%d stages|%d moments|%d disagreements|%s',
            $found->sure()->value,
            $found->got()->furthest()->value,
            $found->got()->stall(),
            $found->got()->stages()->count(),
            $found->history()->count(),
            $found->disagreements()->count(),
            $found->here()->either(
                whole: static fn(): TheWordCarriedOut => new TheWordCarriedOut('whole'),
                inParts: static fn(ASeriesCounted $series): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%d/%d in %d seasons', $series->have(), $series->wanted(), $series->seasons()->count())),
            )->said,
        )),
        notKnown: static fn(string $stall): TheWordCarriedOut => new TheWordCarriedOut(sprintf('not known|%s', $stall)),
    )->said;
}

it('stands in for a stack with a payload the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('TraceEnvelope', TracesToFollow::whatAStackSaysOfTheSeries()))->toBe([]);
});

it('reads a followed series with everything it carries', function (): void {
    expect(theTraceRead(aTracedSeries()))->toBe('uncertain|downloading|No peers have been seen for two days|3 stages|3 moments|1 disagreements|8/10 in 2 seasons')
        ->and(Traces::in(traceSaying(aTracedSeries()))->item())->toBe('Severance');
});

it('reads a film as a whole item, and a trace with no stall as nothing stopping it', function (): void {
    expect(theTraceRead([...aTracedSeries(), 'coverage' => null, 'stall' => null]))->toBe('uncertain|downloading||3 stages|3 moments|1 disagreements|whole')
        ->and(theTraceRead(array_diff_key(aTracedSeries(), ['coverage' => true, 'stall' => true])))->toBe('uncertain|downloading||3 stages|3 moments|1 disagreements|whole');
});

it('reads when each stage and moment happened, and no moment where the stack gave none', function (): void {
    $data = [...aTracedSeries(), 'history' => [['outcome' => 'grabbed', 'at' => 1_789_808_400], ['outcome' => 'grabbed'], ['outcome' => 'grabbed', 'at' => 0]]];
    $times = Traces::in(traceSaying($data))->either(
        nothingAskedFor: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing asked for'),
        followed: static function (WhatTheTraceFound $found): TheWordCarriedOut {
            $said = [];

            foreach ($found->got()->stages() as $stage) {
                $said[] = sprintf('%s@%s', $stage->stage()->value, WhatTheTimestampNamed::in($stage->at())->seconds ?? '-');
            }

            foreach ($found->history() as $moment) {
                $said[] = sprintf('%s@%s', $moment->happened()->value, WhatTheTimestampNamed::in($moment->at())->seconds ?? '-');
            }

            return new TheWordCarriedOut(implode(' ', $said));
        },
        notKnown: static fn(): TheWordCarriedOut => new TheWordCarriedOut('not known'),
    )->said;

    expect($times)->toBe('monitored@- grabbed@1789898400 downloading@1789898460 grabbed@1789808400 grabbed@- grabbed@-');
});

it('reads a trace nothing matched as nobody asking for it, whatever else it carries', function (): void {
    expect(theTraceRead([...aTracedSeries(), 'matched' => false]))->toBe('nothing asked for')
        ->and(theTraceRead(['item' => 'Severance', 'matched' => false]))->toBe('nothing asked for');
});

it('reads a trace nothing matched while a curator could not be read as not known, with the stall the stack gives and never as not monitored', function (): void {
    $data = [...aTracedSeries(), 'matched' => false, 'furthest' => 'not-monitored', 'stall' => 'Not every library could be read', 'untraced' => ['Lidarr', 'Radarr']];

    expect(theTraceRead($data))->toBe('not known|Not every library could be read')
        ->and(iterator_to_array(Traces::in(traceSaying($data))->untraced(), preserve_keys: true))->toBe(['Lidarr', 'Radarr'])
        ->and(theTraceRead(['item' => 'Severance', 'matched' => false, 'untraced' => ['Lidarr']]))->toBe('not known|')
        ->and(theTraceRead(['item' => 'Severance', 'matched' => false, 'untraced' => []]))->toBe('nothing asked for');
});

it('reads each curator a followed trace could not be read through, and none where it names none', function (): void {
    expect(iterator_to_array(Traces::in(traceSaying([...aTracedSeries(), 'untraced' => ['Lidarr']]))->untraced(), preserve_keys: true))->toBe(['Lidarr'])
        ->and(theTraceRead([...aTracedSeries(), 'untraced' => ['Lidarr']]))->toBe(theTraceRead(aTracedSeries()))
        ->and(Traces::in(traceSaying(aTracedSeries()))->untraced())->toHaveCount(0);
});

it('refuses a curator it could not read that is not named', function (mixed $untraced): void {
    expect(fn(): string => theTraceRead([...aTracedSeries(), 'matched' => false, 'untraced' => $untraced]))->toThrow(TraceIsUnreadable::class, 'no readable `untraced`');
})->with([
    'not a list' => [['a' => 'Lidarr']],
    'a name that is not text' => [[7]],
    'a blank name' => [[' ']],
    'nothing at all' => [null],
]);

it('refuses a payload that is not a table', function (): void {
    expect(fn(): WhereItGotTo => Traces::in(traceSaying('nothing')))->toThrow(TraceIsUnreadable::class, '`data`');
});

it('refuses a field that is missing or not what the contract says, naming it', function (string $field, mixed $said): void {
    $data = $said === 'absent' ? array_diff_key(aTracedSeries(), [$field => true]) : [...aTracedSeries(), $field => $said];

    expect(fn(): string => theTraceRead($data))->toThrow(TraceIsUnreadable::class, sprintf('no readable `%s`', $field));
})->with([
    ['item', 'absent'], ['item', ' '], ['matched', 'yes'], ['confidence', 7],
    ['furthest', 'absent'], ['stages', 'absent'], ['stages', ['a' => []]], ['history', 'none'],
    ['findings', [7]], ['stall', ' '], ['coverage', 'all of it'], ['confidence', ' '],
]);

it('reads a word this app has no word for as something, with the rest of the trace as it came', function (string $field, string $said, string $read): void {
    expect(theTraceRead([...aTracedSeries(), $field => $said]))->toBe($read);
})->with([
    ['confidence', 'likely', 'something|downloading|No peers have been seen for two days|3 stages|3 moments|1 disagreements|8/10 in 2 seasons'],
    ['furthest', 'lost', 'uncertain|something|No peers have been seen for two days|3 stages|3 moments|1 disagreements|8/10 in 2 seasons'],
]);

it('reads a stage reached and a moment in its history in a word this app has no word for as something, beside the rest', function (): void {
    $read = Traces::in(traceSaying([
        ...aTracedSeries(),
        'stages' => [['stage' => 'teleported', 'service' => 'sonarr', 'at' => 1_789_776_000], ['stage' => 'grabbed', 'service' => 'sonarr', 'at' => null]],
        'history' => [['outcome' => 'lost', 'at' => 1_789_776_000], ['outcome' => 'grabbed', 'at' => 1_789_776_000]],
    ]))->either(
        nothingAskedFor: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing asked for'),
        followed: static function (WhatTheTraceFound $found): TheWordCarriedOut {
            $said = [];

            foreach ($found->got()->stages() as $reached) {
                $said[] = sprintf('%s at %s', $reached->service()->named(), $reached->stage()->value);
            }

            foreach ($found->history() as $moment) {
                $said[] = $moment->happened()->value;
            }

            return new TheWordCarriedOut(implode(', ', $said));
        },
        notKnown: static fn(): TheWordCarriedOut => new TheWordCarriedOut('not known'),
    )->said;

    expect($read)->toBe('sonarr at something, sonarr at grabbed, something, grabbed');
});

it('refuses a stage, a moment, a season or an episode that is not one', function (string $field, mixed $said, string $named): void {
    expect(fn(): string => theTraceRead([...aTracedSeries(), $field => $said]))->toThrow(TraceIsUnreadable::class, sprintf('`%s`', $named));
})->with([
    'a stage that is not a table' => ['stages', ['monitored'], 'stages'],
    'a stage with no service' => ['stages', [['stage' => 'grabbed', 'at' => null]], 'service'],
    'a stage with a time written as text' => ['stages', [['stage' => 'grabbed', 'service' => 'sonarr', 'at' => '1789776000']], 'at'],
    'a moment with no outcome' => ['history', [['at' => 1_789_776_000]], 'outcome'],
    'a moment with a time written as text' => ['history', [['outcome' => 'grabbed', 'at' => '2026-09-19T00:00:00Z']], 'at'],
    'a season that is not a table' => ['coverage', ['have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'seasons' => [1]], 'seasons'],
    'a season with no count' => ['coverage', ['have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'seasons' => [['season' => 1, 'wanted' => 1, 'unmonitored' => 0, 'outstanding' => []]]], 'have'],
    'an episode that is not a table' => ['coverage', ['have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'seasons' => [['season' => 1, 'have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'outstanding' => ['E1']]]], 'outstanding'],
    'an episode with no title' => ['coverage', ['have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'seasons' => [['season' => 1, 'have' => 0, 'wanted' => 1, 'unmonitored' => 0, 'outstanding' => [['season' => 1, 'number' => 1, 'title' => '', 'stage' => 'searching']]]]], 'title'],
    'coverage with no wanted' => ['coverage', ['have' => 0, 'unmonitored' => 0, 'seasons' => []], 'wanted'],
]);

it('refuses what cannot be, keeping the kernel refusal underneath', function (): void {
    try {
        theTraceRead([...aTracedSeries(), 'coverage' => ['have' => 11, 'wanted' => 10, 'unmonitored' => 0, 'seasons' => []]]);
        $underneath = null;
    } catch (TraceIsUnreadable $why) {
        $underneath = $why->getPrevious();
    }

    expect($underneath)->toBeInstanceOf(TheTraceSaysNothing::class);
});
