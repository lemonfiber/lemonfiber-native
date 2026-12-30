<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * The unit a size is said in, and the only place its bands are decided.
 *
 * The units and the bands are the terminal's own, so one count is the same
 * text in both.
 *
 * Declared largest first, which {@see HowBig} reads: a size is said in the
 * first unit it fills.
 */
enum SizeUnit: string
{
    case Tebibytes = 'tebibytes';
    case Gibibytes = 'gibibytes';
    case Mebibytes = 'mebibytes';
    case Kibibytes = 'kibibytes';
    case Bytes = 'bytes';

    /** How many bytes one of this unit is, which is what the bands are. */
    public function bytes(): int
    {
        return match ($this) {
            self::Tebibytes => BinaryPrefix::Tebi->value,
            self::Gibibytes => BinaryPrefix::Gibi->value,
            self::Mebibytes => BinaryPrefix::Mebi->value,
            self::Kibibytes => BinaryPrefix::Kibi->value,
            self::Bytes => 1,
        };
    }

    /** The line a size in this unit is said with, as a key built from the case. */
    public function saidOnTheScreen(): string
    {
        return sprintf('sizes.%s', $this->value);
    }
}
