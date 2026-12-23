<?php

declare(strict_types=1);

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\DecidesAnAct;
use Modules\Kernel\Api\TheActItDecides;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Tests\Support\Imports;
use Tests\Support\Module;

// D10 — a word of a closed set an answer carries is read through TheWord, and
// the set it is read into has a case for a word this app has no word for.
//
// The analyser holds the reading: in the SDK, an enum's `tryFrom` is written
// only inside `TheWord::in`, with the same set's `Something` beside it. That
// call only type-checks where the set implements `AWordFromTheStack`, which can
// require no case, so this holds each such set to the case the reader hands
// back. A set whose word decides what an act does carries `#[DecidesAnAct]`,
// is a word from the stack, and every class holding one asks `TheActItDecides`
// whether the act may be offered, so an act this app cannot name is withheld.

/** @return list<string> every class, interface and enum declared under every module's source */
function everyClassOfEveryModule(): array
{
    $found = [];

    foreach (Module::populated() as $module) {
        foreach ($module->classes() as $file) {
            $found[] = Imports::declaredName($file);
        }
    }

    return $found;
}

/** Whether a type is a set of words from the stack whose word decides an act. */
function decidesAnAct(string $type): bool
{
    return enum_exists($type) && new ReflectionClass($type)->getAttributes(DecidesAnAct::class) !== [];
}

it('holds every set whose word decides an act to being a word from the stack', function (): void {
    $deciding = array_values(array_filter(everyClassOfEveryModule(), decidesAnAct(...)));
    $outside = array_values(array_filter($deciding, static fn(string $set): bool => ! is_subclass_of($set, AWordFromTheStack::class)));

    expect($deciding)->not->toBe([])
        ->and($outside)->toBe([], sprintf(
            "These sets decide an act and are not read as words from the stack:\n  %s\n\nImplement AWordFromTheStack, with a case Something (D10).",
            implode("\n  ", $outside),
        ));
});

it('holds every set an answer\'s word is read into to a case Something, valued as every other set\'s', function (): void {
    $sets = [];
    $without = [];

    foreach (everyClassOfEveryModule() as $class) {
        if (enum_exists($class) && is_subclass_of($class, AWordFromTheStack::class)) {
            $sets[] = $class;
            $something = new ReflectionClass($class)->getConstants()['Something'] ?? null;

            if (! $something instanceof BackedEnum || $something->value !== TheWordsForSomethingElse::WORD) {
                $without[] = $class;
            }
        }
    }

    expect($sets)->not->toBe([])
        ->and($without)->toBe([], sprintf(
            "These sets an answer's word is read into have no case Something valued TheWordsForSomethingElse::WORD:\n  %s\n\nAdd `case Something = TheWordsForSomethingElse::WORD;` (D10).",
            implode("\n  ", $without),
        ));
});

it('has every class holding a word that decides an act ask whether the act may be offered', function (): void {
    $holders = [];
    $unasked = [];

    foreach (everyClassOfEveryModule() as $class) {
        if (! class_exists($class) || enum_exists($class)) {
            continue;
        }

        $reflected = new ReflectionClass($class);

        foreach ($reflected->getProperties() as $property) {
            $type = $property->getType();

            if ($type instanceof ReflectionNamedType && decidesAnAct($type->getName())) {
                $holders[] = $class;
                $source = (string) file_get_contents((string) $reflected->getFileName());

                if (! str_contains($source, sprintf('%s::isOffered(', new ReflectionClass(TheActItDecides::class)->getShortName()))) {
                    $unasked[] = sprintf('%s holds %s', $class, $type->getName());
                }
            }
        }
    }

    expect($holders)->not->toBe([])
        ->and($unasked)->toBe([], sprintf(
            "These hold a word that decides an act and never ask whether the act may be offered:\n  %s\n\nAsk TheActItDecides::isOffered() and withhold the act where it says no (D10).",
            implode("\n  ", $unasked),
        ));
});
