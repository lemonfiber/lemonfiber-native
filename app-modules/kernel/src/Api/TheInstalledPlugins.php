<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_any;
use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Every plugin a stack's record holds.
 *
 * @implements IteratorAggregate<int, APlugin>
 */
final readonly class TheInstalledPlugins implements IteratorAggregate
{
    /** @param list<APlugin> $plugins */
    private function __construct(private array $plugins) {}

    /** These, in the stack's order. */
    public static function these(APlugin ...$plugins): self
    {
        return new self(array_values($plugins));
    }

    /** Every service of every one of them. */
    public function services(): Services
    {
        $services = [];

        foreach ($this->plugins as $plugin) {
            $services = [...$services, ...$plugin->services()];
        }

        return Services::these(...$services);
    }

    /** Whether any of them was declined the operator's own credential. */
    public function declinedTheOperatorsOwn(): bool
    {
        return array_any($this->plugins, static fn(APlugin $plugin): bool => $plugin->declined()->includeTheOperatorsOwn());
    }

    /** @return Traversable<int, APlugin> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->plugins);
    }
}
