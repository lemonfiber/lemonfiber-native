<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACleanupCandidate;
use Modules\Kernel\Api\ACleanupPlan;
use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFileCleaned;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ATitleToCleanUp;
use Modules\Kernel\Api\CleaningUpTheLibrary;
use Modules\Kernel\Api\CuratorId;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheCandidates;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\TheEpisodesAFileHolds;
use Modules\Kernel\Api\TheFilesCleaned;
use Modules\Kernel\Api\TheLastApply;
use Modules\Kernel\Api\TheLastPlanning;
use Modules\Kernel\Api\TheTitlesToCleanUp;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatCleanupSays;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereAnEpisodeFalls;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Sdk\Api\LibraryCleaners;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackThatCleansUp;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** When the plan in these tests was drawn. */
const WHEN_THE_CLEANUP_PLAN_WAS_DRAWN = 1_795_560_000;

/** When anybody last played a candidate in these tests. */
const WHEN_A_CANDIDATE_WAS_LAST_PLAYED = 1_780_000_000;

/** When the last apply in these tests ran. */
const WHEN_THE_LAST_CLEANUP_RAN = 1_795_000_000;

/** The id the plan in these tests was drawn under. */
const THE_CLEANUP_PLAN = 'c0ffee00c0ffee00c0ffee00c0ffee00c0ffee00c0ffee00c0ffee00c0ffee00';

function aStackCleaningUp(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** What both implementations answer with: awaiting confirmation, proven, a plan of a film and a series' episode, one id of each a number and one text, and a last apply with a file gone already. */
function theSameCleanup(): TheCleanup
{
    $played = Instant::atEpochSeconds(WHEN_A_CANDIDATE_WAS_LAST_PLAYED);

    return TheCleanup::reported(
        WhereCleanupStands::AwaitingConfirmation,
        ItsProof::of(WhatTheProofSays::Working, 'the record of playback', WhenItSays::unsaid(), ''),
        idleDays: 180,
        planning: TheLastPlanning::cameTo(
            ACleanupPlan::drawn(ACleanupPlanId::drawnAs(THE_CLEANUP_PLAN), Instant::atEpochSeconds(WHEN_THE_CLEANUP_PLAN_WAS_DRAWN), 7_000, TheTitlesToCleanUp::these(
                ATitleToCleanUp::of('radarr', CuratorId::given(12), KindOfTitle::Film, 'The Long Walk', TheCandidates::these(
                    ACleanupCandidate::chosen(CuratorId::given('file-301'), '/media/films/The Long Walk.mkv', 5_000, TheEpisodesAFileHolds::these(), WhyACandidateWasChosen::PlayedAndIdle, $played, 2),
                )),
                ATitleToCleanUp::of('sonarr', CuratorId::given('series-7'), KindOfTitle::Series, 'Harbour Lights', TheCandidates::these(
                    ACleanupCandidate::chosen(CuratorId::given(411), '/media/series/Harbour Lights/S01E01.mkv', 2_000, TheEpisodesAFileHolds::these(WhereAnEpisodeFalls::at(1, 1)), WhyACandidateWasChosen::PlayedAndIdle, $played, 0),
                )),
            )),
            nothingMatches: false,
            refused: '',
        ),
        applied: TheLastApply::at(Instant::atEpochSeconds(WHEN_THE_LAST_CLEANUP_RAN), ACleanupPlanId::drawnAs('an-earlier-plan'), TheFilesCleaned::these(
            AFileCleaned::of('sonarr', 'Harbour Lights', '/media/series/Harbour Lights/S00E01.mkv', WhatRemovingAFileCameTo::AlreadyGone, ''),
            AFileCleaned::of('radarr', 'Night Train', '/media/films/Night Train.mkv', WhatRemovingAFileCameTo::Kept, 'radarr did not answer'),
        )),
        rehearsed: false,
    );
}

/**
 * The `cleanup` envelope a stack answers with, matching {@see theSameCleanup()}.
 *
 * @param array<string, mixed> $with
 * @param list<string>         $leftOut
 *
 * @return array<string, mixed>
 */
function whatAStackSaysOfCleanup(array $with = [], array $leftOut = []): array
{
    $data = [
        'state' => 'awaiting-confirmation',
        'proof' => ['state' => 'working', 'against' => 'the record of playback'],
        'idle_days' => 180,
        'plan' => [
            'id' => THE_CLEANUP_PLAN,
            'drawn' => WHEN_THE_CLEANUP_PLAN_WAS_DRAWN,
            'reclaims' => 7_000,
            'titles' => [
                ['curator' => 'radarr', 'id' => 12, 'kind' => 'movies', 'title' => 'The Long Walk', 'candidates' => [
                    ['file' => ['id' => 'file-301', 'path' => '/media/films/The Long Walk.mkv', 'size' => 5_000], 'episodes' => [], 'rule' => 'played-and-idle', 'evidence' => ['last_played' => WHEN_A_CANDIDATE_WAS_LAST_PLAYED, 'finished' => 2]],
                ]],
                ['curator' => 'sonarr', 'id' => 'series-7', 'kind' => 'tv', 'title' => 'Harbour Lights', 'candidates' => [
                    ['file' => ['id' => 411, 'path' => '/media/series/Harbour Lights/S01E01.mkv', 'size' => 2_000], 'episodes' => [['season' => 1, 'number' => 1]], 'rule' => 'played-and-idle', 'evidence' => ['last_played' => WHEN_A_CANDIDATE_WAS_LAST_PLAYED, 'finished' => 0]],
                ]],
            ],
        ],
        'nothing_matches' => false,
        'applied' => [
            'plan' => 'an-earlier-plan',
            'at' => WHEN_THE_LAST_CLEANUP_RAN,
            'files' => [
                ['curator' => 'sonarr', 'title' => 'Harbour Lights', 'path' => '/media/series/Harbour Lights/S00E01.mkv', 'came_to' => 'already-gone'],
                ['curator' => 'radarr', 'title' => 'Night Train', 'path' => '/media/films/Night Train.mkv', 'came_to' => 'kept', 'why' => 'radarr did not answer'],
            ],
        ],
        'rehearsed' => false,
        ...$with,
    ];

    foreach ($leftOut as $field) {
        unset($data[$field]);
    }

    return ['api_version' => 1, 'kind' => 'cleanup', 'data' => $data];
}

function libraryCleanersAnswering(MockResponse ...$answered): LibraryCleaners
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new LibraryCleaners(new PinnedClients(), SequencedEntropy::counting());
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * @return array<string, Closure(): CleaningUpTheLibrary>
 */
function everyWayOfAskingAboutCleanup(MockResponse $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): CleaningUpTheLibrary => $why instanceof Obstacle
            ? AStackThatCleansUp::met($why)
            : AStackThatCleansUp::with(theSameCleanup()),
        'the adapter' => static fn(): CleaningUpTheLibrary => libraryCleanersAnswering($answered),
    ];
}

