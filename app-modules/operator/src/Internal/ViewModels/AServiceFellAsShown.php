<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One service that did not stay up, flattened for a template. */
final readonly class AServiceFellAsShown
{
    /**
     * @param string       $said  the catalogue key for the line naming it and saying how it fell
     * @param string       $name  what it is called
     * @param string       $disk  what the stack says of its disk, or empty
     * @param list<string> $wrote the last lines it wrote, oldest first
     */
    public function __construct(
        public string $said,
        public string $name,
        public string $disk,
        public array $wrote,
    ) {}
}
