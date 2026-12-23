<?php

declare(strict_types=1);

namespace Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack;

/**
 * D10 — the sets an answer's word is still refused for, each with why: words
 * that are the shape of the answer rather than a value in it.
 */
final readonly class StructuralSets
{
    /** @var array<class-string, string> by enum, why a word outside it is refused */
    public const array OF = [
        'Modules\Kernel\Api\WireVersion' => 'the envelope\'s wire version: an answer in a version this app does not speak is refused whole, naming both',
    ];
}
