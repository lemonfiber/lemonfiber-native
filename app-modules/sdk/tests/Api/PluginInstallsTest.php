<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_diff_key;
use function array_map;

use Closure;

use function expect;
use function implode;
use function is_array;
use function it;
use function iterator_to_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\AnAnswerOutOfContract;
use Modules\Kernel\Api\AnUpdate;
use Modules\Kernel\Api\APlugin;
use Modules\Kernel\Api\APluginInstall;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhereItsSourceStands;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Sdk\Api\PluginInstalls;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\UndoIsUnreadable;

use function sprintf;

use Tests\Support\APluginAsItArrives;
use Tests\Support\AStepLeftUnsettled;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhoseTheGrantSays;
use Tests\Support\YoursOnAPlugin;

/**
 * A `plugins` envelope holding whatever the case under test is about.
 *
 * `plugins` is stood in for and not judged: each case spoils one field the
 * contract fixes, to show the reader refuses it, and the payloads a stack
 * does send are judged in `ExtendingTheStackContractTest`.
 *
 * @return Envelope<mixed>
 */
function pluginsSaying(mixed $data): Envelope
{
    return new Envelope(1, 'plugins', $data);
}

/**
 * The answer about Tdarr's install, with one change made to it.
 *
 * @param Closure(array<mixed>): array<mixed> $change
 *
 * @return Envelope<mixed>
 */
function anInstallAnswerWith(Closure $change): Envelope
{
    $answer = APluginAsItArrives::theAnswer(APluginAsItArrives::aReadingOnTheWire(), APluginAsItArrives::AGREEMENT);
    $data = $answer['data'];

    return pluginsSaying($change(is_array($data) ? $data : []));
}

/**
 * The install itself, with one change made to it.
 *
 * @param Closure(array<mixed>): array<mixed> $change
 *
 * @return Closure(array<mixed>): array<mixed>
 */
function theInstallWith(Closure $change): Closure
{
    return static function (array $data) use ($change): array {
        $install = $data['install'];
        $data['install'] = $change(is_array($install) ? $install : []);

        return $data;
    };
}

/**
 * The plugin the install would settle, with one change made to it.
 *
 * @param Closure(array<mixed>): array<mixed> $change
 *
 * @return Closure(array<mixed>): array<mixed>
 */
function thePluginWith(Closure $change): Closure
{
    return theInstallWith(static function (array $install) use ($change): array {
        $would = $install['would'];
        $install['would'] = $change(is_array($would) ? $would : []);

        return $install;
    });
}

/** How each proof of an install came out, as one line. */
function howTheProofsCameOut(ThePlugins $plugins): string
{
    return $plugins->either(
        listed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
        install: static function (APluginInstall $install): TheWordCarriedOut {
            $said = [];

            foreach ($install->proofs() as $proof) {
                $lines = [];

                foreach ($proof->cameTo()->said() as $line) {
                    $lines[] = $line;
                }

                $said[] = sprintf('%s %s', $proof->cameTo()->says()->value, implode(',', $lines));
            }

            return new TheWordCarriedOut(implode('|', $said));
        },
        update: static fn(): TheWordCarriedOut => new TheWordCarriedOut('an update'),
        removal: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a removal'),
        proof: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a proof'),
        run: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a run'),
    )->said;
}

it('reads a proof answered as unproven with its reason, and one failing only as its plugin declared', function (): void {
    $withVerdict = static fn(array $cameTo): Envelope => anInstallAnswerWith(theInstallWith(static function (array $install) use ($cameTo): array {
        $install['proofs'] = [['proof' => 'answers', 'establishes' => 'It answers', 'asks' => 'GET /', 'why' => 'So', 'came_to' => $cameTo]];

        return $install;
    }));

    expect(howTheProofsCameOut(PluginInstalls::in($withVerdict(['outcome' => 'unproven', 'why' => 'The service did not settle']))))->toBe('unproven The service did not settle')
        ->and(howTheProofsCameOut(PluginInstalls::in($withVerdict(['outcome' => 'failing-as-declared', 'declared' => [['constraint' => 'status', 'fixture' => 'a', 'held' => '502', 'reason' => 'Recorded against an old release']]]))))
        ->toBe('failing-as-declared Recorded against an old release')
        ->and(howTheProofsCameOut(PluginInstalls::in($withVerdict(['outcome' => 'open', 'why' => 'Nobody entered the claim code']))))->toBe('open Nobody entered the claim code')
        ->and(WhatAProofSays::FailingAsDeclared->value)->toBe('failing-as-declared');
});

it('reads every way a source can stand', function (): void {
    foreach (['reachable' => [], 'unasked' => ['why' => 'Set not to ask']] as $word => $more) {
        $answer = APluginAsItArrives::theAnswer(null);
        $data = $answer['data'];
        $data = is_array($data) ? $data : [];
        $data['sources'] = [['plugin' => 'tdarr', 'from' => 'tdarr', 'standing' => ['standing' => $word, ...$more]]];
        $plugins = PluginInstalls::in(pluginsSaying($data));

        expect($plugins->sourceOf(APluginAsItArrives::held())->standing())->toBe(WhereItsSourceStands::from($word));
    }
});

it('reads each answer out of contract against the plugin whose adapter gave it, and a listing carrying none as none', function (): void {
    $plugins = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(null)['data']));
    $answers = array_map(
        static fn(AnAnswerOutOfContract $answer): string => sprintf('%s %s %s', $answer->capability(), $answer->operation(), $answer->why()),
        iterator_to_array($plugins->answersOutOfContractOf(APluginAsItArrives::held()), preserve_keys: false),
    );
    $data = APluginAsItArrives::theAnswer(null)['data'];
    $data = is_array($data) ? $data : [];
    unset($data['nonconforming']);

    expect($answers)->toBe(['transcoding queue It answered with a field its contract does not have'])
        ->and(iterator_to_array(PluginInstalls::in(pluginsSaying($data))->answersOutOfContractOf(APluginAsItArrives::held()), preserve_keys: false))->toBe([]);
});

