<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_diff_key;
use function array_map;
use function count;
use function expect;
use function implode;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\AContainerLeftOver;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\AServiceThatDidNotStayUp;
use Modules\Kernel\Api\HowAServiceFell;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\TheMovesInPlace;
use Modules\Kernel\Api\WhatIsApprovedApart;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Sdk\Api\LifecycleIsUnreadable;
use Modules\Sdk\Api\Lifecycles;
use Modules\Sdk\Api\StackEditsAreUnreadable;

use function sprintf;

use Tests\Support\AStepLeftUnsettled;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

/**
 * A `lifecycle` envelope holding whatever the case under test is about.
 *
 * @return Envelope<mixed>
 */
function lifecycleSaying(mixed $data): Envelope
{
    return new Envelope(1, 'lifecycle', $data);
}

/**
 * One service a restart waited for, as a stack sends it.
 *
 * @param  array<string, mixed> $differently
 * @return array<string, mixed>
 */
function aServiceItWaitedFor(array $differently = []): array
{
    return [...[
        'id' => 'sonarr',
        'name' => 'Sonarr',
        'describes' => 'Fetches series',
        'state' => 'failed',
        'criticality' => 'important',
        'depends_on' => ['prowlarr'],
        'forms' => ['hunt'],
        'profile' => 'arr',
        'exit' => 137,
    ], ...$differently];
}

/**
 * The service a restart's plan left out, as a stack sends it.
 *
 * @return array<string, mixed>
 */
function aServiceThePlanLeftOut(): array
{
    return ['id' => 'qbittorrent', 'name' => 'qBittorrent', 'profile' => 'torrent', 'needs' => 'torrent', 'forms' => ['hunt']];
}

/**
 * A restart's plan, changed where a case says.
 *
 * @param  array<string, mixed> $differently
 * @return array<string, mixed>
 */
function aPlanInFull(array $differently = []): array
{
    return [...[
        'forms' => ['hunt'],
        'profiles' => ['arr'],
        'services' => ['sonarr', 'radarr'],
        'dropped' => [['profile' => 'torrent', 'needs' => 'torrent']],
        'filtered' => [aServiceThePlanLeftOut()],
        'footprint' => ['estimated_mib' => 700, 'unestimated' => []],
    ], ...$differently];
}

/**
 * A port a restart found held, changed where a case says.
 *
 * @param  array<string, mixed> $differently
 * @return array<string, mixed>
 */
function aPortTheRestartFoundHeld(array $differently = []): array
{
    return [...['port' => 8989, 'wanted_by' => 'sonarr', 'held_by' => 'media'], ...$differently];
}

/**
 * A restart's report with everything said.
 *
 * @return array<string, mixed>
 */
function aRestartInFull(): array
{
    return [
        'action' => 'restart',
        'command' => ['docker', 'compose', 'restart'],
        'condition' => 'partial',
        'plan' => aPlanInFull(),
        'port_conflicts' => [aPortTheRestartFoundHeld()],
        'rehearsed' => false,
        'restarts' => [],
        'services' => [aServiceItWaitedFor(), aServiceItWaitedFor(['id' => 'radarr', 'name' => 'Radarr', 'state' => 'healthy', 'exit' => null])],
        'stack_edits' => [],
        'status' => 0,
    ];
}

/** What a report read, as one line. */
function theRestartRead(mixed $data): string
{
    $report = Lifecycles::in(lifecycleSaying($data));
    $notBack = [];
    $leftOut = [];
    $ports = [];

    foreach ($report->whatDidNotComeBack() as $service) {
        $notBack[] = sprintf('%s:%s', $service->name(), $service->runs()->value);
    }

    foreach ($report->leftOut() as $service) {
        $leftOut[] = sprintf('%s:%s', $service->name(), $service->needs()->value);
    }

    foreach ($report->portsHeld() as $held) {
        $ports[] = sprintf('%d:%s:%s', $held->port(), $held->wantedBy(), $held->heldBy());
    }

    return sprintf(
        '%s / %s / not back %s / left out %s / ports %s / %s',
        $report->was()->value,
        $report->amountsTo(
            said: static fn(HowTheStackIsRunning $condition): TheWordCarriedOut => new TheWordCarriedOut($condition->value),
            unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unsaid'),
        )->said,
        implode(',', $notBack),
        implode(',', $leftOut),
        implode(',', $ports),
        $report->whetherItRan(
            ran: static fn(TheCommandLine $command): TheWordCarriedOut => new TheWordCarriedOut(sprintf('ran: %s', $command->asTyped())),
            declined: static fn(string $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('declined: %s', $why)),
        )->said,
    );
}

