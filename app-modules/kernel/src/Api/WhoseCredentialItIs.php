<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whose credential a grant to a third-party plugin carries: a service's, or the operator's own.
 */
enum WhoseCredentialItIs: string
{
    case AServices = 'service';
    case TheOperators = 'operator';
}