it('reads each service taking a privileged shape with what it is granted and given', function (): void {
    $guarded = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(APluginAsItArrives::aGuardedReadingOnTheWire(), APluginAsItArrives::AGREEMENT)['data']));

    expect($guarded)->toEqual(APluginAsItArrives::theGuardedReading());
});

it('refuses an install that leaves out what it asks apart from its offer', function (string $field): void {
    $without = anInstallAnswerWith(theInstallWith(static fn(array $install): array => array_diff_key($install, [$field => true])));

    expect(static fn(): ThePlugins => PluginInstalls::in($without))->toThrow(PluginsAreUnreadable::class, sprintf('`%s`', $field));
})->with(['taking', 'sharing', 'granting', 'standing_by']);

it('reads each adapter writing the files of the service it fronts', function (): void {
    $sharing = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(APluginAsItArrives::aSharingReadingOnTheWire(), APluginAsItArrives::AGREEMENT)['data']));

    expect($sharing)->toEqual(APluginAsItArrives::theSharingReading());
});

it('reads a want of a kind this app has no word for as something, with everything else an install would leave held back', function (): void {
    $wire = [...APluginAsItArrives::aReadingOnTheWire(), 'waiting' => [['service' => 'tdarr', 'wants' => [['kind' => 'from-a-newer-stack', 'service' => 'tdarr-server'], ['kind' => 'secret', 'secret' => 'tdarr.key']]]]];
    $held = TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('tdarr'), WhatAServiceWaitsFor::something(), WhatAServiceWaitsFor::aSecret('tdarr.key')));

    expect(PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer($wire, APluginAsItArrives::AGREEMENT)['data'])))->toEqual(APluginAsItArrives::theWaitingReading($held));
});

it('reads a service waiting on the service of its plugin it runs beside, by that service\'s name', function (): void {
    $wire = [...APluginAsItArrives::aReadingOnTheWire(), 'waiting' => [['service' => 'tdarr-node', 'wants' => [['kind' => 'beside', 'service' => 'tdarr']]]]];
    $held = TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('tdarr-node'), WhatAServiceWaitsFor::aServiceBeside(ServiceId::called('tdarr'))));

    expect(PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer($wire, APluginAsItArrives::AGREEMENT)['data'])))->toEqual(APluginAsItArrives::theWaitingReading($held));
});

it('reads each service an install would leave held back, with what it waits for', function (): void {
    $waiting = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(APluginAsItArrives::aWaitingReadingOnTheWire(), APluginAsItArrives::AGREEMENT)['data']));

    expect($waiting)->toEqual(APluginAsItArrives::theWaitingReading())
        ->and(PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => $data)))->toEqual(APluginAsItArrives::theReading());
});

it('reads what securing the egress guard came to after the yes, and an install saying nothing of it as nothing to say', function (): void {
    $secured = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(APluginAsItArrives::securedOnTheWire(), APluginAsItArrives::AGREEMENT)['data']));
    $silent = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer([...APluginAsItArrives::installedOnTheWire(), 'secured' => null], APluginAsItArrives::AGREEMENT)['data']));

    expect($secured)->toEqual(APluginAsItArrives::theSecuredInstall())
        ->and($silent)->toEqual(APluginAsItArrives::theInstall());
});

it('reads an update\'s new version writing the files of the service it fronts', function (): void {
    $update = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswerAbout('update', [...APluginAsItArrives::anUpdateReadingOnTheWire(), 'install' => APluginAsItArrives::aSharingReadingOnTheWire()])['data']));

    expect($update)->toEqual(APluginAsItArrives::theSharingUpdateReading());
});

it('reads every privileged shape the contract names', function (APrivilegedShape $shape): void {
    $read = PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [['service' => 'jellyfin', 'shape' => $shape->value, 'grants' => [], 'devices' => ['/dev/dri'], 'grouped' => false, 'approval' => sprintf('%s@jellyfin', $shape->value)]]])));
    $taken = iterator_to_array($read->shapesTaken(), preserve_keys: false);

    expect($taken)->toHaveCount(1)
        ->and($taken[0]->shape())->toBe($shape);
})->with(APrivilegedShape::cases());

it('reads a shape in a word this app has no word for as something, with the rest of it as it came, and offers no approval of it', function (): void {
    $read = PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [['service' => 'gluetun', 'shape' => 'host-network', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => true, 'approval' => 'host-network@gluetun']]])));
    $taken = iterator_to_array($read->shapesTaken(), preserve_keys: false);

    expect($taken)->toHaveCount(1)
        ->and($taken[0]->shape())->toBe(APrivilegedShape::Something)
        ->and($taken[0]->service())->toBe('gluetun')
        ->and(iterator_to_array($taken[0]->grants(), preserve_keys: false))->toBe(['NET_ADMIN'])
        ->and(iterator_to_array($taken[0]->devices(), preserve_keys: false))->toBe(['/dev/net/tun'])
        ->and($taken[0]->joinsTheDevicesGroup())->toBeTrue()
        ->and($taken[0]->approval())->toBe('host-network@gluetun')
        ->and($taken[0]->isApprovable())->toBeFalse()
        ->and(iterator_to_array($read->shapesTaken()->approvals(), preserve_keys: false))->toBe([]);
});

it('reads a listing that asked no source, and a record that keeps no recipe, as saying nothing of either', function (): void {
    $answer = APluginAsItArrives::theAnswer(null);
    $data = $answer['data'];
    $data = is_array($data) ? $data : [];
    unset($data['sources']);
    $data['installed'] = [['plugin' => 'tdarr', 'version' => '2.1.0', 'services' => [], 'declared' => []]];
    $plugins = PluginInstalls::in(pluginsSaying($data));

    foreach ($plugins->installed() as $plugin) {
        expect($plugin->recipes()->count())->toBe(0)
            ->and($plugin->vouched()->wasReviewed())->toBeFalse()
            ->and($plugin->shown())->toBe('tdarr')
            ->and($plugins->sourceOf($plugin)->standing())->toBe(WhereItsSourceStands::NotSaid);
    }
});

