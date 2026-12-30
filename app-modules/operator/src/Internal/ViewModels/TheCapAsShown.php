<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * A declared monthly cap, flattened for a template.
 *
 * A cap of nothing is a size of nought and is still an instance; a stack
 * with no cap declared has none, so the two cannot be drawn as each other.
 */
final readonly class TheCapAsShown
{
    /**
     * @param string $doesSaid     the catalogue key for pause, throttle or continue
     * @param string $standingSaid the catalogue key for where the month stands, or empty where nothing counted it
     */
    public function __construct(
        public ASizeAsShown $size,
        public string $doesSaid,
        public string $standingSaid,
    ) {}
}
