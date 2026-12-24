<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** Library cleanup, flattened for a template. */
final readonly class TheCleanupAsShown
{
    /**
     * @param string                       $plan     the id of the plan drawn last and not yet applied; empty where none is
     * @param list<ATitleToCleanUpAsShown> $titles   each title the plan holds candidates of
     * @param list<AFileCleanedAsShown>    $cleaned  each file the last apply asked to be removed
     * @param string                       $refused  why the last plan asked for was refused, in the stack's words; empty where it was not
     * @param string                       $notOffered the key said in place of confirming the plan, where a title it holds is of a kind this app has no word for; empty where it is not
     */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public ?ItsProofAsShown $proof,
        public int $idleDays,
        public bool $held,
        public string $plan,
        public AgoAsShown $drawn,
        public ?ASizeAsShown $reclaims,
        public int $files,
        public array $titles,
        public bool $nothingMatches,
        public AgoAsShown $applied,
        public array $cleaned,
        public string $refused,
        public string $notOffered = '',
    ) {}
}
