<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A grant an act ended, or would end, with what ending it leaves with the plugin.
 */
final readonly class AGrantEnded
{
    private function __construct(private ACredentialGrant $grant, private WhatAnEndLeaves $leaves) {}

    public static function of(ACredentialGrant $grant, WhatAnEndLeaves $leaves): self
    {
        return new self($grant, $leaves);
    }

    public function grant(): ACredentialGrant
    {
        return $this->grant;
    }

    public function leaves(): WhatAnEndLeaves
    {
        return $this->leaves;
    }
}
