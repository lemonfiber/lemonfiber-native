<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One filter that did not catch a replayed line, as drawn, with why in the watcher's words.
 */
final readonly class APassedOverAsShown
{
    public function __construct(public string $filter, public string $why) {}
}
