<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMetricsDashboard;
use Modules\Kernel\Api\AMetricsTarget;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowMuchTheMetricsHold;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SizeUnit;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheDashboardsNamed;
use Modules\Kernel\Api\TheMetricsDashboards;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\TheMetricsTargets;
use Modules\Kernel\Api\ThePanelsDrawingNothing;
use Modules\Kernel\Api\TheSeriesMissing;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhoDrawsTheDashboards;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\HowTheMetricsAreGathered;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\ACodeOfWhatItWasGiven;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatGathersMetrics;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\PagesThatOpen;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_THE_METRICS_ARE_READ = 1_795_563_600;

/** Where the web console draws the stack's own dashboard, in these tests. */
const WHERE_THE_STACK_DASHBOARD_IS_DRAWN = 'https://loft.home.arpa:8443/metrics/stack';

/** Where the web console draws the downloads dashboard, in these tests. */
const WHERE_THE_DOWNLOADS_DASHBOARD_IS_DRAWN = 'https://loft.home.arpa:8443/metrics/downloads';

/** Why the stack gives no dashboard an address, in these tests. */
const WHY_NO_DASHBOARD_IS_ADDRESSED = 'Nothing has served the web interface encrypted on your network yet, so no dashboard has an address another device can open.';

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

/** The pipeline as `$stands` says, hosted: its proof, jellyfin answering, qbittorrent down missing a series, caddy not watched, a dashboard drawing all its panels and one changed by hand with a panel drawing nothing, each with its address on the web console unless `$addressed` says not, drawn by Grafana holding one not as generated, and the store's size. */
function metricsAs(WhereTheMetricsStand $stands = WhereTheMetricsStand::Partial, bool $hosted = true, ?WhoDrawsTheDashboards $renderer = null, bool $addressed = true): TheMetricsPipeline
{
    return TheMetricsPipeline::reported(
        $stands,
        proof: ItsProof::of(WhatTheProofSays::Unproven, 'the scrape targets and the store', WhenItSays::unsaid(), 'qbittorrent did not answer'),
        hosted: $hosted,
        targets: TheMetricsTargets::these(
            AMetricsTarget::scraped('jellyfin', WhetherATargetAnswers::Up, WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_METRICS_ARE_READ - 7_200)), TheSeriesMissing::of(), 0, ''),
            AMetricsTarget::scraped('qbittorrent', WhetherATargetAnswers::Down, WhenItSays::unsaid(), TheSeriesMissing::of('qbittorrent_torrents', 'qbittorrent_speed'), 3, 'connection refused'),
            AMetricsTarget::scraped('caddy', WhetherATargetAnswers::Unmonitored, WhenItSays::unsaid(), TheSeriesMissing::of(), 0, ''),
        ),
        dashboards: TheMetricsDashboards::drawnBy(
            $renderer ?? WhoDrawsTheDashboards::thePlugin('grafana', TheDashboardsNamed::of('downloads')),
            $addressed ? '' : WHY_NO_DASHBOARD_IS_ADDRESSED,
            AMetricsDashboard::standing('stack', 'The stack', ThePanelsDrawingNothing::of(), changedByHand: false, address: $addressed ? AnAddressToHand::at(WHERE_THE_STACK_DASHBOARD_IS_DRAWN, '') : AnAddressToHand::none()),
            AMetricsDashboard::standing('downloads', 'Downloads', ThePanelsDrawingNothing::of('Torrents active', 'Download speed'), changedByHand: true, address: $addressed ? AnAddressToHand::at(WHERE_THE_DOWNLOADS_DASHBOARD_IS_DRAWN, '') : AnAddressToHand::none()),
        ),
        held: HowMuchTheMetricsHold::of(keepDays: 30, bytes: 5_000_000, projectedBytes: 3_000_000_000),
        rehearsed: false,
    );
}

function theMetricsScreen(AStackThatGathersMetrics $reading, bool $signedIn = true, ?ACodeOfWhatItWasGiven $encoding = null, ?PagesThatOpen $pages = null): HowTheMetricsAreGathered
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
        $encoding ?? ACodeOfWhatItWasGiven::working(),
        $pages ?? new PagesThatOpen(),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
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

