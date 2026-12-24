<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function implode;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Sdk\Api\RosterIsUnreadable;
use Modules\Sdk\Internal\TheMarksRead;

use function sprintf;

/**
 * A proof a mark names, as `marked[].proofs` carries it, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function aProofTheMarkNames(array $changed = []): array
{
    return [
        'proof' => 'answers',
        'of' => 'sonarr',
        'establishes' => 'It answers on its port',
        'came_to' => ['outcome' => 'failed', 'faults' => ['It answered 502']],
        ...$changed,
    ];
}

/**
 * A status payload carrying a service stopped again and one left running, each with the proofs its mark names, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function aStatusWithMarks(array $changed = []): array
{
    return [
        'marked' => [
            ['service' => 'radarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['of' => 'radarr'])]],
            ['service' => 'sonarr', 'stands' => ['is' => 'running', 'because' => ' the engine did not answer '], 'proofs' => [aProofTheMarkNames(['came_to' => ['outcome' => 'unproven', 'why' => 'it did not settle']])]],
        ],
        ...$changed,
    ];
}

/** Every mark, folded to one line each. */
function theMarksRead(TheMarksOnServices $marked): string
{
    $said = [];

    foreach ($marked as $mark) {
        $proofs = [];

        foreach ($mark->proofs() as $proof) {
            $proofs[] = sprintf('%s of %s: %s (%s)', $proof->proof(), $proof->service(), $proof->cameTo()->says()->value, implode(', ', iterator_to_array($proof->cameTo()->said(), preserve_keys: true)));
        }

        $said[] = sprintf(
            '%s %s%s: %s',
            $mark->service()->named(),
            $mark->isLeftRunning() ? 'left running' : 'stopped again',
            $mark->because() === '' ? '' : sprintf(' because %s', $mark->because()),
            $mark->isHeldBack() ? 'held back' : implode('; ', $proofs),
        );
    }

    return implode(' | ', $said);
}

/**
 * What reading this payload refused with.
 *
 * @param array<mixed> $data
 */
function whyTheMarksWereRefused(array $data): string
{
    try {
        TheMarksRead::in($data);
    } catch (RosterIsUnreadable $why) {
        return $why->getMessage();
    }

    return 'read';
}

it('reads each service stopped again or left running, with the stack\'s reason and every proof the mark names', function (): void {
    expect(theMarksRead(TheMarksRead::in(aStatusWithMarks())))
        ->toBe('radarr stopped again: answers of radarr: failed (It answered 502) | sonarr left running because the engine did not answer: answers of sonarr: unproven (it did not settle)');
});

it('reads a stack marking nothing as no mark', function (): void {
    expect(TheMarksRead::in(aStatusWithMarks(['marked' => []])))->toHaveCount(0);
});

it('reads proofs and a reason left out or sent as null as held back, never as none failed', function (): void {
    $read = iterator_to_array(TheMarksRead::in(aStatusWithMarks(['marked' => [
        ['service' => 'radarr', 'stands' => ['is' => 'stopped']],
        ['service' => 'sonarr', 'stands' => ['is' => 'running', 'because' => null], 'proofs' => null],
    ]])), preserve_keys: true);

    expect(theMarksRead(TheMarksOnServices::these(...$read)))->toBe('radarr stopped again: held back | sonarr left running: held back')
        ->and($read[0])->toBeInstanceOf(AServiceMark::class)
        ->and($read[0]->isHeldBack())->toBeTrue();
});

it('reads a mark naming no proof as one that names none, apart from one held back', function (): void {
    $read = iterator_to_array(TheMarksRead::in(aStatusWithMarks(['marked' => [['service' => 'radarr', 'stands' => ['is' => 'stopped'], 'proofs' => []]]])), preserve_keys: true);

    expect($read[0]->isHeldBack())->toBeFalse()
        ->and($read[0]->proofs())->toHaveCount(0);
});

it('keeps a proof a mark names with no question beside it', function (): void {
    $proof = iterator_to_array(iterator_to_array(TheMarksRead::in(aStatusWithMarks()), preserve_keys: true)[0]->proofs(), preserve_keys: true)[0];

    expect($proof)->toBeInstanceOf(AProof::class)
        ->and([$proof->asks(), $proof->why()])->toBe(['', '']);
});

it('refuses what it cannot read, naming where it sits', function (array $data, string $where): void {
    expect(whyTheMarksWereRefused($data))->toContain(sprintf('`%s`', $where));
})->with([
    'no marks at all' => [aStatusWithMarks(['marked' => null]), 'marked'],
    'a mark that is a word' => [aStatusWithMarks(['marked' => ['sonarr']]), 'marked.0'],
    'a mark on no service' => [aStatusWithMarks(['marked' => [['stands' => ['is' => 'stopped']]]]), 'marked.0.service'],
    'a mark standing nowhere' => [aStatusWithMarks(['marked' => [['service' => 'sonarr']]]), 'marked.0.stands'],
    'a mark saying nothing of where it stands' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => []]]]), 'marked.0.stands.is'],
    'a mark standing on a word that is not one' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 7]]]]), 'marked.0.stands.is'],
    'a reason that is a number' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'running', 'because' => 7]]]]), 'marked.0.stands.because'],
    'proofs that are a word' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => 'answers']]]), 'marked.0.proofs'],
    'a proof that is a word' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => ['answers']]]]), 'marked.0.proofs.0'],
    'a proof with no claim' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['establishes' => ' '])]]]]), 'marked.0.proofs.0.establishes'],
    'a proof of no service' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['of' => null])]]]]), 'marked.0.proofs.0.of'],
    'a proof that came to nothing' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['came_to' => null])]]]]), 'marked.0.proofs.0.came_to'],
    'an outcome this app has no reading for' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['came_to' => ['outcome' => 'not_asked']])]]]]), 'marked.0.proofs.0.came_to.outcome'],
    'a failure with no faults' => [aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['came_to' => ['outcome' => 'failed']])]]]]), 'marked.0.proofs.0.came_to.faults'],
]);

it('reads a mark standing on a word this app has no word for as something, with its service and proofs and the marks beside it', function (): void {
    $read = iterator_to_array(TheMarksRead::in(aStatusWithMarks(['marked' => [
        ['service' => 'sonarr', 'stands' => ['is' => 'from-a-newer-stack', 'because' => 'it is new'], 'proofs' => [aProofTheMarkNames()]],
        ['service' => 'radarr', 'stands' => ['is' => 'stopped'], 'proofs' => []],
    ]])), preserve_keys: true);

    expect($read)->toHaveCount(2)
        ->and($read[0]->isSaidInSomethingElse())->toBeTrue()
        ->and($read[0]->service()->named())->toBe('sonarr')
        ->and($read[0]->isLeftRunning())->toBeFalse()
        ->and($read[0]->proofs())->toHaveCount(1)
        ->and($read[1]->isSaidInSomethingElse())->toBeFalse()
        ->and($read[1]->service()->named())->toBe('radarr');
});

it('names every outcome a proof asked comes to when one says it was not asked', function (): void {
    $notAsked = whyTheMarksWereRefused(aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['came_to' => ['outcome' => 'not_asked']])]]]]));

    expect($notAsked)->toContain('`not_asked`', '`passed`')
        ->and($notAsked)->not->toContain('`something`');
});

it('reads a proof that came to a word this app has no word for as something', function (): void {
    expect(whyTheMarksWereRefused(aStatusWithMarks(['marked' => [['service' => 'sonarr', 'stands' => ['is' => 'stopped'], 'proofs' => [aProofTheMarkNames(['came_to' => ['outcome' => 'maybe']])]]]])))->toBe('read');
});
