<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACrossSeedMatch;
use Modules\Kernel\Api\ACrossSeedPass;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMatchedItem;
use Modules\Kernel\Api\ANamedCredential;
use Modules\Kernel\Api\AnIndexerAsked;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ASearchAsked;
use Modules\Kernel\Api\CrossSeeding;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowACredentialStands;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\HowASearchWasTaken;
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
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\TheLastPass;
use Modules\Kernel\Api\TheMatchedItems;
use Modules\Kernel\Api\TheNamedCredentials;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCrossSeedingSays;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Sdk\Api\CrossSeeders;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatCrossSeeds;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When the last pass in these tests started. */
const WHEN_THE_PASS_STARTED = 1_795_560_000;

/** When the last pass in these tests ended. */
const WHEN_THE_PASS_ENDED = 1_795_560_600;

function aStackCrossSeeding(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('c', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('d', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: a degraded tool, a halted client, an indexer of each standing, an ended pass with one failing indexer, and a match of each decision. */
function theSameCrossSeeding(): TheCrossSeeding
{
    return TheCrossSeeding::reported(
        WhereCrossSeedingStands::Degraded,
        'cross-seed',
        ItsProof::of(WhatTheProofSays::Unproven, 'a held item', WhenItSays::unsaid(), 'no test search has matched yet'),
        HowACredentialStands::refused('the client refused the key'),
        TheNamedCredentials::these(ANamedCredential::of('ipt', HowACredentialStands::taken()), ANamedCredential::of('tl', HowACredentialStands::refused('the key expired'))),
        TheLastPass::ran(ACrossSeedPass::adding(
            Instant::atEpochSeconds(WHEN_THE_PASS_STARTED),
            WhenItSays::at(Instant::atEpochSeconds(WHEN_THE_PASS_ENDED)),
            AnIndexerAsked::answered('ipt'),
            AnIndexerAsked::failed('tl', 'it timed out'),
        )),
        TheMatchedItems::these(
            AMatchedItem::of(
                'Sintel (2010)',
                ACrossSeedMatch::added('ipt', '/data/cross/Sintel', HowALinkFormed::Hardlink),
                ACrossSeedMatch::wouldAdd('tl'),
            ),
            AMatchedItem::of(
                'Tears of Steel (2012)',
                ACrossSeedMatch::nearMiss('ipt', 'an extra sample file'),
                ACrossSeedMatch::partial('tl', 'Featurettes/a.mkv', 'Featurettes/b.mkv'),
                ACrossSeedMatch::skipped('ipt', 'already seeded'),
                ACrossSeedMatch::refused('tl', '/data/media/Tears', '/other/cross/Tears'),
            ),
        ),
    )->asked(ASearchAsked::busy(), rehearsed: false);
}

/**
 * The `cross-seed` envelope a stack answers with, matching {@see theSameCrossSeeding()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfItsCrossSeeding(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'degraded',
        'tool' => 'cross-seed',
        'proof' => ['state' => 'unproven', 'against' => 'a held item', 'why' => 'no test search has matched yet'],
        'client' => ['state' => 'halted', 'why' => 'the client refused the key'],
        'indexers' => [
            ['name' => 'ipt', 'credential' => ['state' => 'accepted']],
            ['name' => 'tl', 'credential' => ['state' => 'refused', 'why' => 'the key expired']],
        ],
        'pass' => [
            'started' => WHEN_THE_PASS_STARTED,
            'ended' => WHEN_THE_PASS_ENDED,
            'dry_run' => false,
            'indexers' => [
                ['name' => 'ipt', 'answered' => ['state' => 'answered']],
                ['name' => 'tl', 'answered' => ['state' => 'failed', 'why' => 'it timed out']],
            ],
        ],
        'items' => [
            ['item' => 'Sintel (2010)', 'matches' => [
                ['tracker' => 'ipt', 'decision' => ['state' => 'added', 'link' => '/data/cross/Sintel', 'kind' => 'hardlink']],
                ['tracker' => 'tl', 'decision' => ['state' => 'would-add']],
            ]],
            ['item' => 'Tears of Steel (2012)', 'matches' => [
                ['tracker' => 'ipt', 'decision' => ['state' => 'near-miss', 'difference' => 'an extra sample file']],
                ['tracker' => 'tl', 'decision' => ['state' => 'partial', 'missing' => ['Featurettes/a.mkv', 'Featurettes/b.mkv']]],
                ['tracker' => 'ipt', 'decision' => ['state' => 'skipped', 'why' => 'already seeded']],
                ['tracker' => 'tl', 'decision' => ['state' => 'refused', 'source' => '/data/media/Tears', 'link' => '/other/cross/Tears']],
            ]],
        ],
        'searched' => ['state' => 'busy'],
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'cross-seed', 'data' => $data];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): CrossSeeding>
 */
function everyWayOfAskingAboutCrossSeeding(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): CrossSeeding => $why instanceof Obstacle
            ? AStackThatCrossSeeds::met($why)
            : AStackThatCrossSeeds::with(theSameCrossSeeding()),
        'the adapter' => static fn(): CrossSeeding => crossSeedersAnswering($answered),
    ];
}

function crossSeedersAnswering(MockResponse ...$answered): CrossSeeders
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new CrossSeeders(new PinnedClients(), SequencedEntropy::counting());
}