it('shows the proof of the pipeline, each dashboard with each panel drawing nothing, one changed by hand with what puts it back, and what draws them', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())))->said();

    expect($said)->toContain(
        aMetricsLine(WhatTheProofSays::Unproven->saidOnTheScreen()),
        aMetricsLine('automations.against', ['against' => 'the scrape targets and the store']),
        'qbittorrent did not answer',
        'The stack',
        'Downloads',
        aMetricsLine('metrics.dashboards.empty', ['panels' => 'Torrents active, Download speed']),
        aMetricsLine('metrics.dashboards.changed_by_hand'),
        aMetricsLine('metrics.renderer.draws', ['plugin' => 'grafana']),
        aMetricsLine('metrics.renderer.not_as_generated', ['dashboards' => 'downloads']),
    )->and(array_count_values($said)[aMetricsLine('metrics.dashboards.changed_by_hand')])->toBe(1)
        ->and(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(renderer: WhoDrawsTheDashboards::thePlugin('grafana', TheDashboardsNamed::of())))))->said())
        ->not->toContain(aMetricsLine('metrics.renderer.not_as_generated', ['dashboards' => '']))
        ->and(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(renderer: WhoDrawsTheDashboards::nobody()))))->said())
        ->toContain(aMetricsLine('metrics.renderer.none'));
});

it('says the dashboards are drawn on the web console, and offers opening each there at the address the stack gave, with a code of it', function (): void {
    $encoding = ACodeOfWhatItWasGiven::working();
    $drawn = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs()), encoding: $encoding));

    expect($drawn->said())->toContain(aMetricsLine('metrics.dashboards.drawn_on_the_web'), WHERE_THE_STACK_DASHBOARD_IS_DRAWN, WHERE_THE_DOWNLOADS_DASHBOARD_IS_DRAWN, aMetricsLine('metrics.dashboards.scan'))
        ->and(array_count_values($drawn->offers())[aMetricsLine('metrics.dashboards.open')])->toBe(2)
        ->and($drawn->said())->not->toContain(aMetricsLine('metrics.dashboards.no_address'))
        ->and($encoding->carried())->toBe([WHERE_THE_STACK_DASHBOARD_IS_DRAWN, WHERE_THE_DOWNLOADS_DASHBOARD_IS_DRAWN]);
});

it('says where an address could not be drawn as a code', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs()), encoding: ACodeOfWhatItWasGiven::drawingNothing()))->said();

    expect(array_count_values($said)[aMetricsLine('metrics.dashboards.no_code')])->toBe(2);
});

it('opens the dashboard asked for at the address the stack gave, and says so where the phone would not', function (): void {
    $pages = new PagesThatOpen();
    $opened = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs()), pages: $pages);
    $opened->openTheDashboard('downloads');
    $refused = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs()), pages: PagesThatOpen::wouldNot());
    $refused->openTheDashboard('stack');
    $wouldNotOpen = $refused->wouldNotOpen;
    $said = WhatTheDeviceWouldDraw::by($refused)->said();

    expect($pages->pagesOpened())->toBe([WHERE_THE_DOWNLOADS_DASHBOARD_IS_DRAWN])
        ->and($opened->wouldNotOpen)->toBe('')
        ->and($wouldNotOpen)->toBe('stack')
        ->and(array_count_values($said)[aMetricsLine('metrics.dashboards.would_not_open')])->toBe(1);
});

it('opens nothing for a dashboard it has no address for, or one the stack did not name', function (): void {
    $pages = new PagesThatOpen();
    $unaddressed = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(addressed: false)), pages: $pages);
    $unaddressed->openTheDashboard('stack');
    $unnamed = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs()), pages: $pages);
    $unnamed->openTheDashboard('nowhere');

    expect($pages->pagesOpened())->toBe([])
        ->and($unaddressed->wouldNotOpen)->toBe('')
        ->and($unnamed->wouldNotOpen)->toBe('');
});

it('says in the words of the stack why no dashboard has an address, and offers no opening and draws no code', function (): void {
    $encoding = ACodeOfWhatItWasGiven::working();
    $drawn = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs(addressed: false)), encoding: $encoding));

    expect($drawn->said())->toContain(aMetricsLine('metrics.dashboards.drawn_on_the_web'), WHY_NO_DASHBOARD_IS_ADDRESSED)
        ->and(array_count_values($drawn->said())[aMetricsLine('metrics.dashboards.no_address')])->toBe(2)
        ->and($drawn->offers())->not->toContain(aMetricsLine('metrics.dashboards.open'))
        ->and($drawn->said())->not->toContain(aMetricsLine('metrics.dashboards.scan'))
        ->and($encoding->carried())->toBe([]);
});