/**
 * The answer about Tdarr's update, with one change made to the update.
 *
 * @param Closure(array<mixed>): array<mixed> $change
 *
 * @return Envelope<mixed>
 */
function anUpdateAnswerWith(Closure $change): Envelope
{
    $answer = APluginAsItArrives::theAnswerAbout('update', $change(APluginAsItArrives::anUpdateNotHeldOnTheWire()));

    return pluginsSaying($answer['data']);
}

/**
 * The answer about Tdarr's removal, with one change made to the removal.
 *
 * @param Closure(array<mixed>): array<mixed> $change
 *
 * @return Envelope<mixed>
 */
function aRemovalAnswerWith(Closure $change): Envelope
{
    $answer = APluginAsItArrives::theAnswerAbout('removal', $change(APluginAsItArrives::aRemovalReadingOnTheWire()));

    return pluginsSaying($answer['data']);
}

/**
 * Every answer about an update or a removal that cannot be read.
 *
 * @return array<string, Envelope<mixed>>
 */
function everyUpdateOrRemovalThatCannotBeRead(): array
{
    return [
        'an update that is not a table' => anInstallAnswerWith(static fn(array $data): array => [...$data, 'install' => null, 'update' => 'yes']),
        'an update with no install' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'install' => null]),
        'an update with no version it came from' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'from' => ' ']),
        'interrupts that are not a list' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'interrupts' => 'tdarr']),
        'a blank service it stops' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'interrupts' => ['']]),
        'no word on going back' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'went_back' => null]),
        'a reason it stopped that is not text' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'stopped' => 3]),
        'a restore that is not a table' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'restored' => 'yes']),
        'a restore with no word on running' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'restored' => ['version' => '2.1.0', 'placed' => true]]),
        'a restore with no word on placing' => anUpdateAnswerWith(static fn(array $update): array => [...$update, 'restored' => ['version' => '2.1.0', 'running' => true]]),
        'a removal with no word on whether it was removed' => aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'removed' => 'yes']),
        'a removal with no plugin' => aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'plugin' => null]),
        'capabilities left that are not a list' => aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'leaves' => 'transcode']),
        'a capability left that is not a table' => aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'leaves' => ['transcode']]),
        'a capability left with nothing filling it now' => aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'leaves' => [['capability' => 'transcode']]]),
    ];
}

it('refuses every update or removal it cannot read, rather than salvaging it', function (): void {
    foreach (everyUpdateOrRemovalThatCannotBeRead() as $which => $answer) {
        expect(static fn(): ThePlugins => PluginInstalls::in($answer))->toThrow(PluginsAreUnreadable::class, null, $which);
    }
});

it('reads an update whose old version needed no putting back, sent as null or left out, as nothing to restore', function (): void {
    foreach ([['restored' => null, 'stopped' => null], []] as $which => $said) {
        $plugins = PluginInstalls::in(anUpdateAnswerWith(static function (array $update) use ($said): array {
            unset($update['restored'], $update['stopped']);

            return [...$update, ...$said];
        }));
        $read = $plugins->either(
            listed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
            install: static fn(): TheWordCarriedOut => new TheWordCarriedOut('an install'),
            update: static fn(AnUpdate $update): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s [%s]', $update->restored()->wasNeeded() ? 'restored' : 'nothing to restore', $update->stopped())),
            removal: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a removal'),
            proof: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a proof'),
            run: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a run'),
        )->said;

        expect($read)->toBe('nothing to restore []', (string) $which);
    }
});

/**
 * Every answer about plugins that cannot be read, and what refuses it.
 *
 * @return array<string, array{Envelope<mixed>, class-string}>
 */
