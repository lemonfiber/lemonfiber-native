<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field of a credential handed on to the services that use it, which more than one envelope this module reads carries. */
enum HandedOnWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Every service a credential is handed on to: everything that authenticates with one credential, or each a replacement or a changed login reached. */
    case Consumers = 'consumers';

    /** The one service a handed-on credential reached, or did not. */
    case Consumer = 'consumer';
}
