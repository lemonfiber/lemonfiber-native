<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_diff_key;
use function array_map;
use function expect;
use function implode;
use function it;
use function iterator_to_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\AnInternalCertificate;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheCredentialsHeld;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhoMadeACredential;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Sdk\Api\CredentialsIsUnreadable;
use Modules\Sdk\Api\CredentialsKept;

use function sprintf;
use function str_repeat;

use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;
use Tests\Support\WhoseTheGrantSays;

/**
 * A `credentials` envelope holding whatever the case under test is about.
 *
 * @return Envelope<mixed>
 */
function credentialsSaying(mixed $data): Envelope
{
    return new Envelope(1, 'credentials', $data);
}

/**
 * One credential with nothing optional said.
 *
 * @return array<string, mixed>
 */
function aPlainCredential(): array
{
    return [
        'name' => 'Indexer API key',
        'state' => 'active',
        'origin' => 'operator',
        'consumers' => ['sonarr'],
        'from' => ['origin' => 'bundled'],
        'location' => '/srv/secrets/indexer',
        'setting' => 'indexer.api_key',
    ];
}

/**
 * What the store protects against, as every payload here says it.
 *
 * @return array<string, mixed>
 */
function aPlainProtection(): array
{
    return ['summary' => 'Plain files', 'against' => ['Other accounts'], 'not_against' => ['You']];
}

/**
 * A payload holding these credentials.
 *
 * @param list<mixed>          $held
 * @param array<string, mixed> $protection
 * @return array<string, mixed>
 */
function aPayloadHolding(array $held, array $protection = []): array
{
    return ['rehearsed' => false, 'held' => $held, 'grants' => [], 'protection' => $protection === [] ? aPlainProtection() : $protection];
}

/**
 * Everything a payload says, as lines.
 *
 * @param array<string, mixed> $data
 */
function theCredentialsRead(array $data): string
{
    $held = CredentialsKept::in(credentialsSaying($data));
    $lines = [sprintf(
        '%s|%s|%s',
        $held->protection()->summary(),
        implode(',', iterator_to_array($held->protection()->against(), preserve_keys: false)),
        implode(',', iterator_to_array($held->protection()->notAgainst(), preserve_keys: false)),
    )];

    foreach ($held as $credential) {
        $lines[] = sprintf(
            '%s|%s|%s|%s|%s',
            $credential->name(),
            $credential->state()->value,
            $credential->origin()->value,
            implode(',', iterator_to_array($credential->consumers(), preserve_keys: false)),
            $credential->advisory(),
        );
    }

    return implode("\n", $lines);
}

it('stands in for a stack with a payload the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', ['api_version' => 1, 'kind' => 'credentials', 'data' => aPayloadHolding([aPlainCredential()])]))->toBe([]);
});

it('reads every credential in the stack\'s order, with what uses it and what the store protects against', function (): void {
    $second = [...aPlainCredential(), 'name' => 'Usenet password', 'state' => 'invalid', 'origin' => 'service', 'consumers' => ['sabnzbd', 'nzbget'], 'advisory' => 'Refused on Tuesday'];

    expect(theCredentialsRead(aPayloadHolding([aPlainCredential(), $second])))->toBe(
        "Plain files|Other accounts|You\nIndexer API key|active|operator|sonarr|\nUsenet password|invalid|service|sabnzbd,nzbget|Refused on Tuesday",
    );
});

it('reads a credential nothing uses, and an advisory absent or null as empty', function (): void {
    expect(theCredentialsRead(aPayloadHolding([[...aPlainCredential(), 'consumers' => [], 'advisory' => null]])))->toContain("\nIndexer API key|active|operator||")
        ->and(theCredentialsRead(aPayloadHolding([])))->toBe('Plain files|Other accounts|You');
});

