<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The walk a stack has on offer before one starts, flattened for a template. */
final readonly class TheWalkOnOfferAsShown
{
    /**
     * @param string $heading   the catalogue key for what the offer is: a walk it would give, a reason it would stop at, or that the stack did not say
     * @param string $said      the catalogue key for the walk's sentence or the reason's, or empty where the stack did not say
     * @param bool   $wouldStop whether a walk started now would stop at first
     */
    public function __construct(
        public string $heading,
        public string $said,
        public bool $wouldStop,
    ) {}
}
