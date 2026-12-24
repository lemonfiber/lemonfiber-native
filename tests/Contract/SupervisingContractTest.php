<?php

declare(strict_types=1);

use Modules\Kernel\Api\AgreedTo;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\Daemons;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Supervising;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatToDoWithIt;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\Supervisors;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheStackSupervised;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

// The Supervising contract, run against the adapter and against the fake.
//
// `G2`'s shape, and `StallingContractTest`'s argument one endpoint along: every
// test of the screen that starts and stops things will hand its subject an
// `AStackThatSupervises` and never open a socket, so a fake easier to satisfy
// than the adapter would enforce *start and stop, per service and per whole
// form* against a stack that always says yes.
//
// The verb half is the one worth the trouble. A reading that disagreed between
// the two would show a wrong listing; a verb that disagreed would be a service
// somebody's household loses while the screen says it was stopped.
//
// What is deliberately not asserted here, as there: which endpoint is called,
// which body it carries, and that the connection was pinned. The fake dials
// nothing, so a contract asking those would either fail on it or be weakened
// until it passed — they are asserted of the adapter in `SupervisorsTest`.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/**
 * The payload a stack sends where those two are what it runs.
 *
 * Separate from the response so the rule at the foot of this file reads the
 * same array the adapter is given. A fixture checked in one place and sent in
 * another is a fixture that can drift from itself.
 *
 * Four fields here are sent by every stack and read by nothing on this side:
 * `describes` on each service, and `disturbs` and `undeclared` beside them. They
 * are written out anyway, because a fixture holding only what the reader happens
 * to want is a sample of a payload no stack sends — and the next reader to be
 * written against it would be written against a shape that does not exist.
 *
 * @return array<string, mixed>
 */
function whatAStackRunningSends(): array
{
    return [
        'api_version' => 1,
        'kind' => 'status',
        'data' => [
            'condition' => 'degraded',
            'disturbs' => howLongEachVerbTakesIt(),
            'active_forms' => ['library', 'hunt'],
            'filtered' => [[
                'id' => 'qbittorrent',
                'name' => 'qBittorrent',
                'profile' => 'torrent',
                'needs' => 'torrent',
                'forms' => ['hunt'],
            ]],
            // The forms this reading was asked about. `/api/status` asks about
            // none, so a stack sends none here however many it declares — which
            // is the trap: read as the stack's forms, it draws no form at all.
            'forms' => [],
            'services' => [
                [
                    'id' => 'jellyfin',
                    'name' => 'Jellyfin',
                    'describes' => 'The library everybody watches from',
                    // A profile, and not a form: `media` is what `library`
                    // and `full` include, and no verb takes it.
                    'profile' => 'media',
                    // Two forms ask for it, and it runs once for both.
                    'forms' => ['library', 'hunt'],
                    'state' => 'healthy',
                    'criticality' => 'core',
                    'depends_on' => [],
                ],
                [
                    'id' => 'sonarr',
                    'name' => 'Sonarr',
                    'describes' => 'Fetches the series somebody is following',
                    'profile' => 'tv',
                    'forms' => ['hunt'],
                    'state' => 'failed',
                    'criticality' => 'important',
                    'depends_on' => ['jellyfin'],
                    'exit' => 137,
                ],
            ],
            // A container the machine is running that this stack's own
            // configuration does not declare. Every stack sends the field, so
            // the fixture carries it — and it is one rather than none because
            // an empty list would not tell a reader written later that the
            // rows have a shape of their own.
            'scheduled' => [],
            'undeclared' => [[
                'id' => 'a-container-somebody-started',
                'describes' => 'Something running beside the stack',
                'state' => 'running',
            ]],
            'waiting' => [
                ['service' => 'gluetun', 'wants' => [['kind' => 'setting', 'setting' => 'vpn.provider', 'choices' => ['mullvad', 'pia']], ['kind' => 'secret', 'secret' => 'vpn.key']]],
                ['service' => 'qbittorrent', 'wants' => [['kind' => 'service', 'service' => 'gluetun']]],
            ],
            'marked' => [
                ['service' => 'radarr', 'stands' => ['is' => 'stopped'], 'proofs' => [
                    ['proof' => 'answers', 'of' => 'radarr', 'establishes' => 'It answers on its port', 'came_to' => ['outcome' => 'failed', 'faults' => ['It answered 502']]],
                ]],
                ['service' => 'sonarr', 'stands' => ['is' => 'running', 'because' => 'the engine did not answer'], 'proofs' => [
                    ['proof' => 'indexes', 'of' => 'sonarr', 'establishes' => 'It reaches its indexer', 'came_to' => ['outcome' => 'unproven', 'why' => 'it did not settle']],
                ]],
                ['service' => 'lidarr', 'stands' => ['is' => 'stopped']],
            ],
        ],
    ];
}