it('reads every state and every origin the contract names', function (string $state, string $origin): void {
    expect(theCredentialsRead(aPayloadHolding([[...aPlainCredential(), 'state' => $state, 'origin' => $origin]])))->toContain(sprintf('|%s|%s|', $state, $origin));
})->with([
    ['absent', 'operator'], ['stale', 'service'], ['rotating', 'lemonfiber'], ['superseded', 'operator'],
]);

it('never reads a value revealed beside the list', function (): void {
    $data = [...aPayloadHolding([aPlainCredential()]), 'revealed' => ['name' => 'Indexer API key', 'value' => 'hunter2-never-drawn', 'warning' => 'Shown once']];

    expect(theCredentialsRead($data))->not->toContain('hunter2-never-drawn');
});

it('refuses a payload with no data', function (): void {
    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying('nothing')))->toThrow(CredentialsIsUnreadable::class, '`data`');
});

it('refuses a list or a store that is missing or not what the contract says', function (mixed $data, string $field): void {
    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying($data)))->toThrow(CredentialsIsUnreadable::class, sprintf('no readable `%s`', $field));
})->with([
    [['protection' => ['summary' => 'Plain files', 'against' => [], 'not_against' => []]], 'held'],
    [['held' => 'none', 'protection' => ['summary' => 'Plain files', 'against' => [], 'not_against' => []]], 'held'],
    [['held' => []], 'protection'],
    [['held' => [], 'protection' => 'files'], 'protection'],
    [['held' => [], 'protection' => ['against' => [], 'not_against' => []]], 'summary'],
    [['held' => [], 'protection' => ['summary' => ' ', 'against' => [], 'not_against' => []]], 'summary'],
    [['held' => [], 'protection' => ['summary' => 7, 'against' => [], 'not_against' => []]], 'summary'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'not_against' => []]], 'against'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'against' => 'all', 'not_against' => []]], 'against'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'against' => [' '], 'not_against' => []]], 'against'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'against' => [7], 'not_against' => []]], 'against'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'against' => []]], 'not_against'],
    [['held' => [], 'protection' => ['summary' => 'Plain files', 'against' => [], 'not_against' => ['']]], 'not_against'],
]);

it('refuses an entry that is not a credential, by its position', function (): void {
    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying(aPayloadHolding([aPlainCredential(), 'a key']))))
        ->toThrow(CredentialsIsUnreadable::class, 'Entry 1 of `held` in the credentials envelope is not a credential');
});

it('refuses a field of a credential that is missing, blank or not what the contract says, by its position', function (string $field, mixed $said): void {
    $broken = $said === 'absent'
        ? array_diff_key(aPlainCredential(), [$field => true])
        : [...aPlainCredential(), $field => $said];

    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying(aPayloadHolding([aPlainCredential(), $broken]))))
        ->toThrow(CredentialsIsUnreadable::class, sprintf('Entry 1 of `held` in the credentials envelope has no readable `%s`', $field));
})->with([
    ['name', 'absent'], ['name', ' '], ['name', 7],
    ['state', 'absent'], ['origin', ''],
    ['consumers', 'absent'], ['consumers', 'sonarr'], ['consumers', [' ']], ['consumers', [7]],
    ['advisory', ' '], ['advisory', false],
]);

it('reads a word it has no word for as one, with the rest of the entry as it came', function (): void {
    $held = iterator_to_array(CredentialsKept::in(credentialsSaying(aPayloadHolding([aPlainCredential(), [...aPlainCredential(), 'state' => 'expired', 'origin' => 'plugin']]))), preserve_keys: false);

    expect($held)->toHaveCount(2)
        ->and($held[1]->state())->toBe(WhereACredentialStands::Something)
        ->and($held[1]->origin())->toBe(WhoMadeACredential::Something)
        ->and($held[1]->name())->toBe('Indexer API key')
        ->and($held[1]->setting())->toBe('indexer.api_key')
        ->and($held[0]->state())->toBe(WhereACredentialStands::Active);
});

