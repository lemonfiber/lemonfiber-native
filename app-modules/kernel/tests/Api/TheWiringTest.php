<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_keys;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\HowDriftWasJudged;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\TheWiring;
use Modules\Kernel\Api\TheWiringSaysNothing;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhatToDoAboutWiring;
use Modules\Kernel\Api\WhereAConnectionStands;

use function sprintf;

/** A connection that turned out as given, breaking nothing. */
function aConnectionThat(HowAConnectionEnded $ended, string $connection = 'SABnzbd into Sonarr'): AConnection
{
    return AConnection::of($connection, WhatItWouldBreak::nothing(), $ended);
}

it('keeps every connection in the stack\'s order, with how drift was judged and whether it only said so', function (): void {
    $wiring = TheWiring::rehearsed(
        HowDriftWasJudged::Unassessable,
        ...['a' => aConnectionThat(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)), 'b' => aConnectionThat(HowAConnectionEnded::failed('401 Unauthorized'), 'qBittorrent into Radarr')],
    );
    $connections = [];

    foreach ($wiring as $connection) {
        $connections[] = $connection->connection();
    }

    expect($wiring->judged())->toBe(HowDriftWasJudged::Unassessable)
        ->and($wiring->wasRehearsed())->toBeTrue()
        ->and(TheWiring::written(HowDriftWasJudged::Assessed)->wasRehearsed())->toBeFalse()
        ->and($connections)->toBe(['SABnzbd into Sonarr', 'qBittorrent into Radarr'])
        ->and(array_keys(iterator_to_array($wiring, preserve_keys: true)))->toBe([0, 1])
        ->and($wiring)->toHaveCount(2);

    $written = TheWiring::written(
        HowDriftWasJudged::Assessed,
        ...['a' => aConnectionThat(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)), 'b' => aConnectionThat(HowAConnectionEnded::failed('401 Unauthorized'), 'qBittorrent into Radarr')],
    );

    expect(array_keys(iterator_to_array($written, preserve_keys: true)))->toBe([0, 1]);
});

it('keeps what a connection connects, how serious it is, and how it ended, and refuses one that will not say what it connects', function (): void {
    $breaks = WhatItWouldBreak::warning('Downloads never reach the library', 'Point Sonarr at the download folder again');
    $ended = HowAConnectionEnded::plainly(WhereAConnectionStands::Drifted);
    $connection = AConnection::of('SABnzbd into Sonarr', $breaks, $ended);

    expect([$connection->connection(), $connection->breaks(), $connection->ended()])->toBe(['SABnzbd into Sonarr', $breaks, $ended])
        ->and(static fn(): AConnection => AConnection::of(' ', $breaks, $ended))->toThrow(TheWiringSaysNothing::class, '`connection`');
});

it('says what a warning breaks and what puts it right, and refuses a warning missing either', function (): void {
    $warning = WhatItWouldBreak::warning('Downloads never reach the library', 'Point Sonarr at the download folder again');
    $nothing = WhatItWouldBreak::nothing();

    expect([$warning->isAWarning(), $warning->breakage(), $warning->remediation()])->toBe([true, 'Downloads never reach the library', 'Point Sonarr at the download folder again'])
        ->and([$nothing->isAWarning(), $nothing->breakage(), $nothing->remediation()])->toBe([false, '', ''])
        ->and(static fn(): WhatItWouldBreak => WhatItWouldBreak::warning(' ', 'Point it again'))->toThrow(TheWiringSaysNothing::class, '`breakage`')
        ->and(static fn(): WhatItWouldBreak => WhatItWouldBreak::warning('It breaks', ''))->toThrow(TheWiringSaysNothing::class, '`remediation`');
});

it('carries nothing beside a state that says nothing more', function (WhereAConnectionStands $state): void {
    $ended = HowAConnectionEnded::plainly($state);

    expect([$ended->state(), $ended->said(), $ended->ours(), $ended->yours()])->toBe([$state, '', '', '']);
})->with([
    WhereAConnectionStands::Wired, WhereAConnectionStands::AlreadyWired, WhereAConnectionStands::Drifted, WhereAConnectionStands::Stale,
    WhereAConnectionStands::Adopted, WhereAConnectionStands::Unmanaged, WhereAConnectionStands::WouldAdopt, WhereAConnectionStands::Kept,
    WhereAConnectionStands::TakenBack, WhereAConnectionStands::WouldTakeBack,
]);

it('carries the reason for a connection observed, unmatched, left off, skipped or refused, and refuses a blank one', function (WhereAConnectionStands $state): void {
    $ended = HowAConnectionEnded::because($state, 'The operator declared it unmanaged');

    expect([$ended->state(), $ended->said(), $ended->ours(), $ended->yours()])->toBe([$state, 'The operator declared it unmanaged', '', ''])
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::because($state, ' '))->toThrow(TheWiringSaysNothing::class, '`reason`');
})->with([WhereAConnectionStands::Observed, WhereAConnectionStands::Unmatched, WhereAConnectionStands::LeftOff, WhereAConnectionStands::Skipped, WhereAConnectionStands::Refused]);