function everyPluginsAnswerThatCannotBeRead(): array
{
    $unreadable = PluginsAreUnreadable::class;

    return [
        'a payload that is not a table' => [pluginsSaying('plugins'), $unreadable],
        'an install that is not a table' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'install' => 'yes']), $unreadable],
        'an agreement that is not text' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'agreement' => 3]), $unreadable],
        'an installed row that is not a table' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => ['tdarr']]), $unreadable],
        'a source row with no standing' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'sources' => [['plugin' => 'tdarr']]]), $unreadable],
        'an answer out of contract that is not a table' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'nonconforming' => ['tdarr']]), $unreadable],
        'an answer out of contract saying nothing of why' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'nonconforming' => [['plugin' => 'tdarr', 'capability' => 'transcoding', 'operation' => 'queue', 'why' => ' ']]]), $unreadable],
        'nonconforming that is not a list' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'nonconforming' => 'none']), $unreadable],
        'the standing a stack never says' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'sources' => [['plugin' => 'tdarr', 'standing' => ['standing' => 'not_said']]]]), $unreadable],
        'no plugin it would settle' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'would' => 'tdarr'])), $unreadable],
        'no word on whether it was recorded' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'recorded' => 'no'])), $unreadable],
        'a change that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'changes' => ['a path']])), $unreadable],
        'a contest that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => ['transcode']])), $unreadable],
        'claimants that are not a list' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => 'tdarr']]])), $unreadable],
        'a blank claimant' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => [' ']]]])), $unreadable],
        'a contest with no word on whether what fills it goes on' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => ['tdarr']]]])), $unreadable],
        'a contest filled by nothing that has a name' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => ['tdarr'], 'goes_on' => false, 'now' => ['service' => 'unmanic']]]])), $unreadable],
        'a contest filled by a service that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => ['tdarr'], 'goes_on' => false, 'now' => 'unmanic']]])), $unreadable],
        'no word on what other services go on doing' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => null])), $unreadable],
        'a capability still filled that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => ['transcode']])), $unreadable],
        'a capability still filled that is not named' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => [['capability' => ' ', 'filler' => ['called' => 'Unmanic'], 'candidate' => ['called' => 'Tdarr']]]])), $unreadable],
        'a capability still filled by nothing' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => [['capability' => 'transcode', 'filler' => null, 'candidate' => ['called' => 'Tdarr']]]])), $unreadable],
        'a capability still filled with no name for the plugin\'s own service' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => [['capability' => 'transcode', 'filler' => ['called' => 'Unmanic'], 'candidate' => ['service' => 'tdarr']]]])), $unreadable],
        'a filler running in a word that is not yes or no' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'standing_by' => [['capability' => 'transcode', 'filler' => ['called' => 'Unmanic'], 'candidate' => ['called' => 'Tdarr'], 'running' => 'yes']]])), $unreadable],
        'shapes taken that are not a list' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => 'gluetun'])), $unreadable],
        'a shape taken that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => ['gluetun']])), $unreadable],
        'a shape taken by no service' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [[...['service' => 'gluetun', 'shape' => 'egress-guard', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => false, 'approval' => 'egress-guard@gluetun'], 'service' => ' ']]])), $unreadable],
        'a blank device' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [[...['service' => 'gluetun', 'shape' => 'egress-guard', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => false, 'approval' => 'egress-guard@gluetun'], 'devices' => ['']]]])), $unreadable],
        'a shape taken with no approval to give' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [[...['service' => 'gluetun', 'shape' => 'egress-guard', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => false, 'approval' => 'egress-guard@gluetun'], 'approval' => '']]])), $unreadable],
        'sharing that is not a list' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => 'tdarr-adapter'])), $unreadable],
        'a sharing that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => ['tdarr-adapter']])), $unreadable],
        'a sharing by no adapter' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => [['adapter' => ' ', 'upstream' => 'tdarr', 'at' => '/upstream']]])), $unreadable],
        'a sharing of no upstream' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => [['adapter' => 'tdarr-adapter', 'at' => '/upstream']]])), $unreadable],
        'nothing said of what is held back' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => array_diff_key($install, ['waiting' => true]))), $unreadable],
        'nothing said of what it starts again' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => array_diff_key($install, ['restarts' => true]))), $unreadable],
        'services it starts again that are a word' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'restarts' => 'gluetun'])), $unreadable],
        'a blank service it starts again' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'restarts' => [' ']])), $unreadable],
        'held back services that are a word' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'waiting' => 'tdarr'])), $unreadable],
        'a guard secured in a number' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'secured' => 7])), $unreadable],
        'a sharing landing nowhere' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => [['adapter' => 'tdarr-adapter', 'upstream' => 'tdarr', 'at' => '']]])), $unreadable],
        'an override that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'overrides' => ['sonarr.rename']])), $unreadable],
        'checks that are not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'verified' => 'fine'])), $unreadable],
        'a check broken with no reading now' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'verified' => ['broke' => [['before' => null]], 'unsettled' => []]])), $unreadable],
        'a put back that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'reversed' => 'all of it'])), $unreadable],
        'a put back that leaves out what was left' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'reversed' => ['rehearsed' => false, 'reversed' => []]])), UndoIsUnreadable::class],
        'no proofs' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => 'all held'])), $unreadable],
        'a proof that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => ['answers']])), $unreadable],
        'a verdict that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => 'passed']]])), $unreadable],
        'a verdict that says it was not asked' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'not_asked']]]])), $unreadable],
        'a failure with no faults' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'failed']]]])), $unreadable],
        'a blank fault' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'failed', 'faults' => ['']]]]])), $unreadable],
        'left open with no why' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'open', 'why' => ' ']]]])), $unreadable],
        'declared failures that are not a list' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'failing-as-declared']]]])), $unreadable],
        'a declared failure that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'failing-as-declared', 'declared' => ['x']]]]])), $unreadable],
        'recipes that are not a list' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => 'one'])), $unreadable],
        'a recipe that is not a table' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => ['link']])), $unreadable],
        'a recipe with no steps' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => [['id' => 'a', 'title' => 'b', 'pairs' => []]]])), $unreadable],
        'a step that is not a table' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => [['id' => 'a', 'title' => 'b', 'steps' => ['ask'], 'pairs' => []]]])), $unreadable],
        'a step whose API is not a word' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => [['id' => 'a', 'title' => 'b', 'steps' => [['id' => 's', 'method' => 'GET', 'to' => 'x', 'path' => '/', 'native' => ['servarr']]], 'pairs' => []]]])), $unreadable],
        'a pair that is not a table' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => [['id' => 'a', 'title' => 'b', 'steps' => [], 'pairs' => ['key']]]])), $unreadable],
        'a name that is not text' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'name' => 3])), $unreadable],
        'a review that is neither yes nor no' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'declared' => ['reviewed' => 'yes']])), $unreadable],
        'a blank version' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'version' => ' '])), $unreadable],
        'services that are not a list' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'services' => 'tdarr'])), $unreadable],
        'a service that is not a table' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'services' => ['tdarr']])), $unreadable],
        'a service placed with no id' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'services' => [['service' => ' ']]])), $unreadable],
        'grants asked that are not a list' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => 'plex.token@tdarr'])), $unreadable],
        'a grant asked that is not a table' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => ['plex.token@tdarr']])), $unreadable],
        'a grant asked with no line to approve it by' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => [['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', 'approval' => ' ']]])), $unreadable],
        'a grant asked that does not say whose it is' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => [['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', 'approval' => 'plex.token@tdarr']]])), $unreadable],
        'a grant asked of nothing' => [anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => [['credential' => '', 'of' => 'plex', 'for' => 'library-scan', 'approval' => 'x@tdarr']]])), $unreadable],
        'grants held that are not a list' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'granted' => 'plex.token'])), $unreadable],
        'a grant that is not a table' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'granted' => ['plex.token']])), $unreadable],
        'a grant of nothing' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'granted' => [['credential' => ' ', 'of' => 'plex', 'for' => 'library-scan', 'at' => 1]]])), $unreadable],
        'a grant approved at a moment written as text' => [anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'granted' => [['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', 'at' => '1761321600']]])), $unreadable],
    ];
}

it('refuses every answer about plugins it cannot read, rather than salvaging it', function (): void {
    foreach (everyPluginsAnswerThatCannotBeRead() as $which => [$answer, $refusal]) {
        expect(static fn(): ThePlugins => PluginInstalls::in($answer))->toThrow($refusal, null, $which);
    }
});