it('stands in for a stack with a payload the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', ['api_version' => 1, 'kind' => 'lifecycle', 'data' => aRestartInFull()]))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', ['api_version' => 1, 'kind' => 'lifecycle', 'data' => [
            ...aRestartInFull(),
            'held' => 'The stack was stopped on purpose.',
            'condition' => null,
        ]]))->toBe([]);
});

it('reads what it amounts to, what did not come back, what was left out and which ports are held', function (): void {
    expect(theRestartRead(aRestartInFull()))
        ->toBe('carried_out / partial / not back Sonarr:failed / left out qBittorrent:torrent / ports 8989:sonarr:media / ran: docker compose restart');
});

it('reads a rehearsal as one', function (): void {
    expect(theRestartRead([...aRestartInFull(), 'rehearsed' => true]))->toStartWith('rehearsed / ');
});

it('reads a start the stack declined, with its reason', function (): void {
    expect(theRestartRead([...aRestartInFull(), 'held' => 'This machine is on its battery.']))->toEndWith('/ declined: This machine is on its battery.')
        ->and(theRestartRead([...aRestartInFull(), 'held' => null]))->toEndWith('/ ran: docker compose restart');
});

it('reads no command for a start the stack declined, since it ran nothing', function (): void {
    expect(theRestartRead([...array_diff_key(aRestartInFull(), ['command' => true]), 'held' => 'This machine is on its battery.']))
        ->toEndWith('/ declined: This machine is on its battery.');
});

it('reads a condition left out, or sent as nothing, as unsaid', function (): void {
    expect(theRestartRead(array_diff_key(aRestartInFull(), ['condition' => true])))->toContain(' / unsaid / ')
        ->and(theRestartRead([...aRestartInFull(), 'condition' => null]))->toContain(' / unsaid / ');
});

it('reads ports left out as none held, which is the contract\'s own default', function (): void {
    expect(theRestartRead(array_diff_key(aRestartInFull(), ['port_conflicts' => true])))->toContain('/ ports  /');
});

it('reads a verb that waited for nothing and left nothing out', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'services' => [], 'port_conflicts' => [], 'plan' => aPlanInFull(['filtered' => []])]));

    expect($report->whatDidNotComeBack())->toHaveCount(0)
        ->and($report->leftOut())->toHaveCount(0)
        ->and($report->portsHeld())->toHaveCount(0);
});

it('refuses a payload that is not a table, or a part that is absent or not what the contract says', function (mixed $data, string $field): void {
    expect(fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying($data)))
        ->toThrow(LifecycleIsUnreadable::class, sprintf('no readable `%s`', $field));
})->with([
    ['nothing', 'data'],
    [array_diff_key(aRestartInFull(), ['rehearsed' => true]), 'rehearsed'],
    [[...aRestartInFull(), 'rehearsed' => 'no'], 'rehearsed'],
    [array_diff_key(aRestartInFull(), ['services' => true]), 'services'],
    [[...aRestartInFull(), 'services' => 'sonarr'], 'services'],
    [array_diff_key(aRestartInFull(), ['plan' => true]), 'plan'],
    [[...aRestartInFull(), 'plan' => 'hunt'], 'plan'],
    [[...aRestartInFull(), 'plan' => array_diff_key(aPlanInFull(), ['filtered' => true])], 'filtered'],
    [[...aRestartInFull(), 'plan' => aPlanInFull(['filtered' => 'qbittorrent'])], 'filtered'],
    [[...aRestartInFull(), 'port_conflicts' => 'media'], 'port_conflicts'],
    [[...aRestartInFull(), 'condition' => 7], 'condition'],
    [[...aRestartInFull(), 'condition' => ''], 'condition'],
    [[...aRestartInFull(), 'held' => '  '], 'held'],
    [[...aRestartInFull(), 'held' => 7], 'held'],
    [array_diff_key(aRestartInFull(), ['command' => true]), 'command'],
    [[...aRestartInFull(), 'command' => 'docker compose restart'], 'command'],
    [[...aRestartInFull(), 'command' => []], 'command'],
]);

