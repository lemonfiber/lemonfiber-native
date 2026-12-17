<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One file an apply asked a curator to remove, and what that came to.
 */
final readonly class AFileCleaned
{
    private function __construct(private string $curator, private string $title, private string $path, private WhatRemovingAFileCameTo $cameTo, private string $why) {}

    /** @param string $why why it was kept, in the stack's words; empty where it was not */
    public static function of(string $curator, string $title, string $path, WhatRemovingAFileCameTo $cameTo, string $why): self
    {
        return new self($curator, $title, $path, $cameTo, $why);
    }

    /** The curator filing it, by its service id. */
    public function curator(): string
    {
        return $this->curator;
    }

    /** The title it is of, as the curator holds it. */
    public function title(): string
    {
        return $this->title;
    }

    /** Where it was, as the curator held it. */
    public function path(): string
    {
        return $this->path;
    }

    public function cameTo(): WhatRemovingAFileCameTo
    {
        return $this->cameTo;
    }

    /** Why it was kept, in the stack's words; empty where it was not. */
    public function why(): string
    {
        return $this->why;
    }
}