it('reads each service an installed plugin placed, by its id, in the record\'s order', function (): void {
    $plugins = PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [[...APluginAsItArrives::onTheWire(), 'services' => [['service' => 'tdarr'], ['service' => 'tdarr-node']]]]]));
    $placed = [];

    foreach ($plugins->installed() as $plugin) {
        foreach ($plugin->services() as $service) {
            $placed[] = $service->named();
        }
    }

    expect($placed)->toBe(['tdarr', 'tdarr-node']);
});

it('reads each proof an installed plugin owes and each an install would leave owed, by the title and service its declared proof gives', function (): void {
    $declared = ['proof' => 'answers', 'title' => 'The API answers its key', 'why' => 'Nothing works without it', 'service' => 'tdarr-node', 'request' => ['method' => 'GET', 'path' => '/api'], 'expect' => ['status' => 200]];
    $owing = static fn(array $plugin): array => [...$plugin, 'owed' => ['answers', 'contract'], 'request_proofs' => [$declared]];
    $plugins = PluginInstalls::in(anInstallAnswerWith(thePluginWith($owing)));
    $owedBy = static function (APlugin $plugin): string {
        $said = [];

        foreach ($plugin->owes() as $owed) {
            $said[] = sprintf('%s [%s] of [%s]', $owed->proof(), $owed->title(), $owed->service());
        }

        return implode('|', $said);
    };
    $installed = [];

    foreach (PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [$owing(APluginAsItArrives::onTheWire())]]))->installed() as $plugin) {
        $installed[] = $owedBy($plugin);
    }

    expect($installed)->toBe(['answers [The API answers its key] of [tdarr-node]|contract [] of []'])
        ->and($plugins->either(
            listed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
            install: static fn(APluginInstall $install): TheWordCarriedOut => new TheWordCarriedOut($owedBy($install->would())),
            update: static fn(): TheWordCarriedOut => new TheWordCarriedOut('an update'),
            removal: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a removal'),
            proof: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a proof'),
            run: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a run'),
        )->said)->toBe('answers [The API answers its key] of [tdarr-node]|contract [] of []');
});

it('reads every check an install broke or left unsettled by its title, an agreement sent as null as none, and a record that declared nothing as unreviewed', function (): void {
    $finding = static fn(string $title): array => ['now' => ['title' => $title, 'check' => 'c', 'category' => 'services', 'origin' => 'written', 'verdict' => ['outcome' => 'pass']]];
    $plugins = PluginInstalls::in(anInstallAnswerWith(static function (array $data) use ($finding): array {
        $install = $data['install'];
        $install = is_array($install) ? $install : [];
        $install['recorded'] = true;
        $install['verified'] = ['broke' => [$finding('Sonarr answers')], 'unsettled' => [$finding('The VPN is up')]];
        $would = $install['would'];
        $would = is_array($would) ? $would : [];
        unset($would['declared']);
        $install['would'] = $would;

        return [...$data, 'install' => $install, 'agreement' => null];
    }));
    $read = $plugins->either(
        listed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
        install: static function (APluginInstall $install): TheWordCarriedOut {
            $lines = [];

            foreach ($install->checks()->broke() as $line) {
                $lines[] = sprintf('broke %s', $line);
            }

            foreach ($install->checks()->unsettled() as $line) {
                $lines[] = sprintf('unsettled %s', $line);
            }

            $lines[] = $install->would()->vouched()->wasReviewed() ? 'reviewed' : 'not reviewed';
            $lines[] = $install->held() ? 'held' : 'not held';

            return new TheWordCarriedOut(implode('|', $lines));
        },
        update: static fn(): TheWordCarriedOut => new TheWordCarriedOut('an update'),
        removal: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a removal'),
        proof: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a proof'),
        run: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a run'),
    )->said;

    expect($read)->toBe('broke Sonarr answers|unsettled The VPN is up|not reviewed|not held')
        ->and($plugins->agreement())->toBe('');
});

it('reads each grant an installed plugin holds, by its record, and a record keeping none as none', function (): void {
    $grant = ['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', 'at' => 1_761_321_600];
    $plugins = PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [
        [...APluginAsItArrives::onTheWire(), 'granted' => [$grant, [...$grant, 'credential' => 'jellyfin.key', 'of' => 'jellyfin', 'at' => 0]]],
        [...APluginAsItArrives::onTheWire(), 'plugin' => 'bazarr', 'granted' => null],
    ]]));
    $held = [];

    foreach ($plugins->installed() as $plugin) {
        $held[$plugin->id()] = [];

        foreach ($plugin->grants() as $one) {
            $held[$plugin->id()][] = sprintf('%s:%s of %s for %s at %s', $one->plugin()->named(), $one->credential(), WhoseTheGrantSays::of($one), $one->fills(), $one->approved()->read(read: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()), unreadable: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unsaid'))->said);
        }
    }

    expect($held)->toBe([
        'tdarr' => ['tdarr:plex.token of plex for library-scan at 1761321600', 'tdarr:jellyfin.key of jellyfin for library-scan at unsaid'],
        'bazarr' => [],
    ]);
});

it('reads each password of another service an install would hand the plugin, with the line it is approved by', function (): void {
    $granting = PluginInstalls::in(pluginsSaying(APluginAsItArrives::theAnswer(APluginAsItArrives::aGrantingReadingOnTheWire(), APluginAsItArrives::AGREEMENT)['data']));

    expect($granting)->toEqual(APluginAsItArrives::theGrantingReading())
        ->and(iterator_to_array($granting->approvals(), preserve_keys: false))->toBe([APluginAsItArrives::APPROVAL, APluginAsItArrives::GRANT_APPROVAL]);
});

it('reads each grant a removal ended, with what the plugin may still hold, and none where it says nothing of it', function (): void {
    $ending = PluginInstalls::in(aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => APluginAsItArrives::theGrantsEndedOnTheWire()]));
    $silent = PluginInstalls::in(aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => null]));

    expect($ending)->toEqual(APluginAsItArrives::theRemovalReadingThatEndsAGrant())
        ->and($silent)->toEqual(APluginAsItArrives::theRemovalReading());
});