/**
 * A grant of the Plex token to Tdarr, as the credentials read lists it.
 *
 * @return array<string, mixed>
 */
function aGrantOnTheCredentialsRead(): array
{
    return ['plugin' => 'tdarr', 'credential' => 'plex.token', 'owner' => 'service', 'of' => 'plex', 'for' => 'library-scan', 'at' => 1_761_321_600, 'state' => 'granted'];
}

/** Every grant a payload lists, as lines. */
function theGrantsRead(mixed $data): string
{
    $lines = [];

    foreach (CredentialsKept::in(credentialsSaying($data))->grants() as $grant) {
        $lines[] = sprintf('%s|%s|%s|%s|%s|%s|%s', $grant->plugin()->named(), $grant->credential(), WhoseTheGrantSays::of($grant), $grant->fills(), $grant->approved()->read(
            read: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
            unreadable: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unsaid'),
        )->said, $grant->state()->value, implode(',', array_map(static fn(ServiceId $service): string => $service->named(), iterator_to_array($grant->asks(), preserve_keys: false))));
    }

    return implode("\n", $lines);
}

/** What a payload answering a change of a grant says of it, as a line. */
function theChangeRead(mixed $data, ChangingAGrant $how = ChangingAGrant::Revoke): string
{
    $change = CredentialsKept::afterAChange(credentialsSaying($data), $how)->change();
    $restarts = [];

    foreach ($change->restarts() as $service) {
        $restarts[] = $service->named();
    }

    return sprintf(
        '%s %s %s %s:%s [%s] %s%s',
        $change->how()->value,
        $change->agreement(),
        $change->wasDone() ? 'done' : 'read',
        $change->grant()->plugin()->named(),
        $change->grant()->credential(),
        implode(',', $restarts),
        $change->unrestarted(),
        $change->leaves()->mayStillHold() ? sprintf(' held, rotate: %s', $change->leaves()->rotate()) : '',
    );
}

/**
 * A revoke as the credentials read answers one, read and not yet done.
 *
 * @return array<string, mixed>
 */
function aRevokeOnTheCredentialsRead(): array
{
    return ['agreement' => 'revoke-1', 'ended' => false, 'grant' => aGrantOnTheCredentialsRead(), 'held' => true, 'restarts' => ['tdarr', 'tdarr-node'], 'rotate' => 'lemonfiber credentials --rotate plex.token'];
}

it('stands in for a stack with grants and a revoke the contract would accept', function (): void {
    $data = [...aPayloadHolding([aPlainCredential()]), 'grants' => [aGrantOnTheCredentialsRead()], 'revoked' => [...aRevokeOnTheCredentialsRead(), 'ended' => true, 'unrestarted' => 'It was stopped']];
    $giving = [...aPayloadHolding([]), 'grants' => [[...aGrantOnTheCredentialsRead(), 'state' => 'waiting', 'asks' => 'tdarr-node']], 'granted' => ['agreement' => 'grant-1', 'given' => false, 'grant' => [...aGrantOnTheCredentialsRead(), 'state' => 'waiting'], 'restarts' => ['tdarr']]];

    expect(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', ['api_version' => 1, 'kind' => 'credentials', 'data' => $data]))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', ['api_version' => 1, 'kind' => 'credentials', 'data' => $giving]))->toBe([]);
});

it('reads every grant with the plugin, the credential, whose it is, what it fills, when it was approved, how it stands and who asks it', function (): void {
    $absent = array_diff_key([...aGrantOnTheCredentialsRead(), 'plugin' => 'unpackerr', 'state' => 'waiting', 'asks' => 'unpackerr-worker'], ['at' => true]);

    expect(theGrantsRead([...aPayloadHolding([]), 'grants' => [aGrantOnTheCredentialsRead(), $absent, [...aGrantOnTheCredentialsRead(), 'asks' => null]]]))->toBe(
        "tdarr|plex.token|plex|library-scan|1761321600|granted|\nunpackerr|plex.token|plex|library-scan|unsaid|waiting|unpackerr-worker\ntdarr|plex.token|plex|library-scan|1761321600|granted|",
    )->and(theGrantsRead(aPayloadHolding([])))->toBe('');
});

