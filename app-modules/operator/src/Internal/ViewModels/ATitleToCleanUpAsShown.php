<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One title a cleanup plan holds candidates of, each of them shown, flattened for a template. */
final readonly class ATitleToCleanUpAsShown
{
    /** @param list<ACandidateAsShown> $candidates */
    public function __construct(
        public string $title,
        public string $kindSaid,
        public string $curator,
        public array $candidates,
    ) {}
}
