<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One service that did not stop, start or become healthy as a choice asked, flattened to a row. */
final readonly class AServiceNotMovedAsShown
{
    /**
     * @param string $service the service
     * @param string $because why, in the stack's words
     */
    public function __construct(public string $service, public string $because) {}
}