it('reads each password declined at an installed plugin\'s install as waiting, beside those granted', function (): void {
    $declined = ['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', 'asks' => 'tdarr-node'];
    $plugins = PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [[...APluginAsItArrives::onTheWire(), 'declined' => [$declined]]]]));
    $lines = [];

    foreach ($plugins->installed() as $plugin) {
        foreach ($plugin->declined() as $one) {
            $lines[] = sprintf('%s:%s of %s for %s asked by %s, %s', $one->plugin()->named(), $one->credential(), WhoseTheGrantSays::of($one), $one->fills(), implode(',', array_map(static fn(ServiceId $service): string => $service->named(), iterator_to_array($one->asks(), preserve_keys: false))), $one->state()->value);
        }

        expect($plugin->grants())->toHaveCount(0);
    }

    expect($lines)->toBe(['tdarr:plex.token of plex for library-scan asked by tdarr-node, waiting']);
});

it('refuses an ended grant or a declined one it cannot read, naming where it stood', function (Envelope $answer, string $said): void {
    expect(static fn(): ThePlugins => PluginInstalls::in($answer))->toThrow(PluginsAreUnreadable::class, $said);
})->with([
    'ended not a list' => [aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => 'jellyfin.key']), '`ended`'],
    'an ended grant not a table' => [aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => ['jellyfin.key']]), '`grant`'],
    'an ended grant standing nowhere' => [aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => [['grant' => ['plugin' => 'tdarr', 'credential' => 'jellyfin.key', 'of' => 'jellyfin', 'for' => 'library-scan'], 'held' => true, 'rotate' => 'r']]]), '`state`'],
    'an ended grant not saying a copy is held' => [aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => [['grant' => ['plugin' => 'tdarr', 'credential' => 'jellyfin.key', 'of' => 'jellyfin', 'for' => 'library-scan', 'state' => 'granted'], 'rotate' => 'r']]]), '`held`'],
    'a declined one of nothing' => [anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [[...APluginAsItArrives::onTheWire(), 'declined' => [['credential' => ' ', 'of' => 'plex', 'for' => 'library-scan']]]]]), '`declined`'],
]);

it('refuses a row it cannot read by its position, first or later, in every list', function (): void {
    $reachable = ['plugin' => 'tdarr', 'standing' => ['standing' => 'reachable']];
    $outOfContract = ['plugin' => 'tdarr', 'capability' => 'transcoding', 'operation' => 'queue', 'why' => 'It answered with a table.'];
    $lists = [
        'installed' => [APluginAsItArrives::onTheWire(), 'tdarr'],
        'sources' => [$reachable, $reachable, ['plugin' => 'tdarr']],
        'nonconforming' => [$outOfContract, 'tdarr'],
    ];
    $refused = [
        'installed' => 'Row 1 of `installed` in the plugins envelope',
        'sources' => 'Row 2 of `sources` in the plugins envelope',
        'nonconforming' => 'Row 1 of `nonconforming` in the plugins envelope',
    ];

    foreach ($lists as $list => $rows) {
        $answer = anInstallAnswerWith(static fn(array $data): array => [...$data, $list => $rows]);

        expect(static fn(): ThePlugins => PluginInstalls::in($answer))->toThrow(PluginsAreUnreadable::class, $refused[$list], $list);
    }
});

it('refuses a sharing row it cannot read by its position, first or later', function (): void {
    $sharing = ['adapter' => 'tdarr-adapter', 'upstream' => 'tdarr', 'at' => '/upstream'];
    $first = anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => ['tdarr-adapter', $sharing]]));
    $later = anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'sharing' => [$sharing, [...$sharing, 'at' => ' ']]]));

    expect(static fn(): ThePlugins => PluginInstalls::in($first))->toThrow(PluginsAreUnreadable::class, 'Row 0 of `sharing` in the plugins envelope has no readable `adapter`.')
        ->and(static fn(): ThePlugins => PluginInstalls::in($later))->toThrow(PluginsAreUnreadable::class, 'Row 1 of `sharing` in the plugins envelope has no readable `at`.');
});

it('refuses the plugin an install would settle in the words of the one record it is, and a recipe it holds by its row', function (): void {
    $noVersion = anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'version' => ' ']));
    $recipe = ['id' => 'resync', 'title' => 'Ask Plex to look again', 'steps' => [], 'pairs' => []];
    $recipeWithNoTitle = anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => [$recipe, [...$recipe, 'title' => ' ']]]));
    $recipesThatAreNotAList = anInstallAnswerWith(thePluginWith(static fn(array $would): array => [...$would, 'recipes' => 'resync']));

    expect(static fn(): ThePlugins => PluginInstalls::in($noVersion))->toThrow(PluginsAreUnreadable::class, '`would` in the plugins envelope has no readable `version`.')
        ->and(static fn(): ThePlugins => PluginInstalls::in($recipeWithNoTitle))->toThrow(PluginsAreUnreadable::class, 'Row 1 of `recipes` in the plugins envelope has no readable `title`.')
        ->and(static fn(): ThePlugins => PluginInstalls::in($recipesThatAreNotAList))->toThrow(PluginsAreUnreadable::class, '`would` in the plugins envelope has no readable `recipes`.');
});

it('reads a reading that names no agreement, sent as null or left out, as naming none', function (): void {
    $sentAsNull = PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'agreement' => null]));
    $leftOut = PluginInstalls::in(anInstallAnswerWith(static function (array $data): array {
        unset($data['agreement']);

        return $data;
    }));

    expect($sentAsNull->agreement())->toBe('')
        ->and($leftOut->agreement())->toBe('');
});