it('reads what ending a grant would do, and what it came to with why its services did not restart and what it leaves', function (): void {
    $read = aRevokeOnTheCredentialsRead();

    expect(theChangeRead([...aPayloadHolding([]), 'revoked' => $read]))->toBe('credentials-revoke revoke-1 read tdarr:plex.token [tdarr,tdarr-node]  held, rotate: lemonfiber credentials --rotate plex.token')
        ->and(theChangeRead([...aPayloadHolding([]), 'revoked' => [...$read, 'ended' => true, 'unrestarted' => 'It was stopped', 'held' => false]]))->toBe('credentials-revoke revoke-1 done tdarr:plex.token [tdarr,tdarr-node] It was stopped')
        ->and(theChangeRead([...aPayloadHolding([]), 'revoked' => [...$read, 'ended' => true, 'unrestarted' => null]]))->toBe('credentials-revoke revoke-1 done tdarr:plex.token [tdarr,tdarr-node]  held, rotate: lemonfiber credentials --rotate plex.token')
        ->and(theGrantsRead([...aPayloadHolding([]), 'revoked' => $read]))->toBe('');
});

it('reads what giving a waiting grant would do, and what it came to, leaving nothing behind', function (): void {
    $read = ['agreement' => 'grant-1', 'given' => false, 'grant' => [...aGrantOnTheCredentialsRead(), 'state' => 'waiting'], 'restarts' => ['tdarr']];

    expect(theChangeRead([...aPayloadHolding([]), 'granted' => $read], ChangingAGrant::Give))->toBe('credentials-grant grant-1 read tdarr:plex.token [tdarr] ')
        ->and(theChangeRead([...aPayloadHolding([]), 'granted' => [...$read, 'given' => true, 'unrestarted' => 'It was stopped']], ChangingAGrant::Give))->toBe('credentials-grant grant-1 done tdarr:plex.token [tdarr] It was stopped')
        ->and(fn(): WhatAGrantChangeCameTo => CredentialsKept::afterAChange(credentialsSaying([...aPayloadHolding([]), 'granted' => [...$read, 'given' => 'yes']]), ChangingAGrant::Give))
        ->toThrow(CredentialsIsUnreadable::class, 'no readable `given`')
        ->and(fn(): WhatAGrantChangeCameTo => CredentialsKept::afterAChange(credentialsSaying([...aPayloadHolding([]), 'revoked' => aRevokeOnTheCredentialsRead()]), ChangingAGrant::Give))
        ->toThrow(CredentialsIsUnreadable::class, 'no readable `granted`');
});