it('refuses a state built through a constructor that does not carry what it says', function (WhereAConnectionStands $state, string $through): void {
    $building = $through === 'plainly'
        ? static fn(): HowAConnectionEnded => HowAConnectionEnded::plainly($state)
        : static fn(): HowAConnectionEnded => HowAConnectionEnded::because($state, 'a reason');

    expect($building)->toThrow(TheWiringSaysNothing::class, sprintf('`%s`', $state->value));
})->with([
    [WhereAConnectionStands::Failed, 'plainly'], [WhereAConnectionStands::Skipped, 'plainly'], [WhereAConnectionStands::Unmatched, 'plainly'], [WhereAConnectionStands::Conflicted, 'plainly'],
    [WhereAConnectionStands::WouldWire, 'plainly'], [WhereAConnectionStands::Restarted, 'plainly'], [WhereAConnectionStands::Wired, 'because'], [WhereAConnectionStands::Failed, 'because'],
]);

it('carries the stack\'s words on the service a restart left as it was, and none where it said none', function (): void {
    $restarted = HowAConnectionEnded::restarted(' sabnzbd was left as it was ');

    expect([$restarted->state(), $restarted->left(), $restarted->said()])->toBe([WhereAConnectionStands::Restarted, 'sabnzbd was left as it was', ''])
        ->and(HowAConnectionEnded::restarted('')->left())->toBe('')
        ->and(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)->left())->toBe('');
});

it('keeps every service a stop of a part it could not claim back left running, and none until told', function (): void {
    $unstopped = TheServicesLeftRunning::these(AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer the stop'));
    $wiring = TheWiring::written(HowDriftWasJudged::Assessed, aConnectionThat(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)));
    $leaving = TheWiring::rehearsed(HowDriftWasJudged::Unassessable, aConnectionThat(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)))->leaving($unstopped);

    expect($wiring->unstopped())->toHaveCount(0)
        ->and($leaving->unstopped())->toBe($unstopped)
        ->and([$leaving->judged(), $leaving->wasRehearsed(), $leaving->count()])->toBe([HowDriftWasJudged::Unassessable, true, 1]);
});

it('carries a service\'s rejection in its own words, and refuses a failure without them', function (): void {
    $failed = HowAConnectionEnded::failed('401 Unauthorized: the API key is wrong');

    expect([$failed->state(), $failed->said(), $failed->ours(), $failed->yours()])->toBe([WhereAConnectionStands::Failed, '401 Unauthorized: the API key is wrong', '', ''])
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::failed(''))->toThrow(TheWiringSaysNothing::class, '`detail`')
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::failed('   '))->toThrow(TheWiringSaysNothing::class, '`detail`');
});

it('carries lemonfiber\'s value beside the operator\'s, and refuses a conflict without lemonfiber\'s', function (): void {
    $conflicted = HowAConnectionEnded::conflicted('/downloads', '/mnt/downloads');
    $wouldWire = HowAConnectionEnded::wouldWire('', '/mnt/old');

    expect([$conflicted->state(), $conflicted->said(), $conflicted->ours(), $conflicted->yours()])->toBe([WhereAConnectionStands::Conflicted, '', '/downloads', '/mnt/downloads'])
        ->and([$wouldWire->state(), $wouldWire->ours(), $wouldWire->yours()])->toBe([WhereAConnectionStands::WouldWire, '', '/mnt/old'])
        ->and(HowAConnectionEnded::conflicted('/downloads', '')->yours())->toBe('')
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::conflicted(' ', '/mnt/downloads'))->toThrow(TheWiringSaysNothing::class, '`ours`');
});

it('carries the credential a connection waits for a grant of and the command that grants it, and refuses either blank', function (): void {
    $waiting = HowAConnectionEnded::notGranted('plex.token', 'lemonfiber credentials --grant plex.token@tdarr');

    expect([$waiting->state(), $waiting->credential(), $waiting->cure()])->toBe([WhereAConnectionStands::NotGranted, 'plex.token', 'lemonfiber credentials --grant plex.token@tdarr'])
        ->and(HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)->credential())->toBe('')
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::notGranted(' ', 'lemonfiber credentials --grant plex.token@tdarr'))->toThrow(TheWiringSaysNothing::class, '`credential`')
        ->and(static fn(): HowAConnectionEnded => HowAConnectionEnded::notGranted('plex.token', ''))->toThrow(TheWiringSaysNothing::class, '`cure`');
});

it('asks for a wiring run and a choice of filler by lemonfiber\'s names for them', function (): void {
    expect(WhatToDoAboutWiring::Wire->asked())->toBe('seed')
        ->and(WhatToDoAboutWiring::Fill->asked())->toBe('wiring-fill')
        ->and(WhatToDoAboutWiring::Adopt->asked())->toBe('adopt');
});
