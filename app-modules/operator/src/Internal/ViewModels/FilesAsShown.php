<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What is said of a title's files, flattened for a template: how many and how large, or why that is not known. */
final readonly class FilesAsShown
{
    /**
     * @param string        $said  the catalogue key for the sentence
     * @param int           $count how many files it is about, or none where it is about no number
     * @param ?ASizeAsShown $size  how large they are, or null where that was not read
     * @param string        $why   why it is not known, or empty
     */
    public function __construct(
        public string $said,
        public int $count = 0,
        public ?ASizeAsShown $size = null,
        public string $why = '',
    ) {}
}