it('refuses an entry that is not what the contract says, naming its list and position', function (mixed $data, string $field): void {
    expect(fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying($data)))
        ->toThrow(LifecycleIsUnreadable::class, sprintf('Entry 1 of the lifecycle\'s `%s`', $field));
})->with([
    [[...aRestartInFull(), 'services' => [aServiceItWaitedFor(), 'radarr']], 'services'],
    [[...aRestartInFull(), 'services' => [aServiceItWaitedFor(), aServiceItWaitedFor(['name' => ' '])]], 'services'],
    [[...aRestartInFull(), 'services' => [aServiceItWaitedFor(), array_diff_key(aServiceItWaitedFor(), ['name' => true])]], 'services'],
    [[...aRestartInFull(), 'services' => [aServiceItWaitedFor(), array_diff_key(aServiceItWaitedFor(), ['state' => true])]], 'services'],
    [[...aRestartInFull(), 'plan' => aPlanInFull(['filtered' => [aServiceThePlanLeftOut(), ['id' => 'nzbget']]])], 'filtered'],
    [[...aRestartInFull(), 'port_conflicts' => [aPortTheRestartFoundHeld(), 8096]], 'port_conflicts'],
    [[...aRestartInFull(), 'port_conflicts' => [aPortTheRestartFoundHeld(), aPortTheRestartFoundHeld(['port' => '8096'])]], 'port_conflicts'],
    [[...aRestartInFull(), 'port_conflicts' => [aPortTheRestartFoundHeld(), array_diff_key(aPortTheRestartFoundHeld(), ['port' => true])]], 'port_conflicts'],
    [[...aRestartInFull(), 'port_conflicts' => [aPortTheRestartFoundHeld(), aPortTheRestartFoundHeld(['wanted_by' => ' '])]], 'port_conflicts'],
    [[...aRestartInFull(), 'port_conflicts' => [aPortTheRestartFoundHeld(), aPortTheRestartFoundHeld(['held_by' => ''])]], 'port_conflicts'],
    [[...aRestartInFull(), 'command' => ['docker', 7]], 'command'],
    [[...aRestartInFull(), 'command' => ['docker', ' ']], 'command'],
]);

it('refuses the first entry by its position, not as a list that is missing', function (): void {
    expect(fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'services' => ['sonarr']])))
        ->toThrow(LifecycleIsUnreadable::class, 'Entry 0 of the lifecycle\'s `services`')
        ->and(fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'port_conflicts' => [8989]])))
        ->toThrow(LifecycleIsUnreadable::class, 'Entry 0 of the lifecycle\'s `port_conflicts`');
});

it('reads the stack files the operator edited, each with its diff', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'stack_edits' => [
        ['path' => 'compose.yaml', 'diff' => "- image: mine\n+ image: ours\n"],
        ['path' => 'env/sonarr.env', 'diff' => ''],
    ]]));
    $read = [];

    foreach ($report->editsKept() as $edit) {
        $read[] = sprintf('%s:%d', $edit->path(), count($edit));
    }

    expect($read)->toBe(['compose.yaml:2', 'env/sonarr.env:0']);
});

it('refuses a list of edited files it cannot read', function (mixed $edits): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'stack_edits' => $edits])))
        ->toThrow(StackEditsAreUnreadable::class);
})->with([
    'not a list' => ['compose.yaml'],
    'a file with no diff' => [[['path' => 'compose.yaml']]],
    'a file that is not one' => [['compose.yaml']],
]);

it('reads each move in place a start names, the service and the plugin that would take its place', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'moves' => [
        ['service' => 'jellyfin', 'plugin' => 'plugin-jellyfin'],
        ['service' => 'sonarr', 'plugin' => 'plugin-sonarr'],
    ]]));
    $read = [];

    foreach ($report->movesInPlace() as $move) {
        $read[] = sprintf('%s:%s', $move->service()->named(), $move->plugin()->named());
    }

    expect($read)->toBe(['jellyfin:plugin-jellyfin', 'sonarr:plugin-sonarr']);
});

it('reads no move in place where the stack sent none', function (): void {
    expect(Lifecycles::in(lifecycleSaying(aRestartInFull()))->movesInPlace())->toHaveCount(0)
        ->and(Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'moves' => null]))->movesInPlace())->toHaveCount(0);
});

