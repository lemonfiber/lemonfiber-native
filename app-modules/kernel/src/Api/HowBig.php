<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_find;
use function intdiv;

/**
 * A size as it reaches a screen: the line it is said with, and what fills it.
 *
 * The same text as the terminal gives of the same count: the largest unit it
 * fills, to the nearest tenth, and bytes whole. The unit is chosen before the
 * rounding, as the terminal does.
 *
 * The figure is two whole numbers rather than one with a sign in it, because
 * the sign between them is the language's, and so the catalogue's.
 */
final readonly class HowBig
{
    /** How many parts of a unit a size is said to. */
    private const int TENTHS = 10;

    /**
     * @param string             $said    the catalogue key of the line
     * @param array<string, int> $filling how many whole units, and how many tenths beside them where the unit has parts
     */
    private function __construct(public string $said, public array $filling) {}

    /** The one place a number of bytes becomes something a person reads. */
    public static function of(int $bytes): self
    {
        $unit = array_find(SizeUnit::cases(), static fn(SizeUnit $unit): bool => $bytes >= $unit->bytes()) ?? SizeUnit::Bytes;

        if ($unit === SizeUnit::Bytes) {
            return new self($unit->saidOnTheScreen(), ['whole' => $bytes]);
        }

        $tenths = intdiv($bytes % $unit->bytes() * self::TENTHS + intdiv($unit->bytes(), 2), $unit->bytes());

        return new self($unit->saidOnTheScreen(), [
            'whole' => intdiv($bytes, $unit->bytes()) + intdiv($tenths, self::TENTHS),
            'tenths' => $tenths % self::TENTHS,
        ]);
    }
}
