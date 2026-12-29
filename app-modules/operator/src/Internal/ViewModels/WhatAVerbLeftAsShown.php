<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What a verb left running, flattened for a template. */
final readonly class WhatAVerbLeftAsShown
{
    /**
     * @param string                          $unwatched    what the household misses, in the stack's words, or empty
     * @param list<string>                    $outsideFence each service running outside its fence
     * @param list<AContainerLeftOverAsShown> $leftOver     each container of a service the stack no longer has
     * @param list<ARunStillGoingAsShown>     $stillGoing   each scheduled run that goes on until it ends by itself
     */
    public function __construct(public string $unwatched = '', public array $outsideFence = [], public array $leftOver = [], public array $stillGoing = []) {}
}
