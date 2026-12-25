<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * What one wiring run came to: every connection it attempted, whether it could judge drift, whether it only said so, and every service it could not stop again.
 *
 * **Whether drift could be judged is the run's own answer.** Where the record
 * of what lemonfiber last wrote could not be read, nothing this run reports
 * about drift was judged against it, and that is said rather than drawn as
 * sound.
 *
 * @implements IteratorAggregate<int, AConnection>
 */
final readonly class TheWiring implements Countable, IteratorAggregate
{
    /** @param list<AConnection> $connections */
    private function __construct(
        private HowDriftWasJudged $judged,
        private bool $rehearsed,
        private array $connections,
        private TheServicesLeftRunning $unstopped,
    ) {}

    /** What a run that wrote reported; the connections are reindexed for a named spread's keys. */
    public static function written(HowDriftWasJudged $judged, AConnection ...$connections): self
    {
        return new self($judged, rehearsed: false, connections: array_values($connections), unstopped: TheServicesLeftRunning::these());
    }

    /** What a run that only said what it would do reported; reindexed the same way. */
    public static function rehearsed(HowDriftWasJudged $judged, AConnection ...$connections): self
    {
        return new self($judged, rehearsed: true, connections: array_values($connections), unstopped: TheServicesLeftRunning::these());
    }

    /** The same run, with every service a stop of a part it could not claim back left running. */
    public function leaving(TheServicesLeftRunning $unstopped): self
    {
        return new self($this->judged, $this->rehearsed, $this->connections, $unstopped);
    }

    /** Every service a stop of a part it could not claim back left running, with the stack's reason. */
    public function unstopped(): TheServicesLeftRunning
    {
        return $this->unstopped;
    }

    /** Whether drift could be judged against the record of what lemonfiber last wrote. */
    public function judged(): HowDriftWasJudged
    {
        return $this->judged;
    }

    /** Whether this run only said what it would do. */
    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }

    /** @return Traversable<int, AConnection> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->connections);
    }

    public function count(): int
    {
        return count($this->connections);
    }
}
