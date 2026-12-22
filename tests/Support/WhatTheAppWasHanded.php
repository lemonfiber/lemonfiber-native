<?php

declare(strict_types=1);

namespace Tests\Support;

use function array_key_exists;
use function array_map;
use function print_r;
use function str_contains;
use function str_starts_with;

use Throwable;

/**
 * What the app's own code was handed on the way to a refusal, printed: the arguments of each of its calls the trace holds.
 *
 * A trace keeps every argument of every call it passes through, so a value a
 * call was handed is in it unless the parameter is marked sensitive. Only the
 * app's own calls are printed: this suite's are not, and a refusal handed on
 * is named rather than printed, since its own trace reaches this suite's calls.
 * A test reads whether this holds a secret, and never prints it.
 */
final readonly class WhatTheAppWasHanded
{
    public static function on(Throwable $thrown): string
    {
        $handed = [];

        foreach ($thrown->getTrace() as $frame) {
            if (self::isTheAppsOwn($frame) && array_key_exists('args', $frame)) {
                $handed[] = array_map(static fn(mixed $one): mixed => $one instanceof Throwable ? $one::class : $one, $frame['args']);
            }
        }

        return print_r($handed, return: true);
    }

    /**
     * Whether a call in a trace is to the app's own code, and not to this suite's.
     *
     * @param array{class?: class-string} $frame
     */
    private static function isTheAppsOwn(array $frame): bool
    {
        $class = array_key_exists('class', $frame) ? $frame['class'] : '';

        return str_starts_with($class, 'Modules\\') && ! str_contains($class, '\\Tests\\');
    }
}
