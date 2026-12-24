<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMetricsDashboard;
use Modules\Kernel\Api\AMetricsTarget;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\GatheringMetrics;
use Modules\Kernel\Api\GatheringWhatIsMeasured;
use Modules\Kernel\Api\HowMuchTheMetricsHold;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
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
use Modules\Kernel\Api\WhatTheMetricsSay;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhoDrawsTheDashboards;
use Modules\Sdk\Api\MetricsPipelines;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatGathersMetrics;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When a target was last scraped in these tests. */
const WHEN_A_TARGET_WAS_LAST_SCRAPED = 1_795_560_000;

/** Where the web console draws the stack's own dashboard, in these tests. */
const WHERE_THE_STACK_DASHBOARD_ANSWERS = 'https://loft.home.arpa:8443/metrics/stack';

/** Where the web console draws the downloads dashboard, in these tests. */
const WHERE_THE_DOWNLOADS_DASHBOARD_ANSWERS = 'https://loft.home.arpa:8443/metrics/downloads';

/** Why the stack gives no dashboard an address, in these tests. */
const WHY_NO_DASHBOARD_HAS_AN_ADDRESS = 'Nothing has served the web interface encrypted on your network yet, so no dashboard has an address another device can open.';

function aStackGatheringMetrics(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: partly working and unproven, hosted, one target up, one down missing a series, one unmonitored, two dashboards each with its address on the web console, and the renderer holding one not as generated. */
function theSameMetricsPipeline(): TheMetricsPipeline
{
    return TheMetricsPipeline::reported(
        WhereTheMetricsStand::Partial,
        proof: ItsProof::of(WhatTheProofSays::Unproven, 'the scrape targets and the store', WhenItSays::at(Instant::atEpochSeconds(WHEN_A_TARGET_WAS_LAST_SCRAPED)), 'qbittorrent did not answer'),
        hosted: true,
        targets: TheMetricsTargets::these(
            AMetricsTarget::scraped('jellyfin', WhetherATargetAnswers::Up, WhenItSays::at(Instant::atEpochSeconds(WHEN_A_TARGET_WAS_LAST_SCRAPED)), TheSeriesMissing::of(), 0, ''),
            AMetricsTarget::scraped('qbittorrent', WhetherATargetAnswers::Down, WhenItSays::at(Instant::atEpochSeconds(WHEN_A_TARGET_WAS_LAST_SCRAPED)), TheSeriesMissing::of('qbittorrent_torrents'), 12, 'connection refused'),
            AMetricsTarget::scraped('caddy', WhetherATargetAnswers::Unmonitored, WhenItSays::unsaid(), TheSeriesMissing::of(), 0, ''),
        ),
        dashboards: TheMetricsDashboards::drawnBy(
            WhoDrawsTheDashboards::thePlugin('grafana', TheDashboardsNamed::of('downloads')),
            '',
            AMetricsDashboard::standing('stack', 'The stack', ThePanelsDrawingNothing::of(), changedByHand: false, address: AnAddressToHand::at(WHERE_THE_STACK_DASHBOARD_ANSWERS, '')),
            AMetricsDashboard::standing('downloads', 'Downloads', ThePanelsDrawingNothing::of('Torrents active'), changedByHand: true, address: AnAddressToHand::at(WHERE_THE_DOWNLOADS_DASHBOARD_ANSWERS, '')),
        ),
        held: HowMuchTheMetricsHold::of(keepDays: 30, bytes: 4_096, projectedBytes: 122_880),
        rehearsed: false,
    );
}

/**
 * The `metrics` envelope a stack answers with, matching {@see theSameMetricsPipeline()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfItsMetrics(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'partial',
        'proof' => ['state' => 'unproven', 'against' => 'the scrape targets and the store', 'checked' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'why' => 'qbittorrent did not answer'],
        'hosted' => true,
        'targets' => [
            ['service' => 'jellyfin', 'state' => 'up', 'last_scrape' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'missing' => [], 'dropped' => 0],
            ['service' => 'qbittorrent', 'state' => 'down', 'last_scrape' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'missing' => ['qbittorrent_torrents'], 'dropped' => 12, 'why' => 'connection refused'],
            ['service' => 'caddy', 'state' => 'unmonitored', 'dropped' => 0],
        ],
        'dashboards' => [
            ['name' => 'stack', 'title' => 'The stack', 'drifted' => false, 'address' => WHERE_THE_STACK_DASHBOARD_ANSWERS],
            ['name' => 'downloads', 'title' => 'Downloads', 'empty' => ['Torrents active'], 'drifted' => true, 'address' => WHERE_THE_DOWNLOADS_DASHBOARD_ANSWERS],
        ],
        'renderer' => ['service' => 'grafana', 'drifted' => ['downloads']],
        'keep_days' => 30,
        'bytes' => 4_096,
        'projected_bytes' => 122_880,
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'metrics', 'data' => $data];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): GatheringMetrics>
 */
function everyWayOfAskingAboutTheMetrics(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): GatheringMetrics => $why instanceof Obstacle
            ? AStackThatGathersMetrics::met($why)
            : AStackThatGathersMetrics::with(theSameMetricsPipeline()),
        'the adapter' => static fn(): GatheringMetrics => metricsPipelinesAnswering($answered),
    ];
}