it('reads whether a shape adds its service to its devices\' group, and refuses a word that is not yes or no', function (): void {
    $row = ['service' => 'jellyfin', 'shape' => 'render', 'grants' => [], 'devices' => ['/dev/dri'], 'approval' => 'render@jellyfin'];
    $taken = static fn(mixed $grouped): array => iterator_to_array(PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'taking' => [[...$row, 'grouped' => $grouped]]])))->shapesTaken(), preserve_keys: false);

    expect($taken(grouped: true)[0]->joinsTheDevicesGroup())->toBeTrue()
        ->and($taken(grouped: false)[0]->joinsTheDevicesGroup())->toBeFalse()
        ->and(static fn(): array => $taken('yes'))->toThrow(PluginsAreUnreadable::class, '`grouped`');
});

it('reads a starting file\'s placeholders by secret and form, and refuses one it cannot read', function (mixed $placeholders): void {
    expect(static fn(): ThePlugins => PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'changes' => [['path' => '/a', 'puts' => 'starting', 'placeholders' => $placeholders]]]))))
        ->toThrow(PluginsAreUnreadable::class, '`placeholders`');
})->with([
    'nothing at all' => [null],
    'not a list' => ['api_key'],
    'not a table' => [['api_key']],
    'no secret' => [[['form' => 'plain']]],
    'no form' => [[['secret' => 'api_key']]],
]);

it('reads each starting file an update reshipped, and refuses one it cannot read', function (): void {
    $answer = static fn(array $update): Envelope => pluginsSaying(APluginAsItArrives::theAnswerAbout('update', $update)['data']);
    $said = static fn(array $update): string => PluginInstalls::in($answer($update))->either(
        listed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
        install: static fn(): TheWordCarriedOut => new TheWordCarriedOut('an install'),
        update: static function (AnUpdate $update): TheWordCarriedOut {
            $said = [];

            foreach ($update->reshipped() as $file) {
                foreach ($file->was() as $placeholder) {
                    $said[] = sprintf('%s was %s %s', $file->path(), $placeholder->secret(), $placeholder->form()->value);
                }

                foreach ($file->becomes() as $placeholder) {
                    $said[] = sprintf('%s becomes %s %s', $file->path(), $placeholder->secret(), $placeholder->form()->value);
                }
            }

            return new TheWordCarriedOut(implode('; ', $said));
        },
        removal: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a removal'),
        proof: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a proof'),
        run: static fn(): TheWordCarriedOut => new TheWordCarriedOut('a run'),
    )->said;
    $read = static fn(mixed $reshipped): string => $said([...APluginAsItArrives::anUpdateReadingOnTheWire(), 'reshipped' => $reshipped]);

    expect($read([['path' => '/c.xml', 'was' => [['secret' => 'key', 'form' => 'plain']], 'becomes' => [['secret' => 'key', 'form' => 'pbkdf2']]]]))
        ->toBe('/c.xml was key plain; /c.xml becomes key pbkdf2')
        ->and(static fn(): string => $said(array_diff_key(APluginAsItArrives::anUpdateReadingOnTheWire(), ['reshipped' => true])))->toThrow(PluginsAreUnreadable::class, '`reshipped`')
        ->and(static fn(): string => $read('c.xml'))->toThrow(PluginsAreUnreadable::class, '`reshipped`')
        ->and(static fn(): string => $read(['c.xml']))->toThrow(PluginsAreUnreadable::class, '`reshipped`')
        ->and(static fn(): string => $read([['was' => [], 'becomes' => []]]))->toThrow(PluginsAreUnreadable::class, '`reshipped`')
        ->and(static fn(): string => $read([['path' => '/c.xml', 'becomes' => []]]))->toThrow(PluginsAreUnreadable::class, '`was`')
        ->and(static fn(): string => $read([['path' => '/c.xml', 'was' => []]]))->toThrow(PluginsAreUnreadable::class, '`becomes`');
});

it('names each secret a plugin\'s recipes capture in the plugin\'s namespace, and none where nothing says so', function (): void {
    $captured = static function (array $declared): array {
        $answer = APluginAsItArrives::theAnswer(null);
        $data = $answer['data'];
        $data = is_array($data) ? $data : [];
        $data['installed'] = [['plugin' => 'tdarr', 'version' => '2.1.0', 'services' => [], 'declared' => $declared]];
        $lines = [];

        foreach (PluginInstalls::in(pluginsSaying($data))->installed() as $plugin) {
            $lines = [...$lines, ...$plugin->captures()];
        }

        return $lines;
    };

    expect($captured(['secrets' => [
        ['id' => 'token', 'captured' => true],
        ['id' => 'left', 'captured' => false],
        ['id' => 'unsaid'],
        ['captured' => true],
        ['id' => 'odd', 'captured' => 'yes'],
        'not a table',
    ]]))->toBe(['tdarr:token'])
        ->and($captured([]))->toBe([])
        ->and($captured(['secrets' => 'none']))->toBe([]);
});

it('reads each guard a plugin act moved, and none where the stack sent none', function (): void {
    $moved = PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'guards' => [['service' => 'decline', 'plugin' => 'plugin-decline', 'taken' => true]]]));

    expect($moved->followed()->guards())->toHaveCount(1)
        ->and(PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => $data))->followed()->guards())->toHaveCount(0)
        ->and(static fn(): ThePlugins => PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'guards' => 'decline'])))->toThrow(PluginsAreUnreadable::class, '`guards`');
});

/**
 * The answer of a stack whose installed Tdarr has one row in the list named.
 *
 * @param array<mixed> $row
 *
 * @return Envelope<mixed>
 */
function anInstalledTdarrWith(string $list, array $row): Envelope
{
    return anInstallAnswerWith(static fn(array $data): array => [...$data, 'installed' => [[...APluginAsItArrives::onTheWire(), $list => [$row]]]]);
}

