<?php

declare(strict_types=1);

namespace Modules\Design\View;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\Internal\AsItIsRead;

/** A component that draws the text in its slot as the person looking is shown it. */
trait ReadsItsSlot
{
    private readonly WhichThemeIsOnTheGlass $glass;

    public function asRead(Htmlable $slot): HtmlString
    {
        return new HtmlString(AsItIsRead::on($this->glass, $slot->toHtml()));
    }
}