/**
 * How long each verb takes the stack away for, as a stack states it.
 *
 * Every one of the five, because the contract requires all five and a payload
 * short of one is a payload no stack sends. Two shapes between them, so a
 * reader written against this cannot be written against only the simpler.
 *
 * @return array<string, mixed>
 */
function howLongEachVerbTakesIt(): array
{
    return [
        'restarting' => ['bound' => 'bounded', 'seconds' => 30],
        'starting' => ['bound' => 'bounded', 'seconds' => 45],
        'stopping' => ['bound' => 'bounded', 'seconds' => 20],
        'stopping_after_downloads' => ['bound' => 'open-ended', 'until' => 'downloads'],
        'switching' => ['bound' => 'bounded', 'seconds' => 60],
        'fetching' => ['bound' => 'bounded', 'seconds' => 1800],
    ];
}

/**
 * The payload a stack sends when asked which forms it declares.
 *
 * Two of the forms the bundled stack declares, spelled as it spells them, and
 * neither of them a profile any service above carries — which is what the
 * listing is asked to keep apart.
 *
 * @return array<string, mixed>
 */
function whatAStackDeclaringFormsSends(): array
{
    return [
        'api_version' => 1,
        'kind' => 'forms',
        'data' => ['forms' => [
            [
                'id' => 'library',
                'name' => 'Library',
                'description' => 'Serve what exists. Requires no third-party accounts.',
                'composable' => true,
            ],
            ['id' => 'full', 'name' => 'Full', 'description' => 'The lot.', 'composable' => true],
        ]],
    ];
}

/**
 * What the far end answers where those two are what it runs.
 *
 * @return list<MockResponse>
 */
function aRunningAnswer(): array
{
    return [MockResponse::make((string) json_encode(whatAStackRunningSends()))];
}

/**
 * What the far end answers where it is asked for the forms it declares.
 *
 * @return list<MockResponse>
 */
function aDeclaringAnswer(): array
{
    return [MockResponse::make((string) json_encode(whatAStackDeclaringFormsSends()))];
}

/**
 * Both ways of asking, each set up to produce the same answer.
 *
 * A plain function rather than a Pest dataset, matching the other contract
 * suites: a dataset whose value is a closure is resolved by Pest and handed
 * back as one argument.
 *
 * @param list<MockResponse> $answered what the far end answers, in the order it is asked
 *
 * @return array<string, Closure(): Supervising>
 */
function everyWayOfSupervising(array $answered, ?Obstacle $why = null): array
{
    return [
        'the fake' => static fn(): Supervising => $why instanceof Obstacle
            ? AStackThatSupervises::met($why)
            : AStackThatSupervises::holdingBack(TheStackSupervised::theSameRunning(), theSameWaiting())->declaring(Forms::these(Form::called('library'), Form::called('full')))->marking(theSameMarks()),
        'the adapter' => static function () use ($answered): Supervising {
            MockClient::destroyGlobal();
            MockClient::global($answered);

            return new Supervisors(new PinnedClients(), SequencedEntropy::counting());
        },
    ];
}

/** What the listing above holds back, as the fake is handed it. */
function theSameWaiting(): TheServicesWaiting
{
    return TheServicesWaiting::these(
        AServiceWaiting::for(ServiceId::called('gluetun'), WhatAServiceWaitsFor::aSetting('vpn.provider', 'mullvad', 'pia'), WhatAServiceWaitsFor::aSecret('vpn.key')),
        AServiceWaiting::for(ServiceId::called('qbittorrent'), WhatAServiceWaitsFor::aService(ServiceId::called('gluetun'))),
    );
}

