<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** One line saying when something happened, or is still to. */
final readonly class AMomentToSayAsShown
{
    /**
     * @param string     $said the catalogue key of the line, which takes the span as `when`
     * @param AgoAsShown $when how long ago it was, or how far ahead it is
     */
    public function __construct(public string $said, public AgoAsShown $when) {}
}