function aCandidateSaid(ATitleToCleanUp $title, ACleanupCandidate $candidate): string
{
    $episodes = [];

    foreach ($candidate->episodes() as $episode) {
        $episodes[] = sprintf('%dx%d', $episode->season(), $episode->number());
    }

    return sprintf(
        '%s %s %s %s: file %s %s %d [%s] %s last played %d finished %d',
        $title->curator(),
        $title->id()->inAKey(),
        $title->kind()->value,
        $title->title(),
        $candidate->file()->inAKey(),
        $candidate->path(),
        $candidate->size(),
        implode(', ', $episodes),
        $candidate->rule()->value,
        $candidate->lastPlayed()->epochSeconds(),
        $candidate->finished(),
    );
}

function aCleanupPlanSaid(ACleanupPlan $plan): string
{
    return $plan->either(
        drawn: static function (ACleanupPlanId $id, Instant $drawn, int $reclaims, TheTitlesToCleanUp $titles): TheWordCarriedOut {
            $said = [sprintf('plan %s drawn %d reclaims %d', $id->shown(), $drawn->epochSeconds(), $reclaims)];

            foreach ($titles as $title) {
                foreach ($title->candidates() as $candidate) {
                    $said[] = aCandidateSaid($title, $candidate);
                }
            }

            return new TheWordCarriedOut(implode(' | ', $said));
        },
        none: static fn(): TheWordCarriedOut => new TheWordCarriedOut('no plan'),
    )->said;
}