/** Every service held back, with what it waits for, folded to one line. */
function everythingHeldBackIn(Supervising $supervising): string
{
    $said = [];

    foreach ($supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession())->waiting() as $waiting) {
        $wants = [];

        foreach ($waiting as $want) {
            $wants[] = $want->either(
                setting: static fn(string $setting, array $choices): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s(%s)', $setting, implode(',', $choices))),
                secret: static fn(string $secret): TheWordCarriedOut => new TheWordCarriedOut(sprintf('secret %s', $secret)),
                service: static fn(ServiceId $service): TheWordCarriedOut => new TheWordCarriedOut(sprintf('through %s', $service->named())),
                beside: static fn(ServiceId $service): TheWordCarriedOut => new TheWordCarriedOut(sprintf('beside %s', $service->named())),
                something: static fn(): TheWordCarriedOut => new TheWordCarriedOut('something'),
            )->said;
        }

        $said[] = sprintf('%s: %s', $waiting->service()->named(), implode(', ', $wants));
    }

    return implode(' | ', $said);
}

it('carries every service the stack holds back, with each setting, secret and service it waits for', function (): void {
    foreach (everyWayOfSupervising(aRunningAnswer()) as $which => $make) {
        expect(everythingHeldBackIn($make()))->toBe('gluetun: vpn.provider(mullvad,pia), secret vpn.key | qbittorrent: through gluetun', $which);
    }
});

it('carries a service held back waiting for something this app has no word for, with every other thing it and the rest wait for', function (): void {
    $sent = whatAStackRunningSends();
    $data = is_array($sent['data']) ? $sent['data'] : [];
    $waiting = [
        ['service' => 'tdarr-node', 'wants' => [['kind' => 'from-a-newer-stack', 'service' => 'tdarr'], ['kind' => 'beside', 'service' => 'tdarr'], ['kind' => 'setting', 'setting' => 'tdarr.gpu', 'choices' => null]]],
        ['service' => 'qbittorrent', 'wants' => [['kind' => 'service', 'service' => 'gluetun']]],
    ];
    MockClient::destroyGlobal();
    MockClient::global([MockResponse::make((string) json_encode([...$sent, 'data' => [...$data, 'waiting' => $waiting]]))]);

    expect(everythingHeldBackIn(new Supervisors(new PinnedClients(), SequencedEntropy::counting())))
        ->toBe('tdarr-node: something, beside tdarr, tdarr.gpu() | qbittorrent: through gluetun');
});

