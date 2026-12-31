<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** The words more than one envelope says of the state something is in. */
enum StateWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** What somebody chose, or when and where they did. */
    case Chosen = 'chosen';

    /** What was accepted, or whether it was. */
    case Accepted = 'accepted';

    /** Whether what goes over it is encrypted. */
    case Encrypted = 'encrypted';

    /** How something went, or which way it goes. */
    case How = 'how';

    /** The rate coming down, or what did not stay up. */
    case Down = 'down';

    /** What a title is: an album, a book, or everything by somebody. */
    case Unit = 'unit';
}