it('refuses a list of moves in place it cannot read', function (mixed $moves): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'moves' => $moves])))
        ->toThrow(LifecycleIsUnreadable::class, '`moves`');
})->with([
    'not a list' => ['jellyfin'],
    'a table rather than a list' => [['jellyfin' => ['service' => 'jellyfin', 'plugin' => 'plugin-jellyfin']]],
    'a move that is not a table' => [['jellyfin']],
    'a move with no plugin' => [[['service' => 'jellyfin']]],
    'a move with a blank service' => [[['service' => ' ', 'plugin' => 'plugin-jellyfin']]],
]);

it('reads a start that wrote and started nothing for want of a yes, with the installs it offers and no command', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'action' => 'up', 'command' => [], 'services' => [], 'port_conflicts' => [], 'condition' => null, 'offer' => 'an-offer', 'installing' => [
        ['plugin' => 'plugin-jellyfin', 'offer' => 'its-offer'],
        ['plugin' => 'plugin-sonarr', 'why' => 'It could not be read'],
    ]]));
    $read = [];

    foreach ($report->besides()->installs() as $install) {
        $read[] = sprintf('%s:%s', $install->plugin(), $install->why());
    }

    expect($read)->toBe(['plugin-jellyfin:', 'plugin-sonarr:It could not be read'])
        ->and($report->whetherItRan(
            ran: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ran'),
            declined: static fn(string $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('nothing:%s', $why)),
        )->said)->toBe('nothing:')
        ->and($report->offer())->toEqual(AnOffer::named('an-offer'))
        ->and(Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'command' => [], 'installing' => [['plugin' => 'plugin-jellyfin']]]))->whetherItRan(
            ran: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ran'),
            declined: static fn(string $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('nothing:%s', $why)),
        )->said)->toBe('nothing:');
});

it('reads each running service of another part that installing what a start offers starts again', function (): void {
    $read = [];

    foreach (Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'command' => [], 'installing' => [['plugin' => 'plugin-gluetun']], 'restarts' => ['qbittorrent', 'prowlarr']]))->besides()->installs()->restarts() as $service) {
        $read[] = $service->named();
    }

    expect($read)->toBe(['qbittorrent', 'prowlarr'])
        ->and(Lifecycles::in(lifecycleSaying(aRestartInFull()))->besides()->installs()->restarts()->isEmpty())->toBeTrue();
});

it('refuses a report that does not say what installing starts again', function (): void {
    $sent = aRestartInFull();
    unset($sent['restarts']);

    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying($sent)))->toThrow(LifecycleIsUnreadable::class, '`restarts`');
});

it('still refuses a report with no command that names no install', function (): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'command' => []])))
        ->toThrow(LifecycleIsUnreadable::class, '`command`');
});

it('reads a command beside installs as a verb that ran', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'installing' => [['plugin' => 'plugin-jellyfin']]]));

    expect($report->whetherItRan(
        ran: static fn(TheCommandLine $command): TheWordCarriedOut => new TheWordCarriedOut($command->asTyped()),
        declined: static fn(): TheWordCarriedOut => new TheWordCarriedOut('declined'),
    )->said)->toBe('docker compose restart');
});

it('reads each guard an act moved, each service without the render devices, and why', function (): void {
    $else = Lifecycles::in(lifecycleSaying([...aRestartInFull(),
        'guards' => [['service' => 'decline', 'plugin' => 'plugin-decline', 'taken' => true], ['service' => 'gate', 'plugin' => 'plugin-gate', 'taken' => false, 'why' => 'It would not install']],
        'unrendered' => ['jellyfin runs without hardware transcoding'],
        'rendering' => 'The host answers no group',
    ]))->besides();
    $guards = [];

    foreach ($else->followed()->guards() as $went) {
        $guards[] = sprintf('%s:%s:%s', $went->move()->service()->named(), $went->wasTaken() ? 'taken' : 'not', $went->why());
    }

    expect($guards)->toBe(['decline:taken:', 'gate:not:It would not install'])
        ->and([...$else->withoutRender()])->toBe(['jellyfin runs without hardware transcoding'])
        ->and($else->whyNoRender())->toBe('The host answers no group');
});

