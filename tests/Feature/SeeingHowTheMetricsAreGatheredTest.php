<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMetricsTarget;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowMuchTheMetricsHold;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SizeUnit;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\TheMetricsTargets;
use Modules\Kernel\Api\TheSeriesMissing;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\HowTheMetricsAreGathered;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatGathersMetrics;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_THE_METRICS_ARE_READ = 1_795_563_600;

function theMetricsStack(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/**
 * @param array<string, string> $with
 */
function aMetricsLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** The pipeline as `$stands` says, hosted: jellyfin answering, qbittorrent down missing a series, caddy not watched, and the store's size. */
function metricsAs(WhereTheMetricsStand $stands = WhereTheMetricsStand::Partial, bool $hosted = true): TheMetricsPipeline
{
    return TheMetricsPipeline::reported(
        $stands,
        hosted: $hosted,
        targets: TheMetricsTargets::these(
            AMetricsTarget::scraped('jellyfin', WhetherATargetAnswers::Up, WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_METRICS_ARE_READ - 7_200)), TheSeriesMissing::of(), 0, ''),
            AMetricsTarget::scraped('qbittorrent', WhetherATargetAnswers::Down, WhenItSays::unsaid(), TheSeriesMissing::of('qbittorrent_torrents', 'qbittorrent_speed'), 3, 'connection refused'),
            AMetricsTarget::scraped('caddy', WhetherATargetAnswers::Unmonitored, WhenItSays::unsaid(), TheSeriesMissing::of(), 0, ''),
        ),
        held: HowMuchTheMetricsHold::of(keepDays: 30, bytes: 5_000_000, projectedBytes: 3_000_000_000),
        rehearsed: false,
    );
}

function theMetricsScreen(AStackThatGathersMetrics $reading, bool $signedIn = true): HowTheMetricsAreGathered
{
    $stack = theMetricsStack();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new HowTheMetricsAreGathered(
        $reading,
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(WHEN_THE_METRICS_ARE_READ)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theMetricsStack()->id()->stored(), AStacksScreen::Metrics->value)), 'class'))->toBe(HowTheMetricsAreGathered::class);
});

it('shows each service as answering, down or not watched, with when it was last gathered, and a down one with its remedy and what it said', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())))->said();

    expect($said)->toContain('jellyfin')
        ->and($said)->toContain(sprintf('%s · %s', aMetricsLine('metrics.target.up'), aMetricsLine('metrics.targets.last_scrape', ['ago' => trans_choice('health.ago.hours', 2)])))
        ->and($said)->toContain('qbittorrent')
        ->and($said)->toContain(sprintf('%s · %s', aMetricsLine('metrics.target.down'), aMetricsLine('metrics.targets.never')))
        ->and($said)->toContain(aMetricsLine('metrics.targets.down_remedy', ['service' => 'qbittorrent']))
        ->and($said)->toContain(aMetricsLine('metrics.targets.why', ['why' => 'connection refused']))
        ->and($said)->toContain(aMetricsLine('metrics.targets.missing', ['series' => 'qbittorrent_torrents, qbittorrent_speed']))
        ->and($said)->toContain(trans_choice('metrics.targets.dropped', 3))
        ->and($said)->toContain('caddy')
        ->and($said)->toContain(sprintf('%s · %s', aMetricsLine('metrics.target.unmonitored'), aMetricsLine('metrics.targets.never')))
        ->and($said)->not->toContain(aMetricsLine('metrics.targets.down_remedy', ['service' => 'jellyfin']))
        ->and($said)->not->toContain(aMetricsLine('metrics.targets.down_remedy', ['service' => 'caddy']));
});

it('shows how many days the store keeps, what it holds and what it is projected to hold', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())))->said();

    expect($said)->toContain(aMetricsLine('metrics.store.kept_for', ['days' => '30']))
        ->and($said)->toContain(aMetricsLine('metrics.store.holds', ['figure' => '5', 'unit' => aMetricsLine(SizeUnit::Megabytes->saidOnTheScreen())]))
        ->and($said)->toContain(aMetricsLine('metrics.store.projected', ['figure' => '3', 'unit' => aMetricsLine(SizeUnit::Gigabytes->saidOnTheScreen())]));
});

it('says each state the pipeline can be in as itself, with what to do about it', function (WhereTheMetricsStand $stands): void {
    expect(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs($stands))))->said())
        ->toContain(aMetricsLine($stands->saidOnTheScreen()))
        ->toContain(aMetricsLine($stands->remedyOnTheScreen()));
})->with(WhereTheMetricsStand::cases());

it('never says the pipeline is healthy while the store cannot be written', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(WhereTheMetricsStand::UnconfiguredStore))))->said();

    expect($said)->toContain(aMetricsLine('metrics.state.unconfigured-store'))
        ->and($said)->not->toContain(aMetricsLine('metrics.state.healthy'));
});

it('says whether this machine runs the scraper', function (): void {
    expect(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())))->said())->toContain(aMetricsLine('metrics.hosted'))
        ->and(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(hosted: false))))->said())->toContain(aMetricsLine('metrics.not_hosted'));
});

it('says where the stack runs no service yet', function (): void {
    $empty = TheMetricsPipeline::reported(WhereTheMetricsStand::Unconfigured, hosted: false, targets: TheMetricsTargets::these(), held: HowMuchTheMetricsHold::of(30, 0, 0), rehearsed: false);

    expect(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with($empty)))->said())->toContain(aMetricsLine('metrics.targets.none'));
});

it('asks for a session rather than the metrics where this device holds none', function (): void {
    $reading = AStackThatGathersMetrics::with(metricsAs());
    $screen = theMetricsScreen($reading, signedIn: false);

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($reading->asked())->toBe(0);
});

it('says what stood in the way where the stack could not be asked', function (): void {
    $screen = theMetricsScreen(AStackThatGathersMetrics::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));

    expect($screen->answer()->went->cameBack())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aMetricsLine(KindOfObstacle::StackDidNotAnswer->said()));
});

it('asks once a frame, and again when asked again', function (): void {
    $reading = AStackThatGathersMetrics::with(metricsAs());
    $screen = theMetricsScreen($reading);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($reading->asked())->toBe(1);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($reading->asked())->toBe(2);
});
