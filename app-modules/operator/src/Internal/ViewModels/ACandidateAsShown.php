<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** One file a cleanup rule chose, with the rule and the evidence the stack gave, flattened for a template. */
final readonly class ACandidateAsShown
{
    /** @param list<string> $episodes each episode the file holds, as `S01E02`; none for a film */
    public function __construct(
        public string $path,
        public ASizeAsShown $size,
        public array $episodes,
        public string $ruleSaid,
        public AgoAsShown $lastPlayed,
        public int $finished,
    ) {}
}
