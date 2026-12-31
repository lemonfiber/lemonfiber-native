<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowExtendingItIsGoing;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Operator\Internal\Screens\WhatExtendsThisStack;
use Tests\Support\APluginAsItArrives;
use Tests\Support\Fakes\AStackThatExtendsItself;
use Tests\Support\Fakes\AStackThatSaysWhatIsComingDown;
use Tests\Support\ThePluginsScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

// Before a plugin is installed, updated or removed, the operator reads which
// services stop for it and what was still coming down in them.

/** The screen with that act rehearsed, and the stack answering this about what is still coming down. */
function theActRehearsed(string $act, ThePlugins $reading, AStackThatSaysWhatIsComingDown $interrupting): WhatExtendsThisStack
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('p', Nonce::SHORTEST))),
        StackName::of('The attic'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
    $screen = ThePluginsScreen::on($stack, AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::done($reading)), interrupting: $interrupting);

    if ($act === 'install') {
        $screen->source = 'tdarr';
        $screen->rehearse();

        return $screen;
    }

    $screen->answer();
    $screen->actOnTheRow($act, 0);

    return $screen;
}

/** @return list<list<string>> the services each question named */
function theServicesAskedAbout(AStackThatSaysWhatIsComingDown $interrupting): array
{
    return array_map(static function (WhatAStopReaches $reach): array {
        $named = [];

        foreach ($reach->services() as $service) {
            $named[] = $service->named();
        }

        return $named;
    }, $interrupting->asked());
}

/** What the stack says of rehearsing that act, each stopping something. */
function aReadingThatStopsSomething(string $act): ThePlugins
{
    return match ($act) {
        'install' => APluginAsItArrives::aReadingRestarting('gluetun', 'qbittorrent'),
        'update' => APluginAsItArrives::anUpdateReadingRestarting('gluetun', 'tdarr'),
        default => APluginAsItArrives::theRemovalReading(),
    };
}

/** A download still coming down, as the question before the yes says it. */
function aDownloadStillComing(string $name, int $progress, string $by): string
{
    $client = __($by);
    $line = __('health.coming.line', ['name' => $name, 'progress' => $progress, 'by' => is_string($client) ? $client : '']);

    return is_string($line) ? $line : '';
}

dataset('acts that stop something', [
    'an install' => ['install', 'gluetun, qbittorrent'],
    'an update' => ['update', 'tdarr, gluetun'],
    'a removal' => ['remove', 'tdarr'],
]);

it('names each service the act stops and what is still coming down in them, before the yes is offered', function (string $act, string $services): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $screen = theActRehearsed($act, aReadingThatStopsSomething($act), $interrupting);
    $first = WhatTheDeviceWouldDraw::by($screen);
    $second = WhatTheDeviceWouldDraw::by($screen);
    WhatTheDeviceWouldDraw::by($screen);

    expect($first->offers())->not->toContain(__(sprintf('plugins.%s', $act)))
        ->and($second->offers())->toContain(__(sprintf('plugins.%s', $act)))
        ->and($second->offers())->not->toContain(__('health.coming.let_them_finish'))
        ->and($second->said())->toContain(...explode(', ', $services))
        ->and($second->said())->toContain(aDownloadStillComing('A film', 40, 'health.coming.by.usenet'))
        ->and($second->said())->toContain(aDownloadStillComing('A show', 94, 'health.coming.by.torrent'))
        ->and($second->said())->toContain(__('health.coming.interrupts'))
        ->and(theServicesAskedAbout($interrupting))->toBe([explode(', ', $services)]);
})->with('acts that stop something');

it('adds nothing where nothing is coming down', function (string $act): void {
    $screen = theActRehearsed($act, aReadingThatStopsSomething($act), AStackThatSaysWhatIsComingDown::nothing());
    WhatTheDeviceWouldDraw::by($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->offers())->toContain(__(sprintf('plugins.%s', $act)))
        ->and($drawn->said())->not->toContain(__('health.coming.heading'))
        ->and($drawn->said())->not->toContain(__('health.coming.interrupts'))
        ->and($drawn->said())->not->toContain(__('health.coming.unknown'));
})->with('acts that stop something');

it('says it could not find out where the stack cannot be asked, and still offers the act', function (string $act): void {
    $screen = theActRehearsed($act, aReadingThatStopsSomething($act), AStackThatSaysWhatIsComingDown::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));
    WhatTheDeviceWouldDraw::by($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('health.coming.unknown'))
        ->and($drawn->offers())->toContain(__(sprintf('plugins.%s', $act)));
})->with('acts that stop something');

it('asks nothing and adds nothing where an install stops no service', function (): void {
    $interrupting = AStackThatSaysWhatIsComingDown::twoDownloads();
    $drawn = WhatTheDeviceWouldDraw::by(theActRehearsed('install', APluginAsItArrives::theReading(), $interrupting));

    expect($interrupting->asked())->toBe([])
        ->and($drawn->offers())->toContain(__('plugins.install'))
        ->and($drawn->said())->not->toContain(__('plugins.starts_again'))
        ->and($drawn->said())->not->toContain(__('health.coming.heading'));
});

it('lets go of what one act interrupts with its rehearsal', function (): void {
    $screen = theActRehearsed('remove', APluginAsItArrives::theRemovalReading(), AStackThatSaysWhatIsComingDown::twoDownloads());
    WhatTheDeviceWouldDraw::by($screen);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->backToThePlugins();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__('health.coming.interrupts'))
        ->and($screen->whatItInterrupts())->toBeNull()
        ->and($screen->stillAsksWhatItInterrupts())->toBeFalse();
});

it('names a client that did not say what it is downloading, and offers no waiting for it', function (string $act): void {
    $screen = theActRehearsed($act, aReadingThatStopsSomething($act), AStackThatSaysWhatIsComingDown::besideTheSilent());
    WhatTheDeviceWouldDraw::by($screen);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('health.coming.unsaid.silent', ['service' => 'sabnzbd']), __('health.coming.unsaid.unasked', ['service' => 'deluge']), __('health.coming.interrupts_untold'))
        ->and($drawn->offers())->toContain(__(sprintf('plugins.%s', $act)))
        ->and($drawn->offers())->not->toContain(__('health.coming.let_them_finish'));
})->with('acts that stop something');
