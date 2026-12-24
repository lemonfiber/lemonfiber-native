<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where one curator's quality sync stands, by the wire's word.
 */
enum WhereASyncStands: string implements AWordFromTheStack
{
    case Unconfigured = 'unconfigured';
    case InSync = 'in-sync';
    case Drift = 'drift';
    case Previewed = 'previewed';
    case Waiting = 'waiting';
    case Failed = 'failed';
    case Unreached = 'unreached';
    case Conflict = 'conflict';
    case SourceUnavailable = 'source-unavailable';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the quality sync's detail. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unconfigured, self::InSync, self::Drift, self::Previewed, self::Waiting, self::Failed, self::Unreached, self::Conflict, self::SourceUnavailable => sprintf('automations.sync.state.%s', $this->value),
        };
    }
}
