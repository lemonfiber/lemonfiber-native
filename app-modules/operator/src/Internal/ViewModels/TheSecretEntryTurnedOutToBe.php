<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Where entering a secret has got to, flattened for a template. */
final readonly class TheSecretEntryTurnedOutToBe implements SaysWhereTheWorkStands
{
    /**
     * @param WhereTheWorkStands             $stands  where the work stands, and whether the stack could be asked at all
     * @param ARefusalAsShown|null           $refused the stack's refusal, where it refused
     * @param TheSecretAsEnteredAsShown|null $entered what entering it came to, where it finished
     */
    public function __construct(
        public WhereTheWorkStands $stands,
        public ?ARefusalAsShown $refused,
        public ?TheSecretAsEnteredAsShown $entered,
    ) {}
}
