<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Changing one grant of a credential to a third-party plugin: ending one it holds, or giving one it waits for.
 *
 * Each is one act, read first with no offer, then sent again with the offer the
 * reading named.
 */
enum ChangingAGrant: string implements AnAction
{
    case Revoke = 'credentials-revoke';
    case Give = 'credentials-grant';

    public function asked(): string
    {
        return $this->value;
    }
}
