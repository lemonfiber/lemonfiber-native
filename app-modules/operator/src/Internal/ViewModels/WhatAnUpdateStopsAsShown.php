<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What a pending update stops, as its confirmation draws it. */
final readonly class WhatAnUpdateStopsAsShown
{
    /**
     * @param string       $said      the catalogue key for why they stop
     * @param list<string> $services  each service that stops and starts again, in the stack's order
     * @param string       $answering the one of them that answers at the household's names, or empty
     */
    public function __construct(public string $said, public array $services, public string $answering) {}
}