function aCredentialSaid(HowACredentialStands $stands): string
{
    return match (true) {
        $stands->isSaidInSomethingElse() => 'something',
        $stands->isTaken() => 'taken',
        default => sprintf('refused: %s', $stands->why()),
    };
}

function aCrossSeedMatchSaid(ACrossSeedMatch $match): string
{
    $detail = $match->either(
        added: static fn(string $link, HowALinkFormed $formed): ArrayObject => new ArrayObject(['link', $link, 'formed', $formed->value]),
        wouldAdd: static fn(): ArrayObject => new ArrayObject(['nothing']),
        nearMiss: static fn(string $difference): ArrayObject => new ArrayObject(['differs', $difference]),
        partial: static fn(string ...$missing): ArrayObject => new ArrayObject(['missing', ...$missing]),
        skipped: static fn(string $why): ArrayObject => new ArrayObject(['why', $why]),
        refused: static fn(string $source, string $link): ArrayObject => new ArrayObject(['source', $source, 'link', $link]),
        something: static fn(): ArrayObject => new ArrayObject(['as it came']),
    );

    return sprintf('%s on %s %s', $match->cameTo()->value, $match->tracker(), implode(' ', $detail->getArrayCopy()));
}

function aCrossSeedPassSaid(ACrossSeedPass $pass): string
{
    $asked = [];

    foreach ($pass->indexers() as $indexer) {
        $asked[] = match (true) {
            $indexer->isSaidInSomethingElse() => sprintf('%s something', $indexer->name()),
            $indexer->failedThePass() => sprintf('%s failed: %s', $indexer->name(), $indexer->why()),
            default => sprintf('%s answered', $indexer->name()),
        };
    }

    return sprintf(
        'pass %d to %s%s [%s]',
        $pass->started()->epochSeconds(),
        $pass->ended()->either(
            at: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
            unsaid: static fn(): TheWordCarriedOut => new TheWordCarriedOut('running'),
        )->said,
        $pass->wasADryRun() ? ' dry' : '',
        implode(',', $asked),
    );
}

/** @return list<string> */
function eachCrossSeedMatchSaid(TheCrossSeeding $seeding): array
{
    $said = [];

    foreach ($seeding->items() as $item) {
        foreach ($item->matches() as $match) {
            $said[] = sprintf('%s: %s', $item->item(), aCrossSeedMatchSaid($match));
        }
    }

    return $said;
}

