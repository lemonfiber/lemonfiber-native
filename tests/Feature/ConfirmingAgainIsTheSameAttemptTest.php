<?php

declare(strict_types=1);

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Exception\Problem;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Generated\DownloadsPauseAction;
use Lemonfiber\Sdk\Generated\DownloadsResumeAction;
use Lemonfiber\Sdk\Generated\SettingsSecretAction;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Operator\Internal\Screens\AskingForHelpHere;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\TheAttemptInHand;
use Modules\Sdk\Api\TheStackDoesNotOfferIt;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhoseYes;
use Native\Mobile\Events\Screen\ScreenMounted;
use Native\Mobile\Events\Screen\ScreenResumed;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Tests\Support\EveryAdapterCallThatReads;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\WhatTheContractAccepts;

// A second press of the same yes, while the stack has not answered the first,
// is the same attempt: it goes out under the same key, so the stack carries it
// out once. Everything else that is confirmed is an attempt of its own.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** A stack to confirm things on, told apart by its letter. */
function aStackToConfirmOn(string $letter = 'c'): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat($letter, Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** @return array<string, mixed> */
function theWorkTakenOn(): array
{
    return ['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'downloads-pause', 'job' => 'a-job']];
}

/** @return array<string, mixed> */
function aRefusalOfWhatWasConfirmed(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'WISH-6', 'severity' => 'warning', 'state' => 'actionable', 'summary' => 'It did not work.', 'meaning' => 'Nothing was changed.', 'remedies' => [['action' => 'Try again.']],
    ]];
}

/** The stack taking the work on, which is an answer. */
function itTookTheWorkOn(): MockResponse
{
    return MockResponse::make((string) json_encode(theWorkTakenOn()), 202);
}

/** The network giving out before an answer came, raised as the SDK raises it, so no address is asked for its certificate. */
function noAnswerCame(): Closure
{
    return static fn(PendingRequest $asked): Unreachable => Unreachable::whenAsking($asked->getRequest()->resolveEndpoint(), 'The connection was lost');
}

/**
 * The key each of these was sent under, one after another through the same clients, the stack answering as given.
 *
 * @param list<array{ActionRequest, WhoseYes}> $sent
 * @param list<MockResponse|Closure>           $answers
 *
 * @return list<string>
 */
function theKeysTheseWentUnder(array $sent, array $answers): array
{
    MockClient::destroyGlobal();
    $clients = new PinnedClients();
    $entropy = SequencedEntropy::counting();
    $keys = [];
    MockClient::global(['*' => static function (PendingRequest $asked) use (&$keys, &$answers): MockResponse {
        $key = $asked->headers()->get('Idempotency-Key');
        $keys[] = is_string($key) ? $key : '';
        $answer = array_shift($answers) ?? itTookTheWorkOn();

        return $answer instanceof MockResponse ? $answer : MockResponse::make()->throw($answer);
    }]);

    foreach ($sent as [$action, $yes]) {
        try {
            GatedClient::of($clients, aStackToConfirmOn(), Session::of('a-session-not-a-secret'))->act($action, $entropy->nonce()->shown(), $yes);
        } catch (Problem) {
            continue;
        }
    }

    return $keys;
}

/** @return array{ActionRequest, WhoseYes} */
function confirmed(ActionRequest $action): array
{
    return [$action, WhoseYes::APersons];
}

it('sends what is confirmed again before an answer under the same key', function (?MockResponse $instead): void {
    $pause = confirmed(new DownloadsPauseAction(offer: 'an-offer'));
    [$first, $again, $afterTheAnswer] = theKeysTheseWentUnder([$pause, $pause, $pause], [$instead ?? noAnswerCame(), itTookTheWorkOn(), itTookTheWorkOn()]);

    expect($again)->toBe($first)
        ->and($afterTheAnswer)->not->toBe($first);
})->with([
    'the connection was lost' => [null],
    'something before the stack failed' => [MockResponse::make('<html>Bad gateway</html>', 502)],
    'what came back was no answer of a stack' => [MockResponse::make('not json at all')],
]);

it('sends what is confirmed again after a refusal under a new key', function (int $status): void {
    $pause = confirmed(new DownloadsPauseAction(offer: 'an-offer'));
    $refusal = MockResponse::make((string) json_encode(aRefusalOfWhatWasConfirmed()), $status);
    [$first, $again] = theKeysTheseWentUnder([$pause, $pause], [$refusal, itTookTheWorkOn()]);

    expect($again)->not->toBe($first);
})->with([400, 409, 500]);

it('sends a changed request under a new key, and what was confirmed before it as well', function (): void {
    $pause = confirmed(new DownloadsPauseAction(offer: 'an-offer'));
    $another = confirmed(new DownloadsPauseAction(offer: 'another-offer'));
    $resume = confirmed(new DownloadsResumeAction(offer: 'an-offer'));
    $keys = theKeysTheseWentUnder([$pause, $another, $resume, $pause], [noAnswerCame(), noAnswerCame(), itTookTheWorkOn(), itTookTheWorkOn()]);

    expect(array_unique($keys))->toHaveCount(4);
});

it('keeps the attempt while the app asks what something would come to or sends something by itself', function (): void {
    $pause = confirmed(new DownloadsPauseAction(offer: 'an-offer'));
    $rehearsal = [new DownloadsPauseAction()->rehearsed(), WhoseYes::Nobodys];
    $byItself = [new DownloadsPauseAction(offer: 'an-offer'), WhoseYes::Nobodys];
    [$first, $asked, $askedAgain, $sentByItself, $again] = theKeysTheseWentUnder(
        [$pause, $rehearsal, $rehearsal, $byItself, $pause],
        [noAnswerCame(), noAnswerCame(), itTookTheWorkOn(), itTookTheWorkOn(), itTookTheWorkOn()],
    );

    expect($again)->toBe($first)
        ->and(array_unique([$first, $asked, $askedAgain, $sentByItself]))->toHaveCount(4);
});