function aLastApplySaid(TheLastApply $applied): string
{
    return $applied->either(
        applied: static function (Instant $at, ACleanupPlanId $plan, TheFilesCleaned $files): TheWordCarriedOut {
            $said = [sprintf('applied %s at %d', $plan->shown(), $at->epochSeconds())];

            foreach ($files as $file) {
                $said[] = sprintf('%s %s %s %s why %s', $file->curator(), $file->title(), $file->path(), $file->cameTo()->value, $file->why());
            }

            return new TheWordCarriedOut(implode(' | ', $said));
        },
        none: static fn(): TheWordCarriedOut => new TheWordCarriedOut('never applied'),
    )->said;
}

function aCleanupSaid(TheCleanup $cleanup): string
{
    return implode(' | ', [
        sprintf('%s proof %s against %s, idle %d days', $cleanup->stands()->value, $cleanup->proof()->says()->value, $cleanup->proof()->against(), $cleanup->idleDays()),
        aCleanupPlanSaid($cleanup->planning()->plan()),
        $cleanup->planning()->matchesNothing() ? 'nothing matches' : 'something matches',
        aLastApplySaid($cleanup->applied()),
        sprintf('refused %s', $cleanup->planning()->refused()),
        $cleanup->wasRehearsed() ? 'rehearsed' : 'done',
    ]);
}

function everythingCleanupSays(WhatCleanupSays $says): string
{
    return $says->either(
        said: static fn(TheCleanup $cleanup): TheWordCarriedOut => new TheWordCarriedOut(aCleanupSaid($cleanup)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** @param WhatBecameOfTheWork<TheCleanup> $became */
function whatTheCleanupWorkCameTo(WhatBecameOfTheWork $became): string
{
    return $became->eitherOrMoved(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(TheCleanup $cleanup): TheWordCarriedOut => new TheWordCarriedOut(aCleanupSaid($cleanup)),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s', $why->summary())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
        moved: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('moved: %s', $why->summary())),
    )->said;
}

it('comes away with the state, the proof, each candidate with its evidence, and what the last apply came to, as the stack gave them', function (): void {
    $answered = MockResponse::make((string) json_encode(whatAStackSaysOfCleanup()));
    $said = [];

    foreach (everyWayOfAskingAboutCleanup($answered) as $which => $make) {
        $said[$which] = everythingCleanupSays($make()->cleanup(aStackCleaningUp(), Session::of('a-session-not-a-secret')));
    }

    expect($said['the adapter'])->toBe($said['the fake'])
        ->and($said['the fake'])->toBe(implode(' | ', [
            'awaiting-confirmation proof working against the record of playback, idle 180 days',
            sprintf('plan %s drawn %d reclaims 7000', THE_CLEANUP_PLAN, WHEN_THE_CLEANUP_PLAN_WAS_DRAWN),
            sprintf('radarr 12 movies The Long Walk: file "file-301" /media/films/The Long Walk.mkv 5000 [] played-and-idle last played %d finished 2', WHEN_A_CANDIDATE_WAS_LAST_PLAYED),
            sprintf('sonarr "series-7" tv Harbour Lights: file 411 /media/series/Harbour Lights/S01E01.mkv 2000 [1x1] played-and-idle last played %d finished 0', WHEN_A_CANDIDATE_WAS_LAST_PLAYED),
            'something matches',
            sprintf('applied an-earlier-plan at %d', WHEN_THE_LAST_CLEANUP_RAN),
            'sonarr Harbour Lights /media/series/Harbour Lights/S00E01.mkv already-gone why ',
            'radarr Night Train /media/films/Night Train.mkv kept why radarr did not answer',
            'refused ',
            'done',
        ]))
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/cleanup');
});

it('reads a stack with no plan drawn, nothing applied, nothing matching and the last plan refused', function (): void {
    $answered = whatAStackSaysOfCleanup(['state' => 'idle', 'plan' => null, 'applied' => null, 'nothing_matches' => true, 'refused' => 'members\' viewing history is off', 'rehearsed' => true]);

    expect(everythingCleanupSays(libraryCleanersAnswering(MockResponse::make((string) json_encode($answered)))->cleanup(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))
        ->toBe('idle proof working against the record of playback, idle 180 days | no plan | nothing matches | never applied | refused members\' viewing history is off | rehearsed');
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfAskingAboutCleanup($answered, $why) as $which => $make) {
            expect(everythingCleanupSays($make()->cleanup(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toBe($why->kind()->value, sprintf('%s / %s', $which, $why->kind()->value));
        }
    }
});

it('refuses cleanup it cannot read, rather than drawing a candidate it was not told of', function (array $with, array $leftOut): void {
    /** @var array<string, mixed> $with */
    /** @var list<string> $leftOut */
    expect(everythingCleanupSays(libraryCleanersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfCleanup($with, $leftOut))))->cleanup(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
})->with([
    'no proof' => [[], ['proof']],
    'no idle_days' => [[], ['idle_days']],
    'no nothing_matches' => [[], ['nothing_matches']],
    'no rehearsed' => [[], ['rehearsed']],
    'a plan that is not an object' => [['plan' => 'soon'], []],
    'a plan with no id' => [['plan' => ['drawn' => 1, 'reclaims' => 0, 'titles' => []]], []],
    'a plan with no titles' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0]], []],
    'a title that is not an object' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => ['The Long Walk']]], []],
    'a title of a kind cleanup does not choose' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'lidarr', 'id' => 1, 'kind' => 'music', 'title' => 'An album', 'candidates' => []]]]], []],
    'a title with no candidates' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => 1, 'kind' => 'movies', 'title' => 'A film']]]], []],
    'a title with a blank id' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => ' ', 'kind' => 'movies', 'title' => 'A film', 'candidates' => []]]]], []],
    'a title with an id that is neither a number nor text' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => 1.5, 'kind' => 'movies', 'title' => 'A film', 'candidates' => []]]]], []],
    'a candidate with no evidence' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => 1, 'kind' => 'movies', 'title' => 'A film', 'candidates' => [['file' => ['id' => 1, 'path' => '/a', 'size' => 1], 'episodes' => [], 'rule' => 'played-and-idle']]]]]], []],
    'an episode with no season' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'sonarr', 'id' => 1, 'kind' => 'tv', 'title' => 'A series', 'candidates' => [['file' => ['id' => 1, 'path' => '/a', 'size' => 1], 'episodes' => [['number' => 1]], 'rule' => 'played-and-idle', 'evidence' => ['last_played' => 1, 'finished' => 0]]]]]]], []],
    'an apply with no files' => [['applied' => ['plan' => 'p', 'at' => 1]], []],
    'a refusal that is not text' => [['refused' => 3], []],
]);

