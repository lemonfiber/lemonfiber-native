<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One scheduled run that goes on after a stop. */
final readonly class ARunStillGoingAsShown
{
    /**
     * @param string $service   the service it is a run of
     * @param string $endedWith the command that ends it before it ends by itself
     */
    public function __construct(public string $service, public string $endedWith) {}
}
