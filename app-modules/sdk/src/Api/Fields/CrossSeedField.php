<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `cross-seed` envelope that no other envelope this module reads carries.
 */
enum CrossSeedField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The tool, by the service id it runs under. */
    case Tool = 'tool';

    /** Each indexer: its credential, or how it answered a pass. */
    case Indexers = 'indexers';

    /** The last pass, or the one running. */
    case Pass = 'pass';

    /** What asking a pass came to. */
    case Searched = 'searched';

    /** Whether a pass was a dry run. */
    case DryRun = 'dry_run';

    /** Each match a pass decided for one item. */
    case Matches = 'matches';

    /** What a pass decided for one match. */
    case Decision = 'decision';

    /** How a near-miss's layout differs, in the tool's words. */
    case Difference = 'difference';
}
