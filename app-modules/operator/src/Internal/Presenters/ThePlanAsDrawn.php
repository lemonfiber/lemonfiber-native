<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function count;

use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\ATitleToCleanUpAsShown;

/** The cleanup plan drawn last, on its way into the screen's reading. */
final readonly class ThePlanAsDrawn
{
    /**
     * @param list<ATitleToCleanUpAsShown> $titles
     * @param string                       $notOffered the key said in place of confirming it, where a title it holds is of a kind this app has no word for, or empty
     */
    public function __construct(public string $id, public AgoAsShown $drawn, public ?ASizeAsShown $reclaims, public array $titles, public string $notOffered = '') {}

    /** How many files the plan would remove, across its titles. */
    public function files(): int
    {
        $files = 0;

        foreach ($this->titles as $title) {
            $files += count($title->candidates);
        }

        return $files;
    }
}