function aCrossSeedingSaid(TheCrossSeeding $seeding): string
{
    $said = [
        sprintf('%s by %s', $seeding->stands()->value, $seeding->tool()),
        sprintf('proof %s against %s why %s', $seeding->proof()->says()->value, $seeding->proof()->against(), $seeding->proof()->why()),
        sprintf('client %s', aCredentialSaid($seeding->client())),
    ];

    foreach ($seeding->indexers() as $indexer) {
        $said[] = sprintf('indexer %s %s', $indexer->name(), aCredentialSaid($indexer->stands()));
    }

    $pass = $seeding->pass()->either(
        ran: static fn(ACrossSeedPass $pass): ArrayObject => new ArrayObject([aCrossSeedPassSaid($pass)]),
        none: static fn(): ArrayObject => new ArrayObject([]),
    );
    $searched = $seeding->searched()->either(
        asked: static fn(HowASearchWasTaken $taken, string $why): ArrayObject => new ArrayObject([sprintf('searched %s why %s', $taken->value, $why)]),
        notAsked: static fn(): ArrayObject => new ArrayObject([]),
    );

    return implode(' | ', [
        ...$said,
        ...$pass->getArrayCopy(),
        ...eachCrossSeedMatchSaid($seeding),
        ...$searched->getArrayCopy(),
        $seeding->wasRehearsed() ? 'rehearsed' : 'done',
    ]);
}