it('reads a state, a kind, a rule or an outcome this app has no word for as such, and the rest of cleanup beside it', function (array $with, string $said): void {
    /** @var array<string, mixed> $with */
    expect(everythingCleanupSays(libraryCleanersAnswering(MockResponse::make((string) json_encode(whatAStackSaysOfCleanup($with))))->cleanup(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))
        ->toContain($said)
        ->toEndWith('| refused  | done');
})->with([
    'a state' => [['state' => 'from-a-newer-stack'], 'something proof working against the record of playback, idle 180 days | plan c0ffee00'],
    'a kind' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => 1, 'kind' => 'from-a-newer-stack', 'title' => 'A film', 'candidates' => [['file' => ['id' => 1, 'path' => '/a', 'size' => 1], 'episodes' => [], 'rule' => 'played-and-idle', 'evidence' => ['last_played' => 1, 'finished' => 0]]]]]]], 'radarr 1 something A film: file 1 /a 1 [] played-and-idle last played 1 finished 0'],
    'a rule' => [['plan' => ['id' => 'p', 'drawn' => 1, 'reclaims' => 0, 'titles' => [['curator' => 'radarr', 'id' => 1, 'kind' => 'movies', 'title' => 'A film', 'candidates' => [['file' => ['id' => 1, 'path' => '/a', 'size' => 1], 'episodes' => [], 'rule' => 'from-a-newer-stack', 'evidence' => ['last_played' => 1, 'finished' => 0]]]]]]], 'radarr 1 movies A film: file 1 /a 1 [] something last played 1 finished 0'],
    'an outcome' => [['applied' => ['plan' => 'p', 'at' => 1, 'files' => [['curator' => 'radarr', 'title' => 'A film', 'path' => '/a', 'came_to' => 'from-a-newer-stack']]]], 'applied p at 1 | radarr A film /a something why '],
]);