/** What the listing above marks, as the fake is handed it. */
function theSameMarks(): TheMarksOnServices
{
    return TheMarksOnServices::these(
        AServiceMark::stoppedAgain(ServiceId::called('radarr'))->naming(TheProofs::these(AProof::marked('answers', 'It answers on its port', WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered 502')))->askedOf(ServiceId::called('radarr')))),
        AServiceMark::leftRunning(ServiceId::called('sonarr'), 'the engine did not answer')->naming(TheProofs::these(AProof::marked('indexes', 'It reaches its indexer', WhatAProofCameTo::unproven('it did not settle'))->askedOf(ServiceId::called('sonarr')))),
        AServiceMark::stoppedAgain(ServiceId::called('lidarr')),
    );
}

/** Every mark, folded to one line. */
function everythingMarkedIn(Supervising $supervising): string
{
    $said = [];

    foreach ($supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession())->marked() as $mark) {
        $proofs = [];

        foreach ($mark->proofs() as $proof) {
            $proofs[] = sprintf('%s of %s: %s (%s)', $proof->proof(), $proof->service(), $proof->cameTo()->says()->value, implode(', ', iterator_to_array($proof->cameTo()->said(), preserve_keys: true)));
        }

        $said[] = sprintf('%s %s [%s]: %s', $mark->service()->named(), $mark->isLeftRunning() ? 'left running' : 'stopped again', $mark->because(), $mark->isHeldBack() ? 'held back' : implode('; ', $proofs));
    }

    return implode(' | ', $said);
}

it('carries every service the stack marked, how it stands, why it was left running and each proof its mark names, and a mark whose proofs were held back as that', function (): void {
    foreach (everyWayOfSupervising(aRunningAnswer()) as $which => $make) {
        expect(everythingMarkedIn($make()))->toBe('radarr stopped again []: answers of radarr: failed (It answered 502) | sonarr left running [the engine did not answer]: indexes of sonarr: unproven (it did not settle) | lidarr stopped again []: held back', $which);
    }
});

/** Every service, folded to a word each, so an order can be compared. */
function everythingRunningIn(Supervising $supervising): string
{
    return $supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession())->either(
        these: static function (Daemons $daemons): TheWordCarriedOut {
            $rows = [];

            foreach ($daemons as $daemon) {
                $rows[] = sprintf(
                    '%s/%s/%s',
                    $daemon->id()->named(),
                    $daemon->runs()->value,
                    $daemon->matters()->value,
                );
            }

            return new TheWordCarriedOut(implode(' | ', $rows));
        },
        met: static fn(Obstacle $why): TheWordCarriedOut
            => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** What the listing says it all amounts to, whichever arm it took. */
function whatTheStackAmountsTo(Supervising $supervising): string
{
    return $supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession())->either(
        these: static fn(Daemons $daemons): TheWordCarriedOut
            => new TheWordCarriedOut($daemons->running()->value),
        met: static fn(Obstacle $why): TheWordCarriedOut
            => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

/** What came back from saying a verb, as a word. */
function whatCameOfSaying(Supervising $supervising, AgreedTo $agreed): string
{
    return $supervising->told(TheStackSupervised::aStack(), TheStackSupervised::theSession(), $agreed)->either(
        started: static fn(Job $job): TheWordCarriedOut
            => new TheWordCarriedOut($job->shown()),
        met: static fn(Obstacle $why): TheWordCarriedOut
            => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('comes away with every service, how it is running, and how much it matters', function (): void {
    // All three together, in the stack's order. Which order an operator should
    // read them in is a screen's decision, made where there is a screen.
    foreach (everyWayOfSupervising(aRunningAnswer()) as $which => $make) {
        expect(everythingRunningIn($make()))->toBe(
            'jellyfin/healthy/core | sonarr/failed/important',
            $which,
        );
    }
});

it('carries the stack\'s own judgement rather than one worked out from the rows', function (): void {
    // `degraded` over two services of which one is healthy is exactly the sum a
    // phone would get wrong. Both implementations carry the word the stack
    // said, so neither can be used to build a screen that recomputes it.
    foreach (everyWayOfSupervising(aRunningAnswer()) as $which => $make) {
        expect(whatTheStackAmountsTo($make()))->toBe(HowTheStackIsRunning::Degraded->value, $which);
    }
});

/**
 * The forms a stack declares, as one line to compare.
 *
 * Every row of the status answer names its profile, so a profile read as a
 * form would show up here: a control that asks a stack for something it has
 * never heard of. The forms read off the wrong field would show up as none.
 */
function theFormsIn(Supervising $supervising): string
{
    return $supervising->formsOn(TheStackSupervised::aStack(), TheStackSupervised::theSession())->either(
        these: static function (Forms $declared): TheWordCarriedOut {
            $forms = [];

            foreach ($declared as $form) {
                $forms[] = $form->named();
            }

            return new TheWordCarriedOut(sprintf('forms: %s', implode(', ', $forms)));
        },
        met: static fn(Obstacle $why): TheWordCarriedOut
            => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('the forms are the ones the stack declares, and no profile is one of them', function (): void {
    // The status envelope says it was asked about no form and each service
    // names its profile; the stack's list of forms names `library` and `full`.
    // Only the last is a form a verb can be asked for by.
    foreach (everyWayOfSupervising(aDeclaringAnswer()) as $which => $make) {
        expect(theFormsIn($make()))->toBe('forms: library, full', $which);
    }
});

it('forms that did not arrive, or arrived unreadable, are an obstacle, not a stack with none', function (): void {
    // Reading either as a stack that declares no forms would take every form
    // control off the screen and say nothing about why.
    $table = [
        'refused' => [MockResponse::make('{"error":"gone"}', 500), KindOfObstacle::StackDidNotAnswer],
        'a form with no id' => [MockResponse::make((string) json_encode([
            'api_version' => 1,
            'kind' => 'forms',
            'data' => ['forms' => [['name' => 'Library', 'description' => 'Serve what exists.', 'composable' => true]]],
        ])), KindOfObstacle::AnswerCouldNotBeRead],
    ];

    foreach ($table as $case => [$forms, $kind]) {
        foreach (everyWayOfSupervising([$forms], Obstacle::of($kind)) as $which => $make) {
            expect(theFormsIn($make()))->toEqual($kind->value, sprintf('%s: %s', $case, $which));
        }
    }
});

it('takes a verb about a service and comes away with a name to ask about', function (): void {
    $agreed = AgreedTo::theService(WhatToDoWithIt::Stop, ServiceId::called('sonarr'));

    foreach (everyWayOfSupervising([TheStackSupervised::aStartedAnswer()]) as $which => $make) {
        expect(whatCameOfSaying($make(), $agreed))->toBe(AStackThatSupervises::THE_JOB, $which);
    }
});

it('takes the same verb about a whole form', function (): void {
    // The other half of the granularity owed — one service, and a whole form. A
    // port that took only
    // one of them would have a screen assembling the other out of services it
    // read a moment ago, which is a listing going stale between the reading and
    // the verb.
    $agreed = AgreedTo::theForm(WhatToDoWithIt::Restart, Form::called('library'));

    foreach (everyWayOfSupervising([TheStackSupervised::aStartedAnswer()]) as $which => $make) {
        expect(whatCameOfSaying($make(), $agreed))->toBe(AStackThatSupervises::THE_JOB, $which);
    }
});

/** What came of asking the stack to rehearse a verb, as a word. */
function whatCameOfRehearsing(Supervising $supervising, AgreedTo $agreed): string
{
    return $supervising->rehearsed(TheStackSupervised::aStack(), TheStackSupervised::theSession(), $agreed)->either(
        started: static fn(Job $job): TheWordCarriedOut
            => new TheWordCarriedOut($job->shown()),
        met: static fn(Obstacle $why): TheWordCarriedOut
            => new TheWordCarriedOut($why->kind()->value),
    )->said;
}

it('takes a verb to rehearse and comes away with a name to ask about', function (): void {
    $agreed = AgreedTo::theService(WhatToDoWithIt::Restart, ServiceId::called('sonarr'));

    foreach (everyWayOfSupervising([TheStackSupervised::aStartedAnswer()]) as $which => $make) {
        expect(whatCameOfRehearsing($make(), $agreed))->toBe(AStackThatSupervises::THE_JOB, $which);
    }
});

it('says the same about a rehearsal it could not ask for', function (): void {
    $agreed = AgreedTo::theService(WhatToDoWithIt::Restart, ServiceId::called('sonarr'));

    foreach (everyWayOfSupervising([MockResponse::make('', 500)], Obstacle::of(KindOfObstacle::StackDidNotAnswer)) as $which => $make) {
        expect(whatCameOfRehearsing($make(), $agreed))->toBe(KindOfObstacle::StackDidNotAnswer->value, $which);
    }
});

it('asks for a rehearsal as the same verb with `dry_run`, under a key of its own', function (): void {
    $sent = [];
    MockClient::destroyGlobal();
    MockClient::global([
        '*' => static function (PendingRequest $asked) use (&$sent): MockResponse {
            $sent[] = [
                $asked->getRequest()->resolveEndpoint(),
                $asked->body()?->all(),
                $asked->headers()->get('Idempotency-Key') !== null,
            ];

            return TheStackSupervised::aStartedAnswer();
        },
    ]);

    $supervising = new Supervisors(new PinnedClients(), SequencedEntropy::counting());
    $agreed = AgreedTo::theService(WhatToDoWithIt::Restart, ServiceId::called('sonarr'));
    $supervising->rehearsed(TheStackSupervised::aStack(), TheStackSupervised::theSession(), $agreed);
    $supervising->told(TheStackSupervised::aStack(), TheStackSupervised::theSession(), $agreed);

    expect($sent)->toBe([
        ['/api/actions/restart', ['forms' => [], 'services' => ['sonarr'], 'offer' => null, 'dry_run' => true], true],
        ['/api/actions/restart', ['forms' => [], 'services' => ['sonarr'], 'offer' => null], true],
    ]);
});

it('tells a session that has ended from a stack that is not answering', function (): void {
    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
        [MockResponse::make('not json at all'), Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfSupervising([$answered], $why) as $which => $make) {
            expect(everythingRunningIn($make()))->toBe($why->kind()->value, $which);
        }
    }
});

it('tells a refused session from a stack that did not answer, where a verb could not be delivered', function (): void {
    // The half that matters more. A verb that failed and reported nothing would
    // leave an operator tapping stop on a service that goes on running, and a
    // verb that failed and reported a refused session sends them to sign in
    // rather than to the machine.
    $agreed = AgreedTo::theService(WhatToDoWithIt::Stop, ServiceId::called('sonarr'));

    $table = [
        [MockResponse::make('{"error":"no"}', 401), Obstacle::of(KindOfObstacle::CredentialWasRefused)],
        [MockResponse::make('{"error":"gone"}', 500), Obstacle::of(KindOfObstacle::StackDidNotAnswer)],
    ];

    foreach ($table as [$answered, $why]) {
        foreach (everyWayOfSupervising([$answered], $why) as $which => $make) {
            expect(whatCameOfSaying($make(), $agreed))->toBe($why->kind()->value, $which);
        }
    }
});

it('an answer this app cannot read is an answer it could not read', function (): void {
    // A service missing its state is the shape that matters: the adapter
    // refuses it, and the refusal has to reach the screen as an obstacle rather
    // than as a raise. A listing one row short is a service nobody can turn off
    // from the phone, with nothing on the screen to say so.
    //
    // One field away from what a stack sends, and no further: everything else
    // here is what the contract asks for, so the refusal below can only be the
    // missing `state`. A fixture short of five fields would pass this case on a
    // reader that refused it for any of them.
    $answered = MockResponse::make(
        (string) json_encode([
            'api_version' => 1,
            'kind' => 'status',
            'data' => [
                'condition' => 'active',
                'disturbs' => howLongEachVerbTakesIt(),
                'active_forms' => [],
                'filtered' => [],
                'forms' => [],
                'services' => [[
                    'id' => 'jellyfin',
                    'name' => 'Jellyfin',
                    'describes' => 'The library everybody watches from',
                    'profile' => 'media',
                    'forms' => [],
                    'criticality' => 'core',
                    'depends_on' => [],
                ]],
                'scheduled' => [],
                'undeclared' => [],
                'waiting' => [],
                'marked' => [],
            ],
        ]),
    );

    foreach (everyWayOfSupervising([$answered], Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)) as $which => $make) {
        expect(everythingRunningIn($make()))->toEqual(KindOfObstacle::AnswerCouldNotBeRead->value, $which);
    }
});

it('an acknowledgement with no name in it is an answer it could not read', function (): void {
    // The state where an action was delivered and named nothing, reached through
    // the port. It must not be sent again, and there is no handle to ask after
    // it by —
    // which reaches the screen as an answer it could not read rather than as a
    // raise on a tap.
    $agreed = AgreedTo::theService(WhatToDoWithIt::Start, ServiceId::called('sonarr'));

    $answered = MockResponse::make(
        (string) json_encode(['api_version' => 1, 'kind' => 'ended', 'data' => ['action' => 'up']]),
    );

    foreach (everyWayOfSupervising([$answered], Obstacle::of(KindOfObstacle::AnswerCouldNotBeRead)) as $which => $make) {
        expect(whatCameOfSaying($make(), $agreed))->toEqual(KindOfObstacle::AnswerCouldNotBeRead->value, $which);
    }
});

it('is asked about the stack it was handed, with that stack\'s session', function (): void {
    // The half a screen cannot assert about itself. A screen holding two stacks
    // and stopping a service on the wrong machine is this requirement broken
    // exactly where it costs the most.
    $supervising = AStackThatSupervises::with(TheStackSupervised::theSameRunning());

    $supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession());

    expect($supervising->askedAbout()?->id()->stored())->toBe(TheStackSupervised::aStack()->id()->stored());
    expect($supervising->wasGivenASession())->toBeTrue();
});

it('nothing reaches the stack until a verb is agreed to', function (): void {
    // The thing worth proving about a confirmation, and only the port can say
    // it: reading a listing must not carry one out. A screen that drew a row
    // and stopped it on the way past would be caught here and nowhere else.
    $supervising = AStackThatSupervises::with(TheStackSupervised::theSameRunning());

    $supervising->running(TheStackSupervised::aStack(), TheStackSupervised::theSession());

    expect($supervising->whatItWasToldToDo())->toBe([]);

    $supervising->told(
        TheStackSupervised::aStack(),
        TheStackSupervised::theSession(),
        AgreedTo::theService(WhatToDoWithIt::Stop, ServiceId::called('sonarr')),
    );

    expect($supervising->whatItWasToldToDo())->toHaveCount(1);
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    $payloads = [
        'the listing' => ['StatusEnvelope', whatAStackRunningSends()],
        'the forms' => ['FormsEnvelope', whatAStackDeclaringFormsSends()],
        'the handle' => ['JobEnvelope', TheStackSupervised::whatATakenVerbSends()],
    ];

    foreach ($payloads as $which => [$envelope, $payload]) {
        expect(WhatTheContractAccepts::complaintsAbout($envelope, $payload))->toBe(
            [],
            sprintf("The payload this suite stands in for a stack with is not one a stack would send: %s.\n", $which),
        );
    }
});