function everythingCrossSeedingSays(WhatCrossSeedingSays $says): string
{
    return $says->either(
        said: static fn(TheCrossSeeding $seeding): TheWordCarriedOut => new TheWordCarriedOut(aCrossSeedingSaid($seeding)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** @param WhatBecameOfTheWork<TheCrossSeeding> $became */
function whatTheCrossSeedWorkCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(TheCrossSeeding $seeding): TheWordCarriedOut => new TheWordCarriedOut(aCrossSeedingSaid($seeding)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s', $why->summary())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with the tool, both credentials, the last pass, each match and what the search came to as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding()));
    $said = [];

    foreach (everyWayOfAskingAboutCrossSeeding($answered) as $which => $make) {
        $said[$which] = everythingCrossSeedingSays($make()->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'degraded by cross-seed',
            'proof unproven against a held item why no test search has matched yet',
            'client refused: the client refused the key',
            'indexer ipt taken',
            'indexer tl refused: the key expired',
            sprintf('pass %d to %d [ipt answered,tl failed: it timed out]', WHEN_THE_PASS_STARTED, WHEN_THE_PASS_ENDED),
            'Sintel (2010): added on ipt link /data/cross/Sintel formed hardlink',
            'Sintel (2010): would-add on tl nothing',
            'Tears of Steel (2012): near-miss on ipt differs an extra sample file',
            'Tears of Steel (2012): partial on tl missing Featurettes/a.mkv Featurettes/b.mkv',
            'Tears of Steel (2012): skipped on ipt why already seeded',
            'Tears of Steel (2012): refused on tl source /data/media/Tears link /other/cross/Tears',
            'searched busy why ',
            'done',
        ]));
});

it('reads a search the tool did not start, with the reason it gave', function (): void {
    $answered = whatAStackSaysOfItsCrossSeeding(['searched' => ['state' => 'unanswered', 'why' => 'the tool is restarting']]);

    expect(everythingCrossSeedingSays(crossSeedersAnswering(MockResponse::make((string) json_encode($answered)))->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toContain('searched unanswered why the tool is restarting');
});

it('reads every word this app has no word for as something, with the rest of cross-seeding as the stack gave it', function (): void {
    $answered = whatAStackSaysOfItsCrossSeeding([
        'state' => 'from-a-newer-stack',
        'client' => ['state' => 'from-a-newer-stack'],
        'indexers' => [['name' => 'ipt', 'credential' => ['state' => 'from-a-newer-stack']], ['name' => 'tl', 'credential' => ['state' => 'halted', 'why' => 'x']]],
        'pass' => ['started' => WHEN_THE_PASS_STARTED, 'ended' => WHEN_THE_PASS_ENDED, 'dry_run' => false, 'indexers' => [['name' => 'ipt', 'answered' => ['state' => 'from-a-newer-stack']]]],
        'items' => [['item' => 'Sintel (2010)', 'matches' => [
            ['tracker' => 'ipt', 'decision' => ['state' => 'added', 'link' => '/data/cross/Sintel', 'kind' => 'from-a-newer-stack']],
            ['tracker' => 'tl', 'decision' => ['state' => 'from-a-newer-stack']],
        ]]],
        'searched' => ['state' => 'from-a-newer-stack'],
    ]);

    expect(everythingCrossSeedingSays(crossSeedersAnswering(MockResponse::make((string) json_encode($answered)))->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe(implode(' | ', [
            'something by cross-seed',
            'proof unproven against a held item why no test search has matched yet',
            'client something',
            'indexer ipt something',
            'indexer tl something',
            sprintf('pass %d to %d [ipt something]', WHEN_THE_PASS_STARTED, WHEN_THE_PASS_ENDED),
            'Sintel (2010): added on ipt link /data/cross/Sintel formed something',
            'Sintel (2010): something on tl as it came',
            'searched something why ',
            'done',
        ]));
});

it('reads a tool with no pass, no match and nothing searched, its client taking the credential', function (): void {
    $answered = whatAStackSaysOfItsCrossSeeding(['state' => 'ready', 'client' => ['state' => 'accepted'], 'indexers' => [], 'items' => [], 'pass' => null], leftOut: ['searched']);

    expect(everythingCrossSeedingSays(crossSeedersAnswering(MockResponse::make((string) json_encode($answered)))->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe('ready by cross-seed | proof unproven against a held item why no test search has matched yet | client taken | done');
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingAboutCrossSeeding($answered, $why) as $which => $make) {
            expect(everythingCrossSeedingSays($make()->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses cross-seeding it cannot read, rather than drawing a match it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingCrossSeedingSays(crossSeedersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding($with, $leftOut))))->crossSeeding(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'a state that is not a word' => [['state' => 3], []],
    'no tool' => [[], ['tool']],
    'no proof' => [[], ['proof']],
    'no client' => [[], ['client']],
    'a halted client with no why' => [['client' => ['state' => 'halted']], []],
    'no indexers' => [[], ['indexers']],
    'an indexer that is not an object' => [['indexers' => ['ipt']], []],
    'an indexer with no credential' => [['indexers' => [['name' => 'ipt']]], []],
    'no items' => [[], ['items']],
    'no rehearsed' => [[], ['rehearsed']],
    'a pass that is not an object' => [['pass' => 'yesterday'], []],
    'a pass with no start' => [['pass' => ['dry_run' => true, 'indexers' => []]], []],
    'a pass not saying whether it was a dry run' => [['pass' => ['started' => 1, 'indexers' => []]], []],
    'a pass indexer with no answer' => [['pass' => ['started' => 1, 'dry_run' => true, 'indexers' => [['name' => 'ipt']]]], []],
    'a failed pass indexer with no why' => [['pass' => ['started' => 1, 'dry_run' => true, 'indexers' => [['name' => 'ipt', 'answered' => ['state' => 'failed']]]]], []],
    'an item that is not an object' => [['items' => ['Sintel']], []],
    'an item with no matches' => [['items' => [['item' => 'Sintel']]], []],
    'a match with no tracker' => [['items' => [['item' => 'Sintel', 'matches' => [['decision' => ['state' => 'would-add']]]]]], []],
    'an addition with no link' => [['items' => [['item' => 'Sintel', 'matches' => [['tracker' => 'ipt', 'decision' => ['state' => 'added', 'kind' => 'hardlink']]]]]], []],
    'a partial match missing a piece that is not text' => [['items' => [['item' => 'Sintel', 'matches' => [['tracker' => 'ipt', 'decision' => ['state' => 'partial', 'missing' => [7]]]]]]], []],
    'a refusal with no source' => [['items' => [['item' => 'Sintel', 'matches' => [['tracker' => 'ipt', 'decision' => ['state' => 'refused', 'link' => '/x']]]]]], []],
    'an unanswered search with no why' => [['searched' => ['state' => 'unanswered']], []],
]);

it('asks a dry run and a pass that adds through the search, reading the answer given at once, and the proof as a job', function (): void {
    $fake = AStackThatCrossSeeds::with(theSameCrossSeeding())->working(WhatBecameOfTheWork::answered(theSameCrossSeeding()), WhatBecameOfTheWork::noOutcome());
    $answeredAtOnce = MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding()));
    $asked = [
        'look only' => [static fn(CrossSeeding $seeding): WhatBecameOfTheWork => $seeding->look(aStackCrossSeeding(), Session::of('a-session-not-a-secret')), '/api/actions/cross-seed-search', ['dry_run' => true]],
        'search and add' => [static fn(CrossSeeding $seeding): WhatBecameOfTheWork => $seeding->searchAndAdd(aStackCrossSeeding(), Session::of('a-session-not-a-secret')), '/api/actions/cross-seed-search', []],
    ];

    foreach ($asked as $which => [$asking, $to, $body]) {
        $said = whatTheCrossSeedWorkCameTo($asking(crossSeedersAnswering($answeredAtOnce)));
        $sent = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

        expect($said)->toBe(whatTheCrossSeedWorkCameTo($asking($fake)), $which)
            ->and($said)->toBe(aCrossSeedingSaid(theSameCrossSeeding()), $which)
            ->and($sent->getRequest()->resolveEndpoint())->toBe($to, $which)
            ->and($sent->body()?->all() ?? [])->toBe($body, $which)
            ->and($sent->headers()->get('Idempotency-Key'))->toMatch('/\S/');
    }

    $proving = crossSeedersAnswering(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'cross-seed-prove', 'job' => AStackThatCrossSeeds::THE_WORK]]), 202));

    expect(whatTheCrossSeedWorkCameTo($proving->prove(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatCrossSeeds::THE_WORK))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/actions/cross-seed-prove')
        ->and(whatTheCrossSeedWorkCameTo(AStackThatCrossSeeds::with(theSameCrossSeeding())->prove(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))->toBe(sprintf('following %s', AStackThatCrossSeeds::THE_WORK))
        ->and($fake->asked())->toBe(['look', 'search and add']);
});

it('reads a search answered with something other than cross-seeding as an answer it could not read', function (): void {
    expect(whatTheCrossSeedWorkCameTo(crossSeedersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding(['state' => 3]))))->look(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value)
        ->and(whatTheCrossSeedWorkCameTo(crossSeedersAnswering(MockResponse::make('{"error":"gone"}', 500))->searchAndAdd(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::StackDidNotAnswer->value);
});

it('reads what a proof came to once its job answers, says one still going is underway, and one the stack no longer has is ended', function (): void {
    $follow = static fn(MockResponse $answered): string => whatTheCrossSeedWorkCameTo(crossSeedersAnswering($answered)->whatBecameOf(aStackCrossSeeding(), Session::of('a-session-not-a-secret'), Job::named('a-job')));

    expect($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding()))))->toBe(aCrossSeedingSaid(theSameCrossSeeding()))
        ->and($follow(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'cross-seed-prove', 'job' => 'a-job', 'state' => 'running']]), 202)))->toBe('following a-job')
        ->and($follow(MockResponse::make('{"error":"no such job"}', 404)))->toBe('ended')
        ->and($follow(MockResponse::make((string) json_encode(whatAStackSaysOfItsCrossSeeding(['state' => 3])))))->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('reads a refusal of a search as the stack\'s own sentence', function (): void {
    $refused = MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'HOST-7',
        'severity' => 'error',
        'state' => 'guided',
        'summary' => 'additions are halted while the client refuses the key',
        'meaning' => 'The torrent client refuses the tool\'s credential, so nothing can be added.',
        'remedies' => [['action' => 'Check the client', 'detail' => 'lemonfiber doctor']],
    ]]), 409);

    expect(whatTheCrossSeedWorkCameTo(crossSeedersAnswering($refused)->searchAndAdd(aStackCrossSeeding(), Session::of('a-session-not-a-secret'))))
        ->toBe('refused: additions are halted while the client refuses the key');
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('CrossSeedEnvelope', whatAStackSaysOfItsCrossSeeding()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('CrossSeedEnvelope', whatAStackSaysOfItsCrossSeeding(['state' => 'ready', 'client' => ['state' => 'accepted'], 'indexers' => [], 'items' => [], 'pass' => null], leftOut: ['searched'])))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
