<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `lifecycle` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's.
 */
enum LifecycleField: string implements NamesAWireField
{
    use SaysWhereItSits;


    /** Host ports the verb wanted that another project on the machine already answers on. */
    case PortConflicts = 'port_conflicts';

    /** What a switch moved: what it stopped, started and kept. */
    case Switched = 'switched';

    /** Each part a start offers to install from this build. */
    case Installing = 'installing';

    /** Why the group owning the render devices was not asked or not kept. */
    case Rendering = 'rendering';

    /** Each service taking `render` a start wrote without the host's render devices, in words naming it. */
    case Unrendered = 'unrendered';

    /** The command a switch stops what falls outside the new set with. */
    case StopCommand = 'stop_command';

    /** Each container of a service the stack no longer has. */
    case LeftOver = 'left_over';

    /** The command that removes one of those. */
    case Remove = 'remove';

    /** Whether a start took away the network one of those ran on. */
    case CutOff = 'cut_off';

    /** Each running service a start or a restart left running outside its fence. */
    case OutsideFence = 'outside_fence';

    /** What it means for the household that a start took the pass service away. */
    case Unwatched = 'unwatched';

    /** The exit status of the command, left out for a rehearsal or a process a signal ended. */
    case Status = 'status';

    /** The last lines Compose wrote where the command it ran did not succeed. */
    case ComposeSaid = 'compose_said';
}
