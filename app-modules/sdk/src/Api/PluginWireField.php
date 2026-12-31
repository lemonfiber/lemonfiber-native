<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field of a plugin's account, what it declared and what its proofs came to, which more than one envelope this module reads carries. */
enum PluginWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** What a plugin declared: about itself when it was installed, or each failure a proof shows only where it said it would. */
    case Declared = 'declared';

    /** What people call a service that fills a capability, or can. */
    case Called = 'called';

    /** What a proof establishes, in one line. */
    case Establishes = 'establishes';

    /** Each way a proof did not hold. */
    case Faults = 'faults';

    /** Every proof that has to hold before a plugin is installed, or each proof a mark on a service names. */
    case Proofs = 'proofs';

    /** Each of lemonfiber's own guards an act moved onto its plugin, or on a rehearsal would move. */
    case Guards = 'guards';

    /** Every service an install would have take a privileged shape: a plugin's own, a part a start offers, and a move an update offers. */
    case Taking = 'taking';

    /** The lemonfiber release the installed copy of a plugin came with, where one pinned it. */
    case ShippedIn = 'shipped_in';

    /** The version a service of a plugin runs, where an update moves it to another. */
    case Current = 'current';

    /**
     * Whether one of the changes an update makes cannot be put back.
     *
     * A property of the change rather than of the release: an update can move
     * four services and be undoable for three of them, so this is read per
     * change and the services it is true of are named on their own.
     */
    case Irreversible = 'irreversible';
}