/**
 * Every adapter call that sends without anybody having confirmed what it sends: a question about what an act would come to, a rehearsal of one, or what the app sends by itself.
 *
 * @var list<string>
 */
const NOBODY_CONFIRMED_IT = [
    'Adjustments::wouldBe',
    'Allowers::rehearse',
    'Askers::rehearse',
    'Automators::previewTheSync',
    'Broadcasters::renew',
    'Broadcasters::stop',
    'CertificateReplacers::read',
    'CrossSeeders::look',
    'Extenders::readProving',
    'Extenders::rehearseInstalling',
    'Extenders::rehearseRemoving',
    'Extenders::rehearseRunning',
    'Extenders::rehearseUpdating',
    'Fillers::whatItWouldComeTo',
    'Forgetters::whatWouldGo',
    'Graders::wouldBe',
    'GrantChangers::read',
    'Grantors::aGrantFor',
    'LibraryCleaners::plan',
    'Linesmen::rehearse',
    'Menders::wouldPutRight',
    'Pausers::rehearse',
    'PlaceKeepers::keep',
    'Releasers::whatItWouldCost',
    'Removers::wouldRemove',
    'Resetters::wouldRevert',
    'Restorers::rehearse',
    'Reversers::look',
    'Scouts::wouldMoveIn',
    'Speakers::spoke',
    'Supervisors::rehearsed',
    'Switchers::rehearse',
    'Tuners::rehearse',
    'Upgraders::whatItWouldComeTo',
    'Ushers::wouldGiveANewWayIn',
    'Ushers::wouldInvite',
    'Wirers::rehearseAdopting',
];

/**
 * Whether this call, made between two presses of the same yes nothing answered, leaves the second its key, or nothing where the call sends no act.
 *
 * @param Closure(PinnedClients): object $call
 */
function theSecondPressKeepsItsKey(Closure $call): ?bool
{
    $sent = [];
    MockClient::destroyGlobal();
    MockClient::global(['*' => static function (PendingRequest $asked) use (&$sent): MockResponse {
        $key = $asked->headers()->get('Idempotency-Key');

        if (is_string($key)) {
            $sent[] = $key;
        }

        return MockResponse::make()->throw(noAnswerCame());
    }]);
    $clients = new PinnedClients();
    $press = static function (string $fresh) use ($clients): void {
        try {
            GatedClient::of($clients, aStackToConfirmOn(), Session::of('a-session-not-a-secret'))->act(new DownloadsPauseAction(offer: 'the-offer-pressed-on'), $fresh, WhoseYes::APersons);
        } catch (Problem|TheStackDoesNotOfferIt) {
            return;
        }
    };

    $press('the-first-press');
    $call($clients);
    $press('the-second-press');

    return count($sent) === 2 ? null : end($sent) === 'the-first-press';
}

it('keeps the attempt in hand over every call nobody confirmed, and over no other that sends an act', function (): void {
    $kept = [];
    $replaced = [];

    foreach (array_keys(EveryAdapterCallThatReads::all()) as $which) {
        $keeps = theSecondPressKeepsItsKey(static fn(PinnedClients $clients): object => EveryAdapterCallThatReads::all($clients)[$which]());

        if ($keeps === true) {
            $kept[] = $which;
        }

        if ($keeps === false) {
            $replaced[] = $which;
        }
    }

    sort($kept);

    expect($kept)->toBe(NOBODY_CONFIRMED_IT)
        ->and($replaced)->not->toBe([]);
});

it('names the same thing confirmed on another stack an attempt of its own', function (): void {
    $attempt = new TheAttemptInHand();
    $keys = array_map(
        static fn(string $letter, string $fresh): string => $attempt->named(aStackToConfirmOn($letter), new DownloadsPauseAction(), IdempotencyKey::of($fresh))->sent(),
        ['c', 'd', 'c'],
        ['first', 'second', 'third'],
    );

    expect($keys)->toBe(['first', 'second', 'third']);
});

it('holds no secret a request carries', function (): void {
    $attempt = new TheAttemptInHand();
    $attempt->named(aStackToConfirmOn(), new SettingsSecretAction(secret: 'indexer.key', value: 'a-secret-value'), IdempotencyKey::of('first'));

    expect(print_r($attempt, return: true))->not->toContain('a-secret-value');
});

it('lets go of the attempt once a screen opens or is come back to', function (ScreenMounted|ScreenResumed $event): void {
    $attempt = app(TheAttemptInHand::class);
    $press = static fn(string $fresh): string => $attempt->named(aStackToConfirmOn(), new DownloadsPauseAction(), IdempotencyKey::of($fresh))->sent();

    expect([$press('first'), $press('second')])->toBe(['first', 'first']);

    event($event);

    expect($press('third'))->toBe('third');
})->with([
    'opened' => [new ScreenMounted(AskingForHelpHere::class, '/')],
    'come back to' => [new ScreenResumed(AskingForHelpHere::class, '/')],
]);

it('stands in for a stack with answers a stack could send', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('JobEnvelope', theWorkTakenOn()))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aRefusalOfWhatWasConfirmed()))->toBe([]);
});