it('refuses grants or a revoke that are missing or not what the contract says', function (array $data, string $said): void {
    expect(fn(): WhatAGrantChangeCameTo => CredentialsKept::afterAChange(credentialsSaying([...aPayloadHolding([]), 'revoked' => [...aRevokeOnTheCredentialsRead(), 'agreement' => 'r', 'restarts' => []], ...$data]), ChangingAGrant::Revoke))->toThrow(CredentialsIsUnreadable::class, $said);
})->with([
    'no grants' => [['grants' => null], 'no readable `grants`'],
    'grants not a list' => [['grants' => 'none'], 'no readable `grants`'],
    'a grant approved at a moment written as text' => [['grants' => [[...aGrantOnTheCredentialsRead(), 'at' => 'yesterday']]], 'no readable `at`'],
    'a grant not a grant' => [['grants' => ['plex.token']], 'Entry 0 of `grants` in the credentials envelope has no readable `plugin`'],
    'a grant to nobody' => [['grants' => [[...aGrantOnTheCredentialsRead(), 'plugin' => ' ']]], 'Entry 0 of `grants` in the credentials envelope has no readable `plugin`'],
    'a grant of nothing' => [['grants' => [aGrantOnTheCredentialsRead(), [...aGrantOnTheCredentialsRead(), 'credential' => '']]], 'Entry 1 of `grants` in the credentials envelope has no readable `credential`'],
    'a grant of nobody\'s' => [['grants' => [array_diff_key(aGrantOnTheCredentialsRead(), ['of' => true])]], 'no readable `of`'],
    'a grant of the operator\'s own naming a service' => [['grants' => [[...aGrantOnTheCredentialsRead(), 'owner' => 'operator']]], 'no readable `of`'],
    'a grant for nothing' => [['grants' => [[...aGrantOnTheCredentialsRead(), 'for' => 7]]], 'no readable `for`'],
    'a grant standing nowhere said' => [['grants' => [array_diff_key(aGrantOnTheCredentialsRead(), ['state' => true])]], 'no readable `state`'],
    'a grant asked by a blank' => [['grants' => [[...aGrantOnTheCredentialsRead(), 'asks' => ' ']]], 'no readable `asks`'],
    'no revoke' => [['revoked' => null], 'no readable `revoked`'],
    'a revoke not a revoke' => [['revoked' => 'yes'], 'no readable `revoked`'],
    'a revoke with no name' => [['revoked' => array_diff_key(aRevokeOnTheCredentialsRead(), ['agreement' => true])], 'no readable `agreement`'],
    'a revoke not saying whether it ended' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'ended' => 'no']], 'no readable `ended`'],
    'a revoke of no grant' => [['revoked' => array_diff_key(aRevokeOnTheCredentialsRead(), ['grant' => true])], 'The credentials envelope has no readable `grant`.'],
    'a revoke of a grant that is not one' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'grant' => 'plex.token']], 'The credentials envelope has no readable `grant`.'],
    'a revoke of a grant to nobody' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'grant' => [...aGrantOnTheCredentialsRead(), 'plugin' => ' ']]], '`grant` in the credentials envelope has no readable `plugin`.'],
    'a revoke restarting nothing said' => [['revoked' => array_diff_key(aRevokeOnTheCredentialsRead(), ['restarts' => true])], 'no readable `restarts`'],
    'a revoke restarting a blank' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'restarts' => [' ']]], 'no readable `restarts`'],
    'a revoke with an unreadable why' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'ended' => true, 'unrestarted' => 7]], 'no readable `unrestarted`'],
    'a revoke not saying whether a copy is held' => [['revoked' => array_diff_key(aRevokeOnTheCredentialsRead(), ['held' => true])], 'no readable `held`'],
    'a revoke naming no rotate' => [['revoked' => [...aRevokeOnTheCredentialsRead(), 'rotate' => 7]], 'no readable `rotate`'],
]);

/**
 * The media server's internal certificate as the credentials read lists it, with this SHA-256.
 *
 * @return array<string, mixed>
 */
function theInternalCertificateWith(mixed $fingerprint): array
{
    return [...aPlainCredential(), 'name' => 'Media server internal certificate', 'origin' => 'lemonfiber', 'setting' => AnInternalCertificate::SETTING, 'fingerprint' => $fingerprint];
}

/** The certificate in force each credential a payload holds carries, by setting, as lines. */
function theCertificatesEachCarries(mixed $data): string
{
    $lines = [];

    foreach (CredentialsKept::in(credentialsSaying($data)) as $credential) {
        $lines[] = sprintf('%s:%s', $credential->setting(), $credential->certificateInForce()->wasSaid() ? $credential->certificateInForce()->atAGlance() : '-');
    }

    return implode("\n", $lines);
}

