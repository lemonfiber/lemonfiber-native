<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the stack offers as an update: the name a yes to it carries back, and what taking it stops, which that name covers.
 */
final readonly class AnUpdateOnOffer
{
    private function __construct(private AnOffer $name, private WhatAnUpdateStops $stops) {}

    public static function under(AnOffer $name, WhatAnUpdateStops $stops): self
    {
        return new self($name, $stops);
    }

    /** The name the stack gave it, or none. */
    public function name(): AnOffer
    {
        return $this->name;
    }

    /** What taking it stops. */
    public function stops(): WhatAnUpdateStops
    {
        return $this->stops;
    }
}
