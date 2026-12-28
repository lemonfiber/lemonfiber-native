<?php

declare(strict_types=1);

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Obstacle;
use Modules\Operator\Internal\ViewModels\ARefusalAsShown;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\EveryAdapterCallThatReads;
use Tests\Support\WhatMarkupDraws;
use Tests\Support\WhatTheContractAccepts;

// A stack that answers with a problem is never said to have given no answer.
//
// Every adapter call there is, from the one list the rule in
// `EveryAdapterAnswersWhatItCannotReadTest` holds to the adapters, is answered
// with a problem of the stack's own, and what the operator's one drawing of a
// refusal makes of it is read. A call added without this fails here.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/**
 * A problem document of the stack's, with two ways out.
 *
 * @return array<string, mixed>
 */
function aProblemWithTwoWaysOut(string $code, string $summary): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => $code,
        'severity' => 'error',
        'state' => 'guided',
        'summary' => $summary,
        'meaning' => 'Nothing was started.',
        'remedies' => [['action' => 'Connect the drive'], ['action' => 'Name the location again', 'detail' => 'lemonfiber config set LIBRARY_PATH']],
    ]];
}

/** Answer every request with this problem, as a stack that failed. */
function answerEverythingWithAProblem(string $code, string $summary): void
{
    MockClient::destroyGlobal();
    MockClient::global(['*' => MockResponse::make((string) json_encode(aProblemWithTwoWaysOut($code, $summary)), 500)]);
}

/** The refusal or the obstacle an outcome carries, or nothing where it carries neither. */
function whatStoppedIt(object $outcome): ARefusalInItsWords|Obstacle|null
{
    return $outcome instanceof ARefusalInItsWords || $outcome instanceof Obstacle
        ? $outcome
        : array_find(get_mangled_object_vars($outcome), static fn(mixed $held): bool => $held instanceof ARefusalInItsWords || $held instanceof Obstacle);
}

/** What the operator is drawn of it, as one line, or which obstacle it was said as where no refusal is drawn. */
function whatTheOperatorIsDrawnOf(ARefusalInItsWords|Obstacle|null $stopped): string
{
    $shown = match (true) {
        $stopped instanceof ARefusalInItsWords => ARefusalAsShown::of($stopped),
        $stopped instanceof Obstacle => ARefusalAsShown::in($stopped),
        default => null,
    };

    if ($shown instanceof ARefusalAsShown) {
        return WhatMarkupDraws::outline('<x-operator::refused-in-its-words :refused="$refused" />', ['refused' => $shown]);
    }

    return sprintf('no refusal: %s', $stopped instanceof Obstacle ? $stopped->kind()->value : 'neither an obstacle nor a refusal');
}

dataset('every adapter call', static function (): Generator {
    foreach (EveryAdapterCallThatReads::all() as $which => $ask) {
        yield $which => [$ask];
    }
});

it('draws the stack\'s words and both ways out wherever the stack answered with a problem', function (Closure $ask): void {
    answerEverythingWithAProblem('NOT-A-CODE-9', 'A folder was left behind at the mount point');
    $outcome = $ask();

    expect(is_object($outcome) ? whatTheOperatorIsDrawnOf(whatStoppedIt($outcome)) : 'nothing')
        ->toContain('A folder was left behind at the mount point')
        ->toContain('Nothing was started.')
        ->toContain('Connect the drive')
        ->toContain('Name the location again')
        ->toContain('lemonfiber config set LIBRARY_PATH');
})->with('every adapter call');

it('says the stack refused it, with its code, where the problem carries no sentence', function (Closure $ask): void {
    answerEverythingWithAProblem('NOT-A-CODE-9', ' ');
    $outcome = $ask();

    expect(is_object($outcome) ? whatTheOperatorIsDrawnOf(whatStoppedIt($outcome)) : 'nothing')
        ->toContain(WhatMarkupDraws::words('connection.stack_refused'))
        ->toContain('NOT-A-CODE-9');
})->with('every adapter call');

it('stands in for a stack with a problem the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aProblemWithTwoWaysOut('NOT-A-CODE-9', 'A folder was left behind at the mount point')))->toBe([]);
});