it('reads each step after a start that did not come through and each scheduled run that goes on after a stop', function (): void {
    $sent = [...aRestartInFull(), 'unsettled' => AStepLeftUnsettled::onTheWire(), 'still_going' => [['service' => 'recyclarr', 'stop' => 'docker stop recyclarr-run']]];
    $else = Lifecycles::in(lifecycleSaying($sent))->besides();
    $runs = [];

    foreach ($else->left()->stillGoing() as $run) {
        $runs[] = sprintf('%s:%s', $run->service()->named(), $run->endedWith());
    }

    expect($else->followed()->unsettled())->toEqual(AStepLeftUnsettled::steps())
        ->and($runs)->toBe(['recyclarr:docker stop recyclarr-run'])
        ->and(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', ['api_version' => 1, 'kind' => 'lifecycle', 'data' => $sent]))->toBe([])
        ->and(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'unsettled' => 'the routes'])))->toThrow(LifecycleIsUnreadable::class, '`unsettled`')
        ->and(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'still_going' => 'recyclarr'])))->toThrow(LifecycleIsUnreadable::class, '`still_going`');
});

it('reads nothing beside the verb where the stack sent nothing', function (): void {
    $else = Lifecycles::in(lifecycleSaying(aRestartInFull()))->besides();

    expect($else->followed()->guards())->toHaveCount(0)
        ->and($else->followed()->unsettled())->toHaveCount(0)
        ->and($else->left()->stillGoing())->toHaveCount(0)
        ->and($else->installs())->toHaveCount(0)
        ->and($else->withoutRender()->isEmpty())->toBeTrue()
        ->and($else->whyNoRender())->toBe('');
});

it('refuses what it cannot read of what a report says beside the verb', function (string $field, mixed $said, string $named): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), $field => $said])))
        ->toThrow(LifecycleIsUnreadable::class, $named);
})->with([
    'installs that are not a list' => ['installing', 'plugin-jellyfin', '`installing`'],
    'an install that is not a table' => ['installing', ['plugin-jellyfin'], '`installing`'],
    'an install with no plugin' => ['installing', [['why' => 'x']], '`installing`'],
    'unrendered that are not a list' => ['unrendered', 'jellyfin', '`unrendered`'],
    'an unrendered service that is not text' => ['unrendered', [3], '`unrendered`'],
    'a blank unrendered service' => ['unrendered', [' '], '`unrendered`'],
    'a reason that is not text' => ['rendering', 3, '`rendering`'],
    'guards that are not a list' => ['guards', 'decline', '`guards`'],
    'restarts that are not a list' => ['restarts', 'qbittorrent', '`restarts`'],
    'a blank service started again' => ['restarts', [' '], '`restarts`'],
    'what did not stay up that is not a list' => ['down', 'radarr', '`down`'],
    'what did not stay up that is not a table' => ['down', ['radarr'], '`down`'],
    'a service that did not stay up with no name' => ['down', [['service' => 'radarr', 'how' => 'stopped']], '`down`'],
    'a service that did not stay up without saying how' => ['down', [['service' => 'radarr', 'name' => 'Radarr']], '`down`'],
    'last lines that are not text' => ['down', [['service' => 'radarr', 'name' => 'Radarr', 'how' => 'stopped', 'said' => [3]]], '`down`'],
]);

/**
 * One service taking the egress guard's shape, as a stack lists it, changed where a case says.
 *
 * @param  array<string, mixed> $differently
 * @return array<string, mixed>
 */
function aShapeTakenAsSent(array $differently = []): array
{
    return ['service' => 'gluetun', 'shape' => 'egress-guard', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => true, 'approval' => 'egress-guard@gluetun', ...$differently];
}

/** Each shape a list of installs or moves asks, and every approval, as one line. */
function whatIsAskedApartOf(WhatIsApprovedApart $asks): string
{
    $shapes = [];

    foreach ($asks->taking() as $taken) {
        $shapes[] = sprintf('%s %s %s %s %s %s', $taken->service(), $taken->shape()->value, implode(',', [...$taken->grants()]), implode(',', [...$taken->devices()]), $taken->approval(), $taken->joinsTheDevicesGroup() ? 'grouped' : 'alone');
    }

    return sprintf('%s|%s', implode(';', $shapes), $asks->asksBeyondTheShapes() ? 'beyond' : 'shapes only');
}

it('reads each service an install a start offers would have take a shape, and every approval it asks apart from the offer', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'installing' => [
        ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent()], 'approvals' => ['egress-guard@gluetun']],
        ['plugin' => 'plugin-sonarr', 'approvals' => ['api_key@prowlarr']],
        ['plugin' => 'plugin-radarr'],
    ]]));

    expect(whatIsAskedApartOf($report->besides()->installs()->asks()))->toBe('gluetun egress-guard NET_ADMIN /dev/net/tun egress-guard@gluetun grouped|beyond');
});