it('draws a plan, applies the plan it is given and proves, each as a job', function (): void {
    $job = static fn(string $action): MockResponse => MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => $action, 'job' => AStackThatCleansUp::THE_WORK]]), 202);
    $following = sprintf('following %s', AStackThatCleansUp::THE_WORK);
    $fake = AStackThatCleansUp::with(theSameCleanup());

    expect(whatTheCleanupWorkCameTo(libraryCleanersAnswering($job('cleanup-plan'))->plan(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toBe($following)
        ->and(whatTheCleanupWorkCameTo($fake->plan(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toBe($following);

    $planned = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

    expect($planned->getRequest()->resolveEndpoint())->toBe('/api/actions/cleanup-plan')
        ->and($planned->headers()->get('Idempotency-Key'))->toMatch('/\S/');

    expect(whatTheCleanupWorkCameTo(libraryCleanersAnswering($job('cleanup-apply'))->apply(aStackCleaningUp(), Session::of('a-session-not-a-secret'), ACleanupPlanId::drawnAs(THE_CLEANUP_PLAN))))->toBe($following);

    $applied = MockClient::global()->getRecordedResponses()[0]->getPendingRequest();

    expect($applied->getRequest()->resolveEndpoint())->toBe('/api/actions/cleanup-apply')
        ->and($applied->body()?->all())->toMatchArray(['id' => THE_CLEANUP_PLAN])
        ->and(whatTheCleanupWorkCameTo($fake->apply(aStackCleaningUp(), Session::of('a-session-not-a-secret'), ACleanupPlanId::drawnAs(THE_CLEANUP_PLAN))))->toBe($following);

    expect(whatTheCleanupWorkCameTo(libraryCleanersAnswering($job('cleanup-prove'))->prove(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toBe($following)
        ->and(MockClient::global()->getRecordedResponses()[0]->getPendingRequest()->getRequest()->resolveEndpoint())->toBe('/api/actions/cleanup-prove')
        ->and(whatTheCleanupWorkCameTo($fake->prove(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toBe($following)
        ->and($fake->asked())->toBe(['plan', sprintf('apply %s', THE_CLEANUP_PLAN), 'prove']);
});

it('reads a plan the library outgrew as moved, and a held cleanup as refused', function (): void {
    $refusal = static fn(string $code, int $status): MockResponse => MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'error', 'data' => ['code' => $code, 'summary' => sprintf('refused with %s', $code), 'meaning' => 'm', 'severity' => 'error', 'state' => 'actionable', 'remedies' => [['action' => 'Do this.']]]]), $status);

    expect(whatTheCleanupWorkCameTo(libraryCleanersAnswering($refusal('CLEANUP-2', 409))->apply(aStackCleaningUp(), Session::of('a-session-not-a-secret'), ACleanupPlanId::drawnAs(THE_CLEANUP_PLAN))))->toStartWith('moved: ')
        ->and(whatTheCleanupWorkCameTo(libraryCleanersAnswering($refusal('CLEANUP-4', 409))->apply(aStackCleaningUp(), Session::of('a-session-not-a-secret'), ACleanupPlanId::drawnAs(THE_CLEANUP_PLAN))))->toStartWith('refused: ')
        ->and(whatTheCleanupWorkCameTo(libraryCleanersAnswering($refusal('CLEANUP-1', 409))->plan(aStackCleaningUp(), Session::of('a-session-not-a-secret'))))->toStartWith('refused: ')
        ->and(whatTheCleanupWorkCameTo(libraryCleanersAnswering($refusal('CLEANUP-3', 404))->apply(aStackCleaningUp(), Session::of('a-session-not-a-secret'), ACleanupPlanId::drawnAs('no-such-plan'))))->toStartWith('refused: ');
});

it('reads what an apply came to once its job answers, says one still going is underway, and one the stack no longer has is ended', function (): void {
    $follow = static fn(MockResponse $answered): string => whatTheCleanupWorkCameTo(libraryCleanersAnswering($answered)->whatBecameOf(aStackCleaningUp(), Session::of('a-session-not-a-secret'), Job::named('a-job')));

    expect($follow(MockResponse::make((string) json_encode(whatAStackSaysOfCleanup()))))->toBe(aCleanupSaid(theSameCleanup()))
        ->and($follow(MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'cleanup-apply', 'job' => 'a-job', 'state' => 'running']]), 202)))->toBe('following a-job')
        ->and($follow(MockResponse::make('{"error":"no such job"}', 404)))->toBe('ended')
        ->and($follow(MockResponse::make((string) json_encode(whatAStackSaysOfCleanup([], ['proof'])))))->toBe(KindOfObstacle::AnswerCouldNotBeRead->value);
});

it('stands in for a stack with what the contract accepts', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('CleanupEnvelope', whatAStackSaysOfCleanup()))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n");
});
