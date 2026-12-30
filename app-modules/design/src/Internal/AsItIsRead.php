<?php

declare(strict_types=1);

namespace Modules\Design\Internal;

use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\Api\WhoseTheme;
use Modules\Kernel\Api\OnOneLine;

/**
 * A text as the person looking is shown it: an operator as it was sent, since a
 * path or a command says something with its spaces, and a member on one line.
 *
 * Every text a shared component draws passes here, so who is looking decides
 * it and no template does.
 */
final readonly class AsItIsRead
{
    public static function on(WhichThemeIsOnTheGlass $glass, string $said): string
    {
        return match ($glass->whose()) {
            WhoseTheme::Operator => $said,
            WhoseTheme::Member => OnOneLine::of($said)->text,
        };
    }
}
