<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The steps of a thousand a decimal unit is counted in, declared once.
 *
 * A kilobit and a second's thousand milliseconds are the same thousand.
 * Decimal rather than binary, because the operator compares a speed with the
 * one their line was sold at; a size is counted in {@see BinaryPrefix}.
 *
 * Backed by the count, so a constant can be declared from one.
 */
enum DecimalPrefix: int
{
    case Kilo = 1_000;

    case Mega = 1_000_000;

    case Giga = 1_000_000_000;

}
