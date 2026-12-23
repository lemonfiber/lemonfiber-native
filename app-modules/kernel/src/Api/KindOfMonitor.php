<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How the outside watcher looks at what one monitor covers.
 *
 * The value is the wire's word.
 */
enum KindOfMonitor: string implements AWordFromTheStack
{
    /** It asks an address over the web. */
    case Http = 'http';

    /** It asks an address and looks for a word in the answer. */
    case Keyword = 'keyword';

    /** It opens a port. */
    case Port = 'port';

    /** It pings a host. */
    case Ping = 'ping';

    /** It resolves a name. */
    case Dns = 'dns';

    /** It asks the container engine. */
    case Docker = 'docker';

    /** It waits for the stack to check in. */
    case Heartbeat = 'heartbeat';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this kind, on the watcher screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Http, self::Keyword, self::Port, self::Ping, self::Dns, self::Docker, self::Heartbeat => sprintf('watcher.kind.%s', $this->value),
        };
    }
}
