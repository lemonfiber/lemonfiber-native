<?php

declare(strict_types=1);

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\DecidesAnAct;
use Modules\Kernel\Api\GivingBackRoom;
use Modules\Kernel\Api\Notifier;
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

/**
 * Whether a class holds, in a typed property at any depth up to `$depth`, a word that decides an act.
 *
 * A list is untyped to reflection, so a word held only inside one is not seen.
 */
function holdsAWordThatDecides(string $class, int $depth): bool
{
    if ($depth === 0 || ! class_exists($class)) {
        return false;
    }

    foreach (new ReflectionClass($class)->getProperties() as $property) {
        $type = $property->getType();

        if ($type instanceof ReflectionNamedType && (decidesAnAct($type->getName()) || holdsAWordThatDecides($type->getName(), $depth - 1))) {
            return true;
        }
    }

    return false;
}

/**
 * The ports that ask the stack: those the `sdk` module implements.
 *
 * The `sdk` module is the one adapter that names the SDK (E3), so a port it
 * implements is one whose act leaves this app for the stack. A port only the
 * device, the vault or a store implements draws, keeps or reads on the phone,
 * and asks the stack nothing.
 *
 * @return list<string>
 */
function portsThatAskTheStack(): array
{
    $adapters = [];

    foreach (Module::populated() as $module) {
        if ($module->name === 'sdk') {
            $adapters = $module->classNames();
        }
    }

    $ports = [];

    foreach ($adapters as $adapter) {
        foreach (new ReflectionClass($adapter)->getInterfaceNames() as $port) {
            $ports[] = $port;
        }
    }

    return array_values(array_unique($ports));
}

it('finds the ports that ask the stack among those the sdk module implements, and no port only the device implements', function (): void {
    $ports = portsThatAskTheStack();

    expect($ports)->toContain(GivingBackRoom::class)
        ->and($ports)->not->toContain(Notifier::class);
});

it('has every act a port asks of the stack, one the sdk module implements, carrying a word that decides it, refuse a word this app has no word for', function (): void {
    $asked = [];
    $unrefused = [];

    foreach (portsThatAskTheStack() as $port) {
        if (! interface_exists($port)) {
            continue;
        }

        foreach (new ReflectionClass($port)->getMethods() as $method) {
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                $act = $type instanceof ReflectionNamedType ? $type->getName() : '';

                if (class_exists($act)) {
                    $asked[] = $act;

                    if (! decidesAnAct($act) && holdsAWordThatDecides($act, 4)) {
                        $source = (string) file_get_contents((string) new ReflectionClass($act)->getFileName());

                        if (! str_contains($source, 'NotAWordToSend::for(')) {
                            $unrefused[] = sprintf('%s, asked of %s::%s()', $act, $port, $method->getName());
                        }
                    }
                }
            }
        }
    }

    expect($asked)->not->toBe([])
        ->and(array_values(array_unique($unrefused)))->toBe([], sprintf(
            "These acts carry a word that decides them, and nothing refuses one this app has no word for before it is sent:\n  %s\n\nThrow NotAWordToSend::for() where the act is made, when TheActItDecides::isOffered() says no (D10).",
            implode("\n  ", array_values(array_unique($unrefused))),
        ));
});
