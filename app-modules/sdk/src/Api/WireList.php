<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field that more than one envelope this module reads carries, where it holds a list. */
enum WireList: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Titles: those on one page of a search, or each title a cleanup plan holds candidates of. */
    case Titles = 'titles';

    /** Candidates: the completed downloads on a machine, or each file a cleanup rule chose of a title. */
    case Candidates = 'candidates';

    /** Episodes: one season's, or those one file a cleanup rule chose holds. */
    case Episodes = 'episodes';

    /** Every service that stops for an update or a removal, named before any does. */
    case Interrupts = 'interrupts';
}
