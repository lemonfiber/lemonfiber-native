<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One service an update did not start again, flattened to a row. */
final readonly class AServiceStillDownAsShown
{
    /**
     * @param string $service the service
     * @param string $because why it did not start again, in the stack's words
     */
    public function __construct(public string $service, public string $because) {}
}
