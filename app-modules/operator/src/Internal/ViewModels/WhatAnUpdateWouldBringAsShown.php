<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What the update on offer would bring, counted for the screen that offers it. */
final readonly class WhatAnUpdateWouldBringAsShown
{
    /**
     * @param int  $services   how many of the stack's own services move to another version
     * @param int  $updates    how many plugins are updated
     * @param int  $moves      how many parts move onto their plugin
     */
    public function __construct(public int $services, public int $updates, public int $moves) {}

    /** Whether it brings more than the stack's own services. */
    public function bringsPlugins(): bool
    {
        return $this->updates + $this->moves > 0;
    }
}