function metricsPipelinesAnswering(MockResponse ...$answered): MetricsPipelines
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new MetricsPipelines(new PinnedClients(), SequencedEntropy::counting());
}

function everythingTheMetricsSay(WhatTheMetricsSay $says): string
{
    return $says->either(
        said: static fn(TheMetricsPipeline $metrics): TheWordCarriedOut => new TheWordCarriedOut(aMetricsPipelineSaid($metrics)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** Everything a pipeline says, as one line. */
function aMetricsPipelineSaid(TheMetricsPipeline $metrics): string
{
    $proof = $metrics->proof();
    $said = [sprintf('%s %s', $metrics->stands()->value, $metrics->isHosted() ? 'hosted' : 'not hosted'), sprintf(
        'proof %s against %s at %s why %s',
        $proof->says()->value,
        $proof->against(),
        $proof->checked()->either(
            at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
            unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('never'),
        )->said,
        $proof->why(),
    )];

    foreach ($metrics->targets() as $target) {
        $said[] = sprintf(
            '%s %s at %s missing [%s] dropped %d why %s',
            $target->service(),
            $target->answers()->value,
            $target->lastScrape()->either(
                at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
                unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('never'),
            )->said,
            implode(', ', [...$target->missing()]),
            $target->dropped(),
            $target->why(),
        );
    }

    foreach ($metrics->dashboards() as $dashboard) {
        $said[] = sprintf('dashboard %s %s empty [%s] %s at %s', $dashboard->name(), $dashboard->title(), implode(', ', [...$dashboard->empty()]), $dashboard->wasChangedByHand() ? 'changed by hand' : 'as written', $dashboard->address()->url() === '' ? 'no address' : $dashboard->address()->url());
    }

    $said[] = sprintf('unaddressed because [%s]', $metrics->dashboards()->whyUnaddressed());

    $renderer = $metrics->dashboards()->renderer();
    $said[] = $renderer->isSettled() ? sprintf('drawn by %s, not as generated [%s]', $renderer->plugin(), implode(', ', [...$renderer->notAsGenerated()])) : 'drawn by nothing';
    $held = $metrics->held();
    $said[] = sprintf('kept %d days, %d bytes, %d projected', $held->keepDays(), $held->bytes(), $held->projectedBytes());
    $said[] = $metrics->wasRehearsed() ? 'rehearsed' : 'done';

    return implode(' | ', $said);
}

/** @param WhatBecameOfTheWork<TheMetricsPipeline> $became */
function whatTheMetricsWorkCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(TheMetricsPipeline $metrics): TheWordCarriedOut => new TheWordCarriedOut(aMetricsPipelineSaid($metrics)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s', $why->summary())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with the state, the proof, each target, each dashboard, the renderer and the store, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics()));
    $said = [];

    foreach (everyWayOfAskingAboutTheMetrics($answered) as $which => $make) {
        $said[$which] = everythingTheMetricsSay($make()->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'partial hosted',
            sprintf('proof unproven against the scrape targets and the store at %d why qbittorrent did not answer', WHEN_A_TARGET_WAS_LAST_SCRAPED),
            sprintf('jellyfin up at %d missing [] dropped 0 why ', WHEN_A_TARGET_WAS_LAST_SCRAPED),
            sprintf('qbittorrent down at %d missing [qbittorrent_torrents] dropped 12 why connection refused', WHEN_A_TARGET_WAS_LAST_SCRAPED),
            'caddy unmonitored at never missing [] dropped 0 why ',
            sprintf('dashboard stack The stack empty [] as written at %s', WHERE_THE_STACK_DASHBOARD_ANSWERS),
            sprintf('dashboard downloads Downloads empty [Torrents active] changed by hand at %s', WHERE_THE_DOWNLOADS_DASHBOARD_ANSWERS),
            'unaddressed because []',
            'drawn by grafana, not as generated [downloads]',
            'kept 30 days, 4096 bytes, 122880 projected',
            'done',
        ]))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/metrics');
});

it('reads a stack whose store cannot be written and which scrapes nothing yet', function (): void {
    $answered = whatAStackSaysOfItsMetrics(['state' => 'unconfigured-store', 'proof' => ['state' => 'unknown', 'against' => 'the store'], 'hosted' => false, 'targets' => [], 'dashboards' => [], 'bytes' => 0, 'projected_bytes' => 0, 'rehearsed' => true], ['renderer']);
    $nullRenderer = whatAStackSaysOfItsMetrics(['renderer' => null, 'targets' => [], 'dashboards' => []]);

    expect(everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode($answered)))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))
        ->toBe('unconfigured-store not hosted | proof unknown against the store at never why  | unaddressed because [] | drawn by nothing | kept 30 days, 0 bytes, 0 projected | rehearsed')
        ->and(everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode($nullRenderer)))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))
        ->toContain('drawn by nothing');
});

