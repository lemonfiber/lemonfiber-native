<?php

declare(strict_types=1);

use Lemonfiber\Companion\PHPStan\Rules\ClosedSets\OutsideVocabularies;
use Lemonfiber\Companion\PHPStan\Rules\OneHome\Coincidences;
use Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack\NotYetSwept;
use Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack\StructuralSets;
use Tests\Support\Tree;

// D8's list of what it leaves alone is held to a ceiling that may fall and
// may not rise, and every entry D8 and D9 leave alone must still name
// something: a fixed site that leaves its entry behind would exempt whatever
// comes to take its name.

// D8 — a closed set of strings is an enum
it('lets the list of files allowed a set of strings instead of an enum only shrink', function (): void {
    $ceiling = 1;

    expect(count(OutsideVocabularies::IN))->toBeLessThanOrEqual($ceiling, sprintf(
        "D8 leaves %d files alone, and the ceiling is %d.\n"
        . 'A closed set of strings is an enum; make it one, rather than a line in '
        . "OutsideVocabularies (D8).\n",
        count(OutsideVocabularies::IN),
        $ceiling,
    ));
});

it('leaves alone only constants that are still declared', function (): void {
    $gone = [];

    foreach (Coincidences::named() as $constant) {
        [$class, $name] = explode('::', $constant, 2);

        $declared = (class_exists($class) || trait_exists($class)) && new ReflectionClass($class)->hasConstant($name);

        if (! $declared) {
            $gone[] = $constant;
        }
    }

    expect($gone)->toBe([], sprintf(
        "Coincidences names constants nothing declares:\n  %s\n\nTake each one off the list (D9).",
        implode("\n  ", $gone),
    ));
});

it('leaves alone only files that are there', function (): void {
    $gone = [];

    foreach (array_keys(OutsideVocabularies::IN) as $path) {
        if (! is_file(Tree::at($path))) {
            $gone[] = $path;
        }
    }

    expect($gone)->toBe([], sprintf(
        "OutsideVocabularies names files that are not there:\n  %s\n\nTake each one off the list (D8).",
        implode("\n  ", $gone),
    ));
});

it('says what each constant it leaves alone means, and whose words each file reads', function (): void {
    $unsaid = [];

    foreach (Coincidences::OF as $class => $constants) {
        foreach ($constants as $constant => $meaning) {
            if (trim($meaning) === '') {
                $unsaid[] = sprintf('%s::%s', $class, $constant);
            }
        }
    }

    foreach (OutsideVocabularies::IN as $file => $whose) {
        if (trim($whose) === '') {
            $unsaid[] = $file;
        }
    }

    expect($unsaid)->toBe([], sprintf(
        "These are left alone without saying why:\n  %s\n\nSay what each means (D8, D9).",
        implode("\n  ", $unsaid),
    ));
});

it('lets the list of readers not yet reading every word through TheWord only shrink', function (): void {
    $ceiling = 108;

    expect(count(NotYetSwept::IN))->toBeLessThanOrEqual($ceiling, sprintf(
        "D10 leaves %d readers refusing a word they have no word for, and the ceiling is %d.\n"
        . 'Read the word through TheWord, rather than add a line to NotYetSwept (D10).' . "\n",
        count(NotYetSwept::IN),
        $ceiling,
    ));
});

it('leaves only readers that are there unswept, each with the area that sweeps it', function (): void {
    $wrong = [];

    foreach (NotYetSwept::IN as $path => $area) {
        if (! is_file(Tree::at($path)) || trim($area) === '') {
            $wrong[] = $path;
        }
    }

    expect($wrong)->toBe([], sprintf(
        "NotYetSwept names readers that are not there, or names no area for them:\n  %s\n\nTake each one off the list, or name its area (D10).",
        implode("\n  ", $wrong),
    ));
});

it('says why every set whose word is still refused is the answer\'s shape', function (): void {
    $unsaid = [];

    foreach (StructuralSets::OF as $set => $why) {
        if (! enum_exists($set) || trim($why) === '') {
            $unsaid[] = $set;
        }
    }

    expect($unsaid)->toBe([], sprintf(
        "StructuralSets names sets that are not enums, or says nothing of why:\n  %s\n\nTake each one off the list, or say why (D10).",
        implode("\n  ", $unsaid),
    ));
});
