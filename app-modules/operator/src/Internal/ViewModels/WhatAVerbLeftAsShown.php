<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What a verb left running that is not as the stack is written, flattened for a template. */
final readonly class WhatAVerbLeftAsShown
{
    /**
     * @param string                          $unwatched    what the household misses, in the stack's words, or empty
     * @param list<string>                    $outsideFence each service running outside its fence
     * @param list<AContainerLeftOverAsShown> $leftOver     each container of a service the stack no longer has
     */
    public function __construct(public string $unwatched = '', public array $outsideFence = [], public array $leftOver = []) {}
}
