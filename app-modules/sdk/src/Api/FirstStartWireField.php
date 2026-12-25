<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each part of what an act that started services for the first time came to, which more than one envelope this module reads carries. */
enum FirstStartWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /**
     * Each claim an act asked of the part in front of a service it started, as a connection.
     *
     * On a household member, whether somebody has set a password on their
     * account, rather than an invitation nobody took up.
     */
    case Claimed = 'claimed';

    /** Each part in front of a service an act started that could not be claimed. */
    case Unclaimed = 'unclaimed';

    /** Each part lemonfiber's record says it holds whose holder could not be checked, left running. */
    case Unchecked = 'unchecked';

    /** The adapter a claim was asked of, or the one that writes the files of the service it fronts. */
    case Adapter = 'adapter';

    /** Each proof owed a service an act starts, with what asking it came to. */
    case Proved = 'proved';

    /** Every service an act started that could not be stopped again where it should have been, each with why. */
    case Unstopped = 'unstopped';

    /** Why the proofs owed the services an act started could not be asked, or what they came to could not be kept. */
    case Unasked = 'unasked';
}