it('reads the internal certificate in force by its SHA-256, and no other credential\'s likeness', function (): void {
    $digest = str_repeat('a', 64);
    $another = [...aPlainCredential(), 'fingerprint' => str_repeat('f', 64)];

    expect(theCertificatesEachCarries(aPayloadHolding([theInternalCertificateWith($digest), $another])))
        ->toBe(sprintf("internal-certificate:%s\nindexer.api_key:-", AnInternalCertificate::of($digest)->atAGlance()->shown()))
        ->and(theCertificatesEachCarries(aPayloadHolding([theInternalCertificateWith(null)])))->toBe('internal-certificate:-')
        ->and(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', ['api_version' => 1, 'kind' => 'credentials', 'data' => aPayloadHolding([theInternalCertificateWith($digest)])]))->toBe([]);
});

it('refuses an internal certificate whose SHA-256 is not one, by its position', function (mixed $said): void {
    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying(aPayloadHolding([aPlainCredential(), theInternalCertificateWith($said)]))))
        ->toThrow(CredentialsIsUnreadable::class, 'Entry 1 of `held` in the credentials envelope gives the internal certificate a `fingerprint` that is not a SHA-256');
})->with([
    'too short' => ['ab12'],
    'not hexadecimal' => [str_repeat('z', 64)],
]);

it('refuses an internal certificate whose SHA-256 is not text, by its position', function (): void {
    expect(fn(): TheCredentialsHeld => CredentialsKept::in(credentialsSaying(aPayloadHolding([theInternalCertificateWith(7)]))))
        ->toThrow(CredentialsIsUnreadable::class, 'Entry 0 of `held` in the credentials envelope has no readable `fingerprint`');
});

it('reads a grant of the operator\'s own credential as theirs, granted or waiting, and stands in for one the contract would accept', function (): void {
    $yours = ['plugin' => 'tdarr', 'credential' => 'USENET_PASS', 'owner' => 'operator', 'for' => 'usenet', 'state' => 'waiting', 'asks' => 'tdarr-node'];
    $data = [...aPayloadHolding([]), 'grants' => [$yours, [...$yours, 'of' => null, 'state' => 'granted', 'at' => 1_761_321_600]]];

    expect(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', ['api_version' => 1, 'kind' => 'credentials', 'data' => $data]))->toBe([])
        ->and(theGrantsRead($data))->toBe("tdarr|USENET_PASS|the operator|usenet|unsaid|waiting|tdarr-node\ntdarr|USENET_PASS|the operator|usenet|1761321600|granted|tdarr-node");
});

it('reads a grant whose owner or standing this app has no word for as something, which cannot be approved', function (): void {
    $household = [...aPayloadHolding([]), 'grants' => [[...aGrantOnTheCredentialsRead(), 'owner' => 'household']]];
    $alone = [...aPayloadHolding([]), 'grants' => [array_diff_key([...aGrantOnTheCredentialsRead(), 'owner' => 'household'], ['of' => true])]];
    $pending = [...aPayloadHolding([]), 'grants' => [[...aGrantOnTheCredentialsRead(), 'state' => 'pending']]];

    expect(theGrantsRead($household))->toBe('tdarr|plex.token|plex|library-scan|1761321600|granted|')
        ->and(theGrantsRead($alone))->toBe('tdarr|plex.token||library-scan|1761321600|granted|')
        ->and(theGrantsRead($pending))->toBe('tdarr|plex.token|plex|library-scan|1761321600|something|')
        ->and([...CredentialsKept::in(credentialsSaying($household))->grants()][0]->whose())->toBe(WhoseCredentialItIs::Something)
        ->and([...CredentialsKept::in(credentialsSaying($household))->grants()][0]->isOffered())->toBeFalse()
        ->and([...CredentialsKept::in(credentialsSaying($pending))->grants()][0]->isOffered())->toBeFalse()
        ->and([...CredentialsKept::in(credentialsSaying([...aPayloadHolding([]), 'grants' => [aGrantOnTheCredentialsRead()]]))->grants()][0]->isOffered())->toBeTrue();
});
