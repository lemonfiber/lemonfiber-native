<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One title whose files putting a run back deletes, flattened for a template. */
final readonly class ATitleDeletedAsShown
{
    /**
     * @param string        $title    what it is called
     * @param string        $unitSaid the catalogue key for what it is
     * @param string        $curator  the curator that deletes them
     * @param FilesAsShown  $held     what stood for it before
     * @param ?FilesAsShown $became   what became of them, or null where the curator was not asked
     */
    public function __construct(
        public string $title,
        public string $unitSaid,
        public string $curator,
        public FilesAsShown $held,
        public ?FilesAsShown $became,
    ) {}
}
