<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Operator\Internal\Listed;

/** Whose credential a grant says it carries, as one word a test compares: the service's name, or the operator's own. */
final readonly class WhoseTheGrantSays
{
    public const string THE_OPERATORS = 'the operator';

    public static function of(ACredentialGrant $grant): string
    {
        return $grant->whose() === WhoseCredentialItIs::TheOperators ? self::THE_OPERATORS : Listed::services($grant->ofService());
    }
}