it('reads each service a move in place would have take a shape, and every approval its install asks', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'moves' => [
        ['service' => 'gluetun', 'plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['grouped' => false])], 'approvals' => ['egress-guard@gluetun']],
        ['service' => 'sonarr', 'plugin' => 'plugin-sonarr'],
    ]]));

    expect(whatIsAskedApartOf($report->movesInPlace()->asks()))->toBe('gluetun egress-guard NET_ADMIN /dev/net/tun egress-guard@gluetun alone|shapes only');
});

it('reads a shape in a word this app has no word for as something, with the rest as it came, and its approval as beyond what the screen can approve', function (): void {
    $report = Lifecycles::in(lifecycleSaying([...aRestartInFull(),
        'installing' => [['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['shape' => 'root', 'approval' => 'root@gluetun'])], 'approvals' => ['root@gluetun']]],
        'moves' => [['service' => 'gluetun', 'plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['shape' => 'root', 'approval' => 'root@gluetun', 'grouped' => false])], 'approvals' => ['root@gluetun']]],
    ]));

    expect(whatIsAskedApartOf($report->besides()->installs()->asks()))->toBe('gluetun something NET_ADMIN /dev/net/tun root@gluetun grouped|beyond')
        ->and(whatIsAskedApartOf($report->movesInPlace()->asks()))->toBe('gluetun something NET_ADMIN /dev/net/tun root@gluetun alone|beyond');
});

it('refuses a shape taken or an approval it cannot read, naming the list it came in', function (string $list, array $row, string $named): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), $list => [$row]])))
        ->toThrow(LifecycleIsUnreadable::class, $named);
})->with([
    'shapes that are not a list' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => 'gluetun'], '`installing`'],
    'a shape that is not a table' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => ['gluetun']], '`installing`'],
    'a shape with no service' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['service' => ' '])]], '`installing`'],
    'grants that are not a list' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['grants' => 'NET_ADMIN'])]], '`installing`'],
    'a device that is not text' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['devices' => [3]])]], '`installing`'],
    'grouped that is not a flag' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['grouped' => 'yes'])]], '`installing`'],
    'no approval line' => ['installing', ['plugin' => 'plugin-gluetun', 'taking' => [aShapeTakenAsSent(['approval' => ''])]], '`installing`'],
    'approvals that are not a list' => ['installing', ['plugin' => 'plugin-gluetun', 'approvals' => 'egress-guard@gluetun'], '`installing`'],
    'a blank approval' => ['installing', ['plugin' => 'plugin-gluetun', 'approvals' => [' ']], '`installing`'],
    'a move\'s approval that is not text' => ['moves', ['service' => 'gluetun', 'plugin' => 'plugin-gluetun', 'approvals' => [3]], '`moves`'],
]);

it('reads a condition, a state and a need this app has no word for as something, the service as not back', function (): void {
    expect(theRestartRead([
        ...aRestartInFull(),
        'condition' => 'fine',
        'services' => [aServiceItWaitedFor(['state' => 'resting'])],
        'plan' => aPlanInFull(['filtered' => [[...aServiceThePlanLeftOut(), 'needs' => 'money']]]),
    ]))->toContain(' / something / not back Sonarr:something / left out qBittorrent:something / ');
});

it('reads what a start left running that is not as the stack is written', function (): void {
    $left = Lifecycles::in(lifecycleSaying([...aRestartInFull(),
        'unwatched' => 'Live TV does not play in a web browser for now.',
        'outside_fence' => ['caddy', 'door'],
        'left_over' => [
            ['service' => 'readarr', 'remove' => 'docker rm --force 0123456789ab', 'cut_off' => true],
            ['service' => 'whisparr', 'remove' => 'docker rm --force c09876543210'],
            ['service' => 'mylar', 'remove' => 'docker rm --force 1111', 'cut_off' => false],
        ],
    ]))->besides()->left();

    expect($left->whatTheHouseholdMisses())->toBe('Live TV does not play in a web browser for now.')
        ->and(array_map(static fn(ServiceId $service): string => $service->named(), [...$left->runningOutsideTheirFence()]))->toBe(['caddy', 'door'])
        ->and(array_map(static fn(AContainerLeftOver $container): array => [$container->service(), $container->removedWith(), $container->lostItsNetwork()], [...$left]))->toBe([
            ['readarr', 'docker rm --force 0123456789ab', true],
            ['whisparr', 'docker rm --force c09876543210', false],
            ['mylar', 'docker rm --force 1111', false],
        ]);
});

