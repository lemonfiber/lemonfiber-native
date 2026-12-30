<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The steps of 1,024 a size is counted in, declared once.
 *
 * Binary rather than decimal, because an operator reads a size here beside the
 * one their terminal gives of the same thing.
 */
enum BinaryPrefix: int
{
    case Kibi = 1_024;
    case Mebi = 1_048_576;
    case Gibi = 1_073_741_824;
    case Tebi = 1_099_511_627_776;
}
