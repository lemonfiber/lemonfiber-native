<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The backups a removal leaves, or that are all that is left, flattened for a template. */
final readonly class TheBackupsAsShown
{
    /**
     * @param string       $where    the directory they lie in
     * @param int          $archives how many archives it holds
     * @param ASizeAsShown $size     what everything in it occupies
     * @param string       $newest   the archive made last, by its path, or empty where there is none
     * @param string       $byHand   how to remove the directory for good, in the stack's words
     */
    public function __construct(
        public string $where,
        public int $archives,
        public ASizeAsShown $size,
        public string $newest,
        public string $byHand,
    ) {}
}