/**
 * The `metrics` envelope of a stack whose web console was never served encrypted on the household network: no dashboard has an address, and the stack says why.
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfItsMetricsWithNoAddress(): array
{
    return whatAStackSaysOfItsMetrics([
        'dashboards' => [
            ['name' => 'stack', 'title' => 'The stack', 'drifted' => false, 'address' => null],
            ['name' => 'downloads', 'title' => 'Downloads', 'drifted' => false],
        ],
        'unaddressed' => WHY_NO_DASHBOARD_HAS_AN_ADDRESS,
    ]);
}

it('reads a dashboard with no address as having none, and why none has one in the words of the stack', function (): void {
    $said = everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsMetricsWithNoAddress())))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret')));

    expect($said)->toContain('dashboard stack The stack empty [] as written at no address')
        ->and($said)->toContain('dashboard downloads Downloads empty [] as written at no address')
        ->and($said)->toContain(sprintf('unaddressed because [%s]', WHY_NO_DASHBOARD_HAS_AN_ADDRESS))
        ->and(WhatTheContractAccepts::complaintsAbout('MetricsEnvelope', whatAStackSaysOfItsMetricsWithNoAddress()))->toBe([]);
});

it('reads a state and a target this app has no word for as something, with the rest of the metrics as the stack gave them', function (): void {
    $answered = whatAStackSaysOfItsMetrics([
        'state' => 'from-a-newer-stack',
        'targets' => [
            ['service' => 'jellyfin', 'state' => 'from-a-newer-stack', 'last_scrape' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'missing' => [], 'dropped' => 3],
            ['service' => 'caddy', 'state' => 'unmonitored', 'dropped' => 0],
        ],
    ]);
    $said = explode(' | ', everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode($answered)))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))));

    expect(array_slice($said, 0, 4))->toBe([
        'something hosted',
        sprintf('proof unproven against the scrape targets and the store at %d why qbittorrent did not answer', WHEN_A_TARGET_WAS_LAST_SCRAPED),
        sprintf('jellyfin something at %d missing [] dropped 3 why ', WHEN_A_TARGET_WAS_LAST_SCRAPED),
        'caddy unmonitored at never missing [] dropped 0 why ',
    ])->and($said)->toContain('kept 30 days, 4096 bytes, 122880 projected', 'done');
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingAboutTheMetrics($answered, $why) as $which => $make) {
            expect(everythingTheMetricsSay($make()->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses metrics it cannot read, rather than drawing a target it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics($with, $leftOut))))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'a state that is not a word' => [['state' => 3], []],
    'no hosted' => [[], ['hosted']],
    'no targets' => [[], ['targets']],
    'a target that is not an object' => [['targets' => ['jellyfin']], []],
    'a target with no service' => [['targets' => [['state' => 'up', 'dropped' => 0]]], []],
    'a last scrape that is not a moment' => [['targets' => [['service' => 'jellyfin', 'state' => 'up', 'last_scrape' => 'today', 'dropped' => 0]]], []],
    'a missing series that is not text' => [['targets' => [['service' => 'jellyfin', 'state' => 'up', 'missing' => [1], 'dropped' => 0]]], []],
    'a target with no dropped' => [['targets' => [['service' => 'jellyfin', 'state' => 'up']]], []],
    'a why that is not text' => [['targets' => [['service' => 'jellyfin', 'state' => 'down', 'dropped' => 0, 'why' => 3]]], []],
    'no keep_days' => [[], ['keep_days']],
    'no bytes' => [[], ['bytes']],
    'bytes below nothing' => [['bytes' => -1], []],
    'no projected_bytes' => [[], ['projected_bytes']],
    'no rehearsed' => [[], ['rehearsed']],
    'no proof' => [[], ['proof']],
    'no dashboards' => [[], ['dashboards']],
    'a dashboard that is not an object' => [['dashboards' => ['stack']], []],
    'a dashboard with no name' => [['dashboards' => [['title' => 'The stack', 'drifted' => false]]], []],
    'a dashboard with no title' => [['dashboards' => [['name' => 'stack', 'drifted' => false]]], []],
    'a dashboard with no word on drifting' => [['dashboards' => [['name' => 'stack', 'title' => 'The stack']]], []],
    'an empty panel that is not text' => [['dashboards' => [['name' => 'stack', 'title' => 'The stack', 'empty' => [1], 'drifted' => false]]], []],
    'an address that is not text' => [['dashboards' => [['name' => 'stack', 'title' => 'The stack', 'drifted' => false, 'address' => 8443]]], []],
    'a blank address' => [['dashboards' => [['name' => 'stack', 'title' => 'The stack', 'drifted' => false, 'address' => ' ']]], []],
    'a why no dashboard has an address that is not text' => [['unaddressed' => ['encrypted']], []],
    'a renderer that is not an object' => [['renderer' => 'grafana'], []],
    'a renderer with no service' => [['renderer' => ['drifted' => []]], []],
    'a renderer drift that is not text' => [['renderer' => ['service' => 'grafana', 'drifted' => [2]]], []],
]);

it('writes the targets and dashboards again, and runs the proof, each as a job', function (GatheringWhatIsMeasured $asking): void {
    $act = static fn(GatheringMetrics $gathering): WhatBecameOfTheWork => $asking === GatheringWhatIsMeasured::Regenerate
        ? $gathering->regenerate(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))
        : $gathering->prove(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'));
    $adapter = metricsPipelinesAnswering(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => $asking->asked(), 'job' => AStackThatGathersMetrics::THE_WORK]]), 202));
    $said = whatTheMetricsWorkCameTo($act($adapter));
    $sent = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();
    $fake = AStackThatGathersMetrics::with(theSameMetricsPipeline());

    expect($said)->toBe(sprintf('following %s', AStackThatGathersMetrics::THE_WORK))
        ->and($said)->toBe(whatTheMetricsWorkCameTo($act($fake)))
        ->and($sent->getRequest()->resolveEndpoint())->toBe(sprintf('/api/actions/%s', $asking->asked()))
        ->and($sent->headers()->get('Idempotency-Key'))->toMatch('/\S/')
        ->and($fake->asked())->toBe([$asking === GatheringWhatIsMeasured::Regenerate ? 'regenerate' : 'prove']);
})->with(GatheringWhatIsMeasured::cases());

it('draws a refusal of either in the stack\'s own words', function (): void {
    $refused = metricsPipelinesAnswering(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'METRICS-1',
        'severity' => 'error',
        'state' => 'guided',
        'summary' => 'The metrics store cannot be written',
        'meaning' => 'Nothing gathered is kept.',
        'remedies' => [['action' => 'Free space where the stack keeps its data']],
    ]]), 409));

    expect(whatTheMetricsWorkCameTo($refused->regenerate(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))->toBe('refused: The metrics store cannot be written');
});

it('reads what writing them again or a proof came to once its job answers, says one still going is underway, and one the stack no longer has is ended', function (): void {
    $follow = static fn(MockResponse $answered): string => whatTheMetricsWorkCameTo(metricsPipelinesAnswering($answered)->whatBecameOf(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'), Job::named('a-job')));

    expect($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics()))))->toBe(aMetricsPipelineSaid(theSameMetricsPipeline()))
        ->and($follow(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'metrics-prove', 'job' => 'a-job', 'state' => 'running']]), 202)))->toBe('following a-job')
        ->and($follow(MockResponse::make('{"error":"no such job"}', 404)))->toBe('ended')
        ->and($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics(['state' => 3])))))->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('MetricsEnvelope', whatAStackSaysOfItsMetrics()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});

it('reads a proof standing in a word this app has no word for as something, never as an answer it could not read', function (): void {
    expect(everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics(['proof' => ['state' => 'maybe', 'against' => 'the store']], []))))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))
        ->toContain('something');
});