it('reads nothing left where the stack said nothing of it', function (): void {
    $left = Lifecycles::in(lifecycleSaying(aRestartInFull()))->besides()->left();

    expect($left->whatTheHouseholdMisses())->toBe('')
        ->and([...$left->runningOutsideTheirFence()])->toBe([])
        ->and([...$left])->toBe([]);
});

it('refuses what a start left that it cannot read', function (string $field, mixed $said): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), $field => $said])))
        ->toThrow(LifecycleIsUnreadable::class, sprintf('`%s`', $field));
})->with([
    'words that are not text' => ['unwatched', 7],
    'services outside a fence that are not a list' => ['outside_fence', 'caddy'],
    'a service outside its fence named blank' => ['outside_fence', [' ']],
    'containers that are not a list' => ['left_over', 'readarr'],
    'a container that is not a table' => ['left_over', ['readarr']],
    'a container with no command' => ['left_over', [['service' => 'readarr']]],
    'a container cut off in a word' => ['left_over', [['service' => 'readarr', 'remove' => 'docker rm', 'cut_off' => 'yes']]],
]);

it('reads a command as failed for any status but zero, with what it wrote, and never for a rehearsal', function (array $sent, bool $failed, string $wrote): void {
    $came = Lifecycles::in(lifecycleSaying([...aRestartInFull(), ...$sent]))->naming(TheMovesInPlace::none())->ended();

    expect([$came->hasFailed(), $came->wrote()])->toBe([$failed, $wrote]);
})->with([
    'zero' => [['status' => 0], false, ''],
    'one, with what it wrote' => [['status' => 1, 'compose_said' => 'no such image'], true, 'no such image'],
    'one, with nothing written' => [['status' => 1], true, ''],
    'none, a signal having ended it' => [['status' => null], true, ''],
    'a rehearsal' => [['rehearsed' => true, 'status' => null], false, ''],
]);

it('refuses a status or a last word of the command it cannot read', function (array $sent, string $field): void {
    expect(static fn(): WhatTheVerbCameTo => Lifecycles::in(lifecycleSaying([...aRestartInFull(), ...$sent])))->toThrow(LifecycleIsUnreadable::class, $field);
})->with([
    'a status that is not a number' => [['status' => 'one'], '`status`'],
    'words that are not text' => [['status' => 1, 'compose_said' => 3], '`compose_said`'],
]);

it('reads each service that did not stay up, how, what the stack says of its disk and its last lines', function (): void {
    $known = [
        ['service' => 'radarr', 'name' => 'Radarr', 'how' => 'keeps-restarting', 'because' => 'its disk is nearly full', 'said' => ['first', 'last']],
        ['service' => 'sonarr', 'name' => 'Sonarr', 'how' => 'stopped'],
        ['service' => 'bazarr', 'name' => 'Bazarr', 'how' => 'undecided'],
    ];
    $sent = [...$known, ['service' => 'lidarr', 'name' => 'Lidarr', 'how' => 'a-word-of-tomorrow']];
    $fell = [...Lifecycles::in(lifecycleSaying([...aRestartInFull(), 'down' => $sent]))->besides()->fell()];

    expect(array_map(static fn(AServiceThatDidNotStayUp $one): array => [$one->name(), $one->how(), $one->disk(), [...$one->wrote()]], $fell))->toBe([
        ['Radarr', HowAServiceFell::KeepsRestarting, 'its disk is nearly full', ['first', 'last']],
        ['Sonarr', HowAServiceFell::Stopped, '', []],
        ['Bazarr', HowAServiceFell::Undecided, '', []],
        ['Lidarr', HowAServiceFell::Something, '', []],
    ])
        ->and(WhatTheContractAccepts::complaintsAbout('LifecycleEnvelope', ['kind' => 'lifecycle', 'data' => [...aRestartInFull(), 'down' => $known]]))->toBe([])
        ->and(Lifecycles::in(lifecycleSaying(aRestartInFull()))->besides()->fell())->toHaveCount(0);
});
