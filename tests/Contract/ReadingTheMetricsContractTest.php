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
use Modules\Kernel\Api\ReadingTheMetrics;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\TheMetricsTargets;
use Modules\Kernel\Api\TheSeriesMissing;
use Modules\Kernel\Api\WhatTheMetricsSay;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Sdk\Api\MetricsPipelines;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatGathersMetrics;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When a target was last scraped in these tests. */
const WHEN_A_TARGET_WAS_LAST_SCRAPED = 1_795_560_000;

function aStackGatheringMetrics(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: partly working, hosted, one target up, one down missing a series, one unmonitored. */
function theSameMetricsPipeline(): TheMetricsPipeline
{
    return TheMetricsPipeline::reported(
        WhereTheMetricsStand::Partial,
        hosted: true,
        targets: TheMetricsTargets::these(
            AMetricsTarget::scraped('jellyfin', WhetherATargetAnswers::Up, WhenItSays::at(Instant::atEpochSeconds(WHEN_A_TARGET_WAS_LAST_SCRAPED)), TheSeriesMissing::of(), 0, ''),
            AMetricsTarget::scraped('qbittorrent', WhetherATargetAnswers::Down, WhenItSays::at(Instant::atEpochSeconds(WHEN_A_TARGET_WAS_LAST_SCRAPED)), TheSeriesMissing::of('qbittorrent_torrents'), 12, 'connection refused'),
            AMetricsTarget::scraped('caddy', WhetherATargetAnswers::Unmonitored, WhenItSays::unsaid(), TheSeriesMissing::of(), 0, ''),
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
        'hosted' => true,
        'targets' => [
            ['service' => 'jellyfin', 'state' => 'up', 'last_scrape' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'missing' => [], 'dropped' => 0],
            ['service' => 'qbittorrent', 'state' => 'down', 'last_scrape' => WHEN_A_TARGET_WAS_LAST_SCRAPED, 'missing' => ['qbittorrent_torrents'], 'dropped' => 12, 'why' => 'connection refused'],
            ['service' => 'caddy', 'state' => 'unmonitored', 'dropped' => 0],
        ],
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
 * @return array<string, Closure(): ReadingTheMetrics>
 */
function everyWayOfAskingAboutTheMetrics(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): ReadingTheMetrics => $why instanceof Obstacle
            ? AStackThatGathersMetrics::met($why)
            : AStackThatGathersMetrics::with(theSameMetricsPipeline()),
        'the adapter' => static fn(): ReadingTheMetrics => metricsPipelinesAnswering($answered),
    ];
}

function metricsPipelinesAnswering(MockResponse $answered): MetricsPipelines
{
    MockClient::destroyGlobal();
    MockClient::global([$answered]);

    return new MetricsPipelines(new PinnedClients());
}

function everythingTheMetricsSay(WhatTheMetricsSay $says): string
{
    return $says->either(
        said: static function (TheMetricsPipeline $metrics): TheWordCarriedOut {
            $said = [sprintf('%s %s', $metrics->stands()->value, $metrics->isHosted() ? 'hosted' : 'not hosted')];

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

            $held = $metrics->held();
            $said[] = sprintf('kept %d days, %d bytes, %d projected', $held->keepDays(), $held->bytes(), $held->projectedBytes());
            $said[] = $metrics->wasRehearsed() ? 'rehearsed' : 'done';

            return new TheWordCarriedOut(implode(' | ', $said));
        },
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with the state, each target and the store, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfItsMetrics()));
    $said = [];

    foreach (everyWayOfAskingAboutTheMetrics($answered) as $which => $make) {
        $said[$which] = everythingTheMetricsSay($make()->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'partial hosted',
            sprintf('jellyfin up at %d missing [] dropped 0 why ', WHEN_A_TARGET_WAS_LAST_SCRAPED),
            sprintf('qbittorrent down at %d missing [qbittorrent_torrents] dropped 12 why connection refused', WHEN_A_TARGET_WAS_LAST_SCRAPED),
            'caddy unmonitored at never missing [] dropped 0 why ',
            'kept 30 days, 4096 bytes, 122880 projected',
            'done',
        ]))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/metrics');
});

it('reads a stack whose store cannot be written and which scrapes nothing yet', function (): void {
    $answered = whatAStackSaysOfItsMetrics(['state' => 'unconfigured-store', 'hosted' => false, 'targets' => [], 'bytes' => 0, 'projected_bytes' => 0, 'rehearsed' => true]);

    expect(everythingTheMetricsSay(metricsPipelinesAnswering(MockResponse::make((string) json_encode($answered)))->metrics(aStackGatheringMetrics(), Session::of('a-session-not-a-secret'))))
        ->toBe('unconfigured-store not hosted | kept 30 days, 0 bytes, 0 projected | rehearsed');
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
    'a state it has no case for' => [['state' => 'sleeping'], []],
    'no hosted' => [[], ['hosted']],
    'no targets' => [[], ['targets']],
    'a target that is not an object' => [['targets' => ['jellyfin']], []],
    'a target with no service' => [['targets' => [['state' => 'up', 'dropped' => 0]]], []],
    'a target state it has no case for' => [['targets' => [['service' => 'jellyfin', 'state' => 'asleep', 'dropped' => 0]]], []],
    'a last scrape that is not a moment' => [['targets' => [['service' => 'jellyfin', 'state' => 'up', 'last_scrape' => 'today', 'dropped' => 0]]], []],
    'a missing series that is not text' => [['targets' => [['service' => 'jellyfin', 'state' => 'up', 'missing' => [1], 'dropped' => 0]]], []],
    'a target with no dropped' => [['targets' => [['service' => 'jellyfin', 'state' => 'up']]], []],
    'a why that is not text' => [['targets' => [['service' => 'jellyfin', 'state' => 'down', 'dropped' => 0, 'why' => 3]]], []],
    'no keep_days' => [[], ['keep_days']],
    'no bytes' => [[], ['bytes']],
    'bytes below nothing' => [['bytes' => -1], []],
    'no projected_bytes' => [[], ['projected_bytes']],
    'no rehearsed' => [[], ['rehearsed']],
]);

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('MetricsEnvelope', whatAStackSaysOfItsMetrics()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
