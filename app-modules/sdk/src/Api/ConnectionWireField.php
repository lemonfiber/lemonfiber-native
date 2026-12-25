<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each part of one connection a wiring attempted, a first start claimed or a reset could not put back, which more than one envelope this module reads carries. */
enum ConnectionWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** What one connection connects, in the stack's words. */
    case Connection = 'connection';

    /** What a connection that breaks the stack breaks. */
    case Breakage = 'breakage';

    /** What would put a broken connection right. */
    case Remediation = 'remediation';

    /** What the service holds, beside what lemonfiber would write. */
    case Yours = 'yours';

    /** The command that grants a credential a connection waits for. */
    case Cure = 'cure';
}