it('offers writing the targets and dashboards again and the proof, each saying first what it does', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())));

    expect($drawn->offers())->toContain(aMetricsLine('metrics.now.regenerate'), aMetricsLine('metrics.now.prove'))
        ->and($drawn->said())->toContain(aMetricsLine('metrics.now.regenerating_puts_back'), aMetricsLine('metrics.now.the_proof_checks'));
});

it('writes them again or runs the proof, sends nothing more while it runs, and shows the pipeline as it was left', function (Closure $asking, string $asked): void {
    $gathering = AStackThatGathersMetrics::with(metricsAs())->working(WhatBecameOfTheWork::underway(Job::named(AStackThatGathersMetrics::THE_WORK)), WhatBecameOfTheWork::answered(metricsAs(WhereTheMetricsStand::Healthy)));
    $screen = theMetricsScreen($gathering);
    $asking($screen);
    $screen->regenerate();
    $screen->prove();
    $running = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeTrue()
        ->and($running->said())->toContain(aMetricsLine('metrics.now.running'))
        ->and($running->offers())->not->toContain(aMetricsLine('metrics.now.regenerate'))
        ->and($running->offers())->not->toContain(aMetricsLine('metrics.now.prove'));

    $screen->whileItRuns();

    expect($gathering->asked())->toBe([$asked, 'metrics', sprintf('followed %s', AStackThatGathersMetrics::THE_WORK)])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aMetricsLine('metrics.state.healthy'));
})->with([
    'writing them again' => [static fn(HowTheMetricsAreGathered $screen) => $screen->regenerate(), 'regenerate'],
    'the proof' => [static fn(HowTheMetricsAreGathered $screen) => $screen->prove(), 'prove'],
]);

it('draws a refusal in the stack\'s own words, says where the stack no longer says what came of it, and what stood in the way', function (): void {
    $refused = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())->working(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('no renderer is settled', 'Nothing draws the dashboards.', WhatTheRefusalNamed::nothing())), WhatBecameOfTheWork::noOutcome()));
    $refused->regenerate();
    $ended = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())->working(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()));
    $ended->prove();
    $met = theMetricsScreen(AStackThatGathersMetrics::with(metricsAs())->working(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), WhatBecameOfTheWork::noOutcome()));
    $met->prove();

    expect(WhatTheDeviceWouldDraw::by($refused)->said())->toContain(aMetricsLine('metrics.now.refused'), 'no renderer is settled')
        ->and(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(aMetricsLine('metrics.now.no_outcome'))
        ->and(WhatTheDeviceWouldDraw::by($met)->said())->toContain(aMetricsLine(KindOfObstacle::StackDidNotAnswer->said()));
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
    $empty = TheMetricsPipeline::reported(
        WhereTheMetricsStand::Unconfigured,
        proof: ItsProof::of(WhatTheProofSays::Unknown, 'the scrape targets and the store', WhenItSays::unsaid(), ''),
        hosted: false,
        targets: TheMetricsTargets::these(),
        dashboards: TheMetricsDashboards::drawnBy(WhoDrawsTheDashboards::nobody(), ''),
        held: HowMuchTheMetricsHold::of(30, 0, 0),
        rehearsed: false,
    );

    expect(WhatTheDeviceWouldDraw::by(theMetricsScreen(AStackThatGathersMetrics::with($empty)))->said())->toContain(aMetricsLine('metrics.targets.none'), aMetricsLine('metrics.dashboards.none'), aMetricsLine('metrics.renderer.none'));
});

it('asks for a session rather than the metrics where this device holds none', function (): void {
    $reading = AStackThatGathersMetrics::with(metricsAs());
    $screen = theMetricsScreen($reading, signedIn: false);

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($reading->asked())->toBe([]);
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

    expect($reading->asked())->toBe(['metrics']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($reading->asked())->toBe(['metrics', 'metrics']);
});