it('reads a grant of the operator\'s own credential as theirs in every place a plugins answer lists one', function (): void {
    $yours = ['credential' => YoursOnAPlugin::SETTING, 'owner' => 'operator', 'for' => 'usenet'];
    $asked = PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $install): array => [...$install, 'granting' => [[...$yours, 'of' => null, 'asks' => 'tdarr-node', 'approval' => YoursOnAPlugin::GRANT_APPROVAL]]])));
    $ended = PluginInstalls::in(aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => [['grant' => [...$yours, 'plugin' => 'tdarr', 'state' => 'granted'], 'held' => true, 'rotate' => 'r']]]));
    $held = PluginInstalls::in(anInstalledTdarrWith('granted', $yours));
    $declined = PluginInstalls::in(anInstalledTdarrWith('declined', $yours));
    $whose = [];

    foreach ($held->installed() as $plugin) {
        foreach ($plugin->grants() as $grant) {
            $whose['granted'] = WhoseTheGrantSays::of($grant);
        }
    }

    foreach ($declined->installed() as $plugin) {
        foreach ($plugin->declined() as $grant) {
            $whose['declined'] = WhoseTheGrantSays::of($grant);
        }
    }

    expect($whose)->toBe(['granted' => WhoseTheGrantSays::THE_OPERATORS, 'declined' => WhoseTheGrantSays::THE_OPERATORS])
        ->and($asked->namesTheOperatorsOwn())->toBeTrue()
        ->and(iterator_to_array($asked->grantApprovals(), preserve_keys: false))->toBe([YoursOnAPlugin::GRANT_APPROVAL])
        ->and($ended->namesTheOperatorsOwn())->toBeTrue();
});

it('reads a service\'s credential as that service\'s, whether the row says so or leaves whose it is out', function (array $says): void {
    $plugins = PluginInstalls::in(anInstalledTdarrWith('granted', ['credential' => 'plex.token', 'of' => 'plex', 'for' => 'library-scan', ...$says]));
    $whose = [];

    foreach ($plugins->installed() as $plugin) {
        foreach ($plugin->grants() as $grant) {
            $whose[] = WhoseTheGrantSays::of($grant);
        }
    }

    expect($whose)->toBe(['plex']);
})->with([
    'said' => [['owner' => 'service']],
    'left out' => [[]],
    'said as null' => [['owner' => null]],
]);

it('refuses a grant whose owner it does not know, or whose owner and service do not go together, wherever it is listed', function (string $list, array $says, string $field): void {
    $row = ['credential' => YoursOnAPlugin::SETTING, 'for' => 'usenet', ...$says];

    expect(static fn(): ThePlugins => PluginInstalls::in(anInstalledTdarrWith($list, $row)))->toThrow(PluginsAreUnreadable::class, sprintf('`%s`', $list))
        ->and(static fn(): ThePlugins => PluginInstalls::in(aRemovalAnswerWith(static fn(array $removal): array => [...$removal, 'ended' => [['grant' => [...$row, 'plugin' => 'tdarr', 'state' => 'granted'], 'held' => true, 'rotate' => 'r']]])))
        ->toThrow(PluginsAreUnreadable::class, sprintf('`%s`', $field));
})->with(['granted', 'declined'])->with([
    'an owner that is blank' => [['owner' => '', 'of' => 'plex'], 'owner'],
    'an owner that is not text' => [['owner' => 1, 'of' => 'plex'], 'owner'],
    'a service\'s, with no service' => [['owner' => 'service'], 'of'],
    'nobody\'s said, with no service' => [[], 'of'],
    'the operator\'s, with a service' => [['owner' => 'operator', 'of' => 'plex'], 'of'],
    'the operator\'s, with a blank service' => [['owner' => 'operator', 'of' => ''], 'of'],
]);

it('reads a source standing, a change, a placeholder\'s form and a verdict in words this app has no word for as something, and offers no yes beside the first three', function (): void {
    $answer = APluginAsItArrives::theAnswer(null);
    $data = is_array($answer['data']) ? $answer['data'] : [];
    $data['sources'] = [['plugin' => 'tdarr', 'from' => 'tdarr', 'standing' => ['standing' => 'lost', 'why' => 'It moved']]];
    $installing = static fn(array $install): ThePlugins => PluginInstalls::in(anInstallAnswerWith(theInstallWith(static fn(array $was): array => [...$was, ...$install])));

    expect(PluginInstalls::in(pluginsSaying($data))->sourceOf(APluginAsItArrives::held())->standing())->toBe(WhereItsSourceStands::Something)
        ->and(PluginInstalls::in(pluginsSaying($data))->sourceOf(APluginAsItArrives::held())->why())->toBe('It moved')
        ->and($installing([])->isOffered())->toBeTrue()
        ->and($installing(['changes' => [['path' => '/a', 'puts' => 'symlink', 'placeholders' => []]]])->isOffered())->toBeFalse()
        ->and($installing(['changes' => [['path' => '/a', 'puts' => 'starting', 'placeholders' => [['secret' => 'api_key', 'form' => 'rot13']]]]])->isOffered())->toBeFalse()
        ->and($installing(['proofs' => [['proof' => 'a', 'establishes' => 'b', 'asks' => 'c', 'why' => 'd', 'came_to' => ['outcome' => 'maybe']]]])->isOffered())->toBeTrue();
});

it('reads a grant whose owner this app has no word for as something, of the service it names if any, wherever it is listed', function (string $list, array $says, string $of): void {
    $plugins = PluginInstalls::in(anInstalledTdarrWith($list, ['credential' => 'plex.token', 'for' => 'library-scan', 'owner' => 'household', ...$says]));
    $read = [];

    foreach ($plugins->installed() as $plugin) {
        foreach ([...$plugin->grants(), ...$plugin->declined()] as $grant) {
            $read[] = [$grant->whose(), WhoseTheGrantSays::of($grant), $grant->isOffered()];
        }
    }

    expect($read)->toBe([[WhoseCredentialItIs::Something, $of, false]]);
})->with(['granted', 'declined'])->with([
    'with a service' => [['of' => 'plex'], 'plex'],
    'with none' => [[], ''],
]);

it('reads each step after a plugin act that did not come through', function (): void {
    $answer = static fn(mixed $sent): ThePlugins => PluginInstalls::in(anInstallAnswerWith(static fn(array $data): array => [...$data, 'unsettled' => $sent]));

    expect($answer(AStepLeftUnsettled::onTheWire())->followed()->unsettled())->toEqual(AStepLeftUnsettled::steps())
        ->and(static fn(): ThePlugins => $answer('the routes'))->toThrow(PluginsAreUnreadable::class, '`unsettled`');
});
