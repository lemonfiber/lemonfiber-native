<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One indexer a cross-seed pass asked, as drawn: whether it failed the pass, and why, or the key it is said under where it did not.
 */
final readonly class AnIndexerAskedAsShown
{
    public function __construct(public string $name, public bool $failed, public string $why, public string $said) {}
}
