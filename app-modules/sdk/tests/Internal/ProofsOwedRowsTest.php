<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function array_map;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AProofOwed;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Internal\ProofsOwedRows;

use function sprintf;

/**
 * One declared proof as `request_proofs` or `run_proofs` carries it, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function aDeclaredProofOnTheWire(array $changed = []): array
{
    return [...['proof' => 'answers', 'title' => 'The API answers its key', 'why' => 'Nothing works without it', 'service' => 'tdarr', 'request' => [], 'expect' => []], ...$changed];
}

/**
 * Each proof owed, read as its id, title and service.
 *
 * @param array<mixed> $row
 *
 * @return list<string>
 */
function theProofsOwedRead(array $row): array
{
    return array_map(
        static fn(AProofOwed $proof): string => sprintf('%s [%s] of [%s]', $proof->proof(), $proof->title(), $proof->service()),
        iterator_to_array(ProofsOwedRows::of($row), preserve_keys: false),
    );
}

it('reads each proof owed by the title and service the proof that declares it gives, from either list', function (): void {
    expect(theProofsOwedRead([
        'owed' => ['runs', 'answers'],
        'request_proofs' => [aDeclaredProofOnTheWire(), aDeclaredProofOnTheWire(['proof' => 'unowed', 'title' => 'Never owed'])],
        'run_proofs' => [aDeclaredProofOnTheWire(['proof' => 'runs', 'title' => 'Its program starts', 'service' => 'tdarr-node', 'request' => null, 'run' => []])],
    ]))->toBe([
        'runs [Its program starts] of [tdarr-node]',
        'answers [The API answers its key] of [tdarr]',
    ]);
});

it('keeps a proof owed by its id alone where no declared proof carries it', function (): void {
    expect(theProofsOwedRead(['owed' => ['contract']]))->toBe(['contract [] of []'])
        ->and(theProofsOwedRead(['owed' => ['contract'], 'request_proofs' => [aDeclaredProofOnTheWire()], 'run_proofs' => []]))->toBe(['contract [] of []']);
});

it('reads none where a record owes nothing', function (): void {
    expect(theProofsOwedRead(['plugin' => 'tdarr', 'request_proofs' => [aDeclaredProofOnTheWire()]]))->toBe([])
        ->and(theProofsOwedRead(['owed' => []]))->toBe([]);
});

it('refuses what is owed or declared where it is not what the contract says', function (array $row): void {
    expect(static fn(): array => theProofsOwedRead($row))->toThrow(PluginsAreUnreadable::class);
})->with([
    'owed not a list' => [['owed' => 'answers']],
    'an owed id that is not text' => [['owed' => [7]]],
    'an owed id that is blank' => [['owed' => ['']]],
    'request proofs not a list' => [['owed' => ['answers'], 'request_proofs' => 'answers']],
    'run proofs not a list' => [['owed' => ['answers'], 'run_proofs' => 'answers']],
    'a declared proof not a row' => [['owed' => ['answers'], 'request_proofs' => ['answers']]],
    'a declared proof with no id' => [['owed' => ['answers'], 'request_proofs' => [aDeclaredProofOnTheWire(['proof' => null])]]],
    'a declared proof with no title' => [['owed' => ['answers'], 'run_proofs' => [aDeclaredProofOnTheWire(['title' => ''])]]],
    'a declared proof with no service' => [['owed' => ['answers'], 'request_proofs' => [aDeclaredProofOnTheWire(['service' => null])]]],
]);
